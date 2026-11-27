<?php

namespace Think\Tests\Unit\Support;

use PHPUnit\Framework\TestCase;
use Think\App;
use Think\Container;
use Think\Providers\ValidationServiceProvider;
use Think\Support\ServiceProviderManager;
use Think\Validation\Validator;
use Think\Validation\ValidatorInterface;

class ServiceProviderTest extends TestCase
{
    public function testValidationProviderRegistersSharedValidator(): void
    {
        $container = new Container();
        $manager = new ServiceProviderManager($container);
        $manager->register([ValidationServiceProvider::class]);
        $manager->boot();

        $validator = $container->make('validator');

        $this->assertTrue($manager->isBooted());
        $this->assertInstanceOf(Validator::class, $validator);
        $this->assertSame($validator, $container->make(ValidatorInterface::class));
    }

    public function testAppBootstrapLoadsConfiguredProviders(): void
    {
        $previousContainer = Container::getInstance();
        $previousProviders = C('SERVICE_PROVIDERS', null, []);
        $bootstrapped = new \ReflectionProperty(App::class, 'bootstrapped');
        $previousBootstrapped = $bootstrapped->getValue();
        $container = new Container();

        try {
            Container::setInstance($container);
            $bootstrapped->setValue(null, false);
            C('SERVICE_PROVIDERS', [ValidationServiceProvider::class]);
            $bootstrap = new \ReflectionMethod(App::class, 'bootstrap');
            $bootstrap->invoke(null);

            $this->assertTrue($container->has(ServiceProviderManager::class));
            $this->assertInstanceOf(Validator::class, $container->make('validator'));
        } finally {
            Container::setInstance($previousContainer);
            C('SERVICE_PROVIDERS', $previousProviders);
            $bootstrapped->setValue(null, $previousBootstrapped);
        }
    }
}
