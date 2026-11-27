<?php

namespace Think\Tests\Unit\Middleware;

use PHPUnit\Framework\TestCase;
use Think\Middleware\RateLimitMiddleware;

class RateLimitMiddlewareTest extends TestCase
{
    private string $path;

    protected function setUp(): void
    {
        $this->path = sys_get_temp_dir() . '/think-rate-limit-test-' . bin2hex(random_bytes(6));
        C('RATE_LIMIT_PATH', $this->path);
        C('RATE_LIMIT_TRUSTED_PROXIES', []);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->path)) {
            foreach (glob($this->path . '/*.json') ?: [] as $file) {
                unlink($file);
            }
            rmdir($this->path);
        }
        unset($_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_X_FORWARDED_FOR']);
    }

    public function testFileDriverPersistsCountsAcrossInstances(): void
    {
        $method = new \ReflectionMethod(RateLimitMiddleware::class, 'isRateLimitedByFile');
        $rule = ['limit' => 2, 'window' => 60];

        $this->assertFalse($method->invoke(new RateLimitMiddleware(), 'shared-key', $rule));
        $this->assertFalse($method->invoke(new RateLimitMiddleware(), 'shared-key', $rule));
        $this->assertTrue($method->invoke(new RateLimitMiddleware(), 'shared-key', $rule));
    }

    public function testProxyHeadersAreIgnoredForUntrustedRemoteAddress(): void
    {
        $_SERVER['REMOTE_ADDR'] = '192.0.2.10';
        $_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.20';
        $method = new \ReflectionMethod(RateLimitMiddleware::class, 'getClientIp');
        $middleware = new RateLimitMiddleware();

        $this->assertSame('192.0.2.10', $method->invoke($middleware));

        C('RATE_LIMIT_TRUSTED_PROXIES', ['192.0.2.10']);
        $this->assertSame('198.51.100.20', $method->invoke($middleware));
    }

    public function testRedisDriverUsesAtomicIncrementAndExpiration(): void
    {
        $redis = new class {
            public int $current = 1;
            public array $calls = [];

            public function eval($script, $arguments, $keyCount)
            {
                $this->calls[] = [$script, $arguments, $keyCount];
                return $this->current;
            }
        };
        $method = new \ReflectionMethod(RateLimitMiddleware::class, 'isRateLimitedByRedis');
        $middleware = new RateLimitMiddleware();
        $rule = ['limit' => 1, 'window' => 60];

        $this->assertFalse($method->invoke($middleware, 'key', $rule, $redis));
        $redis->current = 2;
        $this->assertTrue($method->invoke($middleware, 'key', $rule, $redis));
        $this->assertStringContainsString('INCR', $redis->calls[0][0]);
        $this->assertStringContainsString('EXPIRE', $redis->calls[0][0]);
        $this->assertSame(['key', 60], $redis->calls[0][1]);
        $this->assertSame(1, $redis->calls[0][2]);
    }
}
