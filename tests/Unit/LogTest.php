<?php

namespace Think\Tests\Unit;

use Monolog\Logger;
use PHPUnit\Framework\TestCase;
use Think\Log;

class LogTest extends TestCase
{
    private string $path;

    protected function setUp(): void
    {
        $this->path = sys_get_temp_dir() . '/think-log-test-' . bin2hex(random_bytes(6)) . '/';
        Log::$logger = null;
        C('LOG_PATH', $this->path);
        C('LOG_LEVEL', 'EMERG,ALERT,CRIT,ERR');
    }

    protected function tearDown(): void
    {
        Log::$logger = null;
        foreach (glob($this->path . '*.log') ?: [] as $file) {
            unlink($file);
        }
        if (is_dir($this->path)) {
            rmdir($this->path);
        }
    }

    public function testLegacyErrorAliasIsRecorded(): void
    {
        Log::record('error-level-test', Log::ERR);
        $files = glob($this->path . '*.log') ?: [];

        $this->assertCount(1, $files);
        $this->assertStringContainsString('error-level-test', file_get_contents($files[0]));
        $this->assertStringContainsString('ERROR', file_get_contents($files[0]));
    }

    public function testLegacyAliasesMapToMonologLevels(): void
    {
        $method = new \ReflectionMethod(Log::class, 'getMonologLevel');

        $this->assertSame(Logger::ERROR, $method->invoke(null, 'ERR'));
        $this->assertSame(Logger::WARNING, $method->invoke(null, 'WARN'));
        $this->assertSame(Logger::CRITICAL, $method->invoke(null, 'CRIT'));
    }
}
