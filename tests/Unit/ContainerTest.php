<?php

namespace Think\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Think\Container;
use Think\Exception\ClassNotFoundException;
use Think\Exception\InvalidArgumentException;

class ContainerTest extends TestCase
{
    private Container $container;

    protected function setUp(): void
    {
        $this->container = new Container();
    }

    public function testBindAndMakeWithClosure(): void
    {
        $this->container->bind('service', function () {
            $obj       = new \stdClass();
            $obj->name = 'test';
            return $obj;
        });

        $this->assertTrue($this->container->bound('service'));
        $this->assertTrue($this->container->has('service'));

        $obj = $this->container->make('service');
        $this->assertSame('test', $obj->name);

        // 默认共享实例
        $this->assertSame($obj, $this->container->make('service'));

        // newInstance 时重新创建
        $this->assertNotSame($obj, $this->container->make('service', [], true));
    }

    public function testBindClassName(): void
    {
        $this->container->bind('std', \stdClass::class);
        $this->assertInstanceOf(\stdClass::class, $this->container->make('std'));
    }

    public function testInstanceAndDelete(): void
    {
        $obj = new \stdClass();
        $this->container->instance('app', $obj);

        $this->assertTrue($this->container->exists('app'));
        $this->assertSame($obj, $this->container->get('app'));

        $this->container->delete('app');
        $this->assertFalse($this->container->exists('app'));
    }

    public function testGetThrowsWhenNotBound(): void
    {
        $this->expectException(ClassNotFoundException::class);
        $this->expectExceptionMessageMatches('/not_exists_service/');
        $this->container->get('not_exists_service');
    }

    public function testAlias(): void
    {
        $this->container->bind(['std_alias' => \stdClass::class]);
        $this->assertSame(\stdClass::class, $this->container->getAlias('std_alias'));
        $this->assertInstanceOf(\stdClass::class, $this->container->make('std_alias'));
    }

    public function testCircularAliasThrows(): void
    {
        $this->container->bind('a', 'b');
        $this->container->bind('b', 'a');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/[Cc]ircular/');
        $this->container->getAlias('a');
    }

    public function testExceptionClassesCanBeThrown(): void
    {
        // PSR-11 异常必须仍能正常实例化与抛出
        try {
            throw new ClassNotFoundException('class not exists: foo', 'foo');
        } catch (ClassNotFoundException $e) {
            $this->assertSame('class not exists: foo', $e->getMessage());
            $this->assertSame('foo', $e->getClass());
        }

        $e = \Think\Exception\ContainerException::circularDependency('Bar');
        $this->assertStringContainsString('Bar', $e->getMessage());

        $e = \Think\Exception\ContainerException::resolutionFailed('Baz');
        $this->assertStringContainsString('Baz', $e->getMessage());
    }

    public function testPsrContainerContracts(): void
    {
        $this->assertInstanceOf(\Psr\Container\ContainerInterface::class, $this->container);

        try {
            $this->container->get('missing');
            $this->fail('Missing services should throw');
        } catch (ClassNotFoundException $e) {
            $this->assertInstanceOf(\Psr\Container\NotFoundExceptionInterface::class, $e);
        }

        $this->assertInstanceOf(
            \Psr\Container\ContainerExceptionInterface::class,
            new \Think\Exception\ContainerException('container error')
        );
    }

    public function testSingletonUsesSharedInstance(): void
    {
        $this->container->singleton('shared', \ArrayObject::class);

        $this->assertSame($this->container->make('shared'), $this->container->make('shared'));
    }

    public function testBuildStackIsClearedAfterParameterFailure(): void
    {
        try {
            $this->container->make(ContainerRequiredParameterFixture::class);
            $this->fail('The first construction should fail');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('required', $e->getMessage());
        }

        $object = $this->container->make(ContainerRequiredParameterFixture::class, ['required' => 'ok']);

        $this->assertSame('ok', $object->required);
    }

    public function testUnionTypeUsesSuppliedObject(): void
    {
        $value = new \ArrayObject(['key' => 'value']);

        $object = $this->container->make(ContainerUnionFixture::class, ['value' => $value]);

        $this->assertSame($value, $object->value);
    }

    public function testAmbiguousUnionTypeFailsWithoutRuntimeError(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/Cannot resolve object parameter type/');

        $this->container->make(ContainerUnionFixture::class);
    }
}

class ContainerRequiredParameterFixture
{
    public function __construct(public $required)
    {
    }
}

class ContainerUnionFixture
{
    public function __construct(public \stdClass|\ArrayObject $value)
    {
    }
}
