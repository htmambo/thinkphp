<?php

namespace Think\Tests\Unit\Helper;

use PHPUnit\Framework\TestCase;
use Think\Helper\Str;

class StrTest extends TestCase
{
    public function testContains(): void
    {
        $this->assertTrue(Str::contains('hello world', 'world'));
        $this->assertTrue(Str::contains('hello world', ['foo', 'hello']));
        $this->assertFalse(Str::contains('hello world', 'php'));
        $this->assertFalse(Str::contains('hello world', ''));
    }

    public function testStartsWith(): void
    {
        $this->assertTrue(Str::startsWith('thinkphp', 'think'));
        $this->assertTrue(Str::startsWith('thinkphp', ['php', 'think']));
        $this->assertFalse(Str::startsWith('thinkphp', 'php'));
    }

    public function testEndsWith(): void
    {
        $this->assertTrue(Str::endsWith('thinkphp', 'php'));
        $this->assertTrue(Str::endsWith('thinkphp', ['think', 'php']));
        $this->assertFalse(Str::endsWith('thinkphp', 'think'));
    }

    public function testLowerUpper(): void
    {
        $this->assertSame('abc', Str::lower('ABC'));
        $this->assertSame('ABC', Str::upper('abc'));
    }

    public function testLengthAndSubstrWithMultibyte(): void
    {
        $this->assertSame(2, Str::length('中文'));
        $this->assertSame('文测', Str::substr('中文测试', 1, 2));
    }

    public function testCaseConversions(): void
    {
        $this->assertSame('foo_bar', Str::snake('FooBar'));
        $this->assertSame('fooBar', Str::camel('foo_bar'));
        $this->assertSame('FooBar', Str::studly('foo_bar'));
        $this->assertSame('Hello World', Str::title('hello world'));
    }

    public function testByteOperations(): void
    {
        $this->assertSame(6, Str::byteLength('中文'));
        $this->assertSame('中', Str::byteSubstr('中文', 0, 3));
    }

    public function testUuidAndKeyGen(): void
    {
        $uuid = Str::uuid();
        $this->assertMatchesRegularExpression(
            '/^\{[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\}$/',
            $uuid
        );

        $key = Str::keyGen();
        $this->assertSame(32, strlen($key));
        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $key);
    }

    public function testStrpad(): void
    {
        // 空字符串按字节补齐
        $this->assertSame('     ', Str::strpad('', 5));
        // 中文字符按显示宽度补齐（2 个汉字占 4 宽度，补 6 个空格）
        $result = Str::strpad('中文', 10);
        $this->assertSame(12, strlen($result));
        $this->assertSame(10, mb_strwidth($result, 'UTF-8'));
    }

    public function testRandom(): void
    {
        $this->assertSame(6, strlen(Str::random(6)));

        // 纯数字类型
        $digits = Str::random(10, 1);
        $this->assertMatchesRegularExpression('/^\d{10}$/', $digits);

        // 长度大于 10 的纯数字类型（覆盖 str_repeat 分支）
        $long = Str::random(20, 1);
        $this->assertMatchesRegularExpression('/^\d{20}$/', $long);

        // 非正长度返回空字符串
        $this->assertSame('', Str::random(0));
        $this->assertSame('', Str::random(-1));
    }
}
