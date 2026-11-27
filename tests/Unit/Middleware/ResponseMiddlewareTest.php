<?php

namespace Think\Tests\Unit\Middleware;

use PHPUnit\Framework\TestCase;
use Think\Middleware\ResponseMiddleware;

class ResponseMiddlewareTest extends TestCase
{
    protected function setUp(): void
    {
        C('API_FORMAT_ON', true);
        C('API_FORMAT_WRAP', true);
        C('API_SUCCESS_CODE', 0);
        C('API_SUCCESS_MSG', 'success');
        $_SERVER['HTTP_ACCEPT'] = 'application/json';
        $_SERVER['REQUEST_URI'] = '/api/example';
        http_response_code(200);
    }

    public function testJsonOutputIsWrappedThroughOwnedBuffer(): void
    {
        $middleware = new ResponseMiddleware();
        $params = null;
        $middleware->run($params);
        echo json_encode(['value' => 1]);
        $middleware->formatResponse();

        $this->expectOutputString('{"code":0,"message":"success","data":{"value":1}}');
    }

    public function testScalarJsonCanBypassWrapping(): void
    {
        C('API_FORMAT_WRAP', false);
        $middleware = new ResponseMiddleware();
        $params = null;
        $middleware->run($params);
        echo '"value"';
        $middleware->formatResponse();

        $this->expectOutputString('"value"');
    }

    public function testStandardResponseIsNotWrappedAgain(): void
    {
        $middleware = new ResponseMiddleware();
        $params = null;
        $middleware->run($params);
        echo '{"code":200,"message":"ok","data":null}';
        $middleware->formatResponse();

        $this->expectOutputString('{"code":200,"message":"ok","data":null}');
    }

    public function testAppRegistersFormatterBeforeControllerExecution(): void
    {
        $method = new \ReflectionMethod(\Think\App::class, 'registerMiddlewares');
        $method->invoke(null);
        $listeners = \Think\Hook::get('app_begin');

        $this->assertSame(ResponseMiddleware::class, $listeners[0]);
    }
}
