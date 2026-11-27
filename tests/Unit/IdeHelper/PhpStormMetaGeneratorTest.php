<?php

namespace Think\Tests\Unit\IdeHelper;

use PHPUnit\Framework\TestCase;
use Think\IdeHelper\PhpStormMetaGenerator;

class PhpStormMetaGeneratorTest extends TestCase
{
    public function testDefaultMappingsReferenceExistingClasses(): void
    {
        $generator = new PhpStormMetaGenerator();
        $generator->loadFromConfig();
        $property = new \ReflectionProperty($generator, 'services');
        $services = $property->getValue($generator);

        $this->assertNotEmpty($services);
        foreach ($services as $class) {
            $this->assertTrue(class_exists($class), 'Missing mapped class: ' . $class);
        }

        $content = $generator->generate();
        $this->assertStringContainsString('Think\\Request::class', $content);
        $this->assertStringContainsString('Think\\Response::class', $content);
        $this->assertStringNotContainsString('Think\\Http\\', $content);
        $this->assertStringNotContainsString('Illuminate\\Queue', $content);
    }
}
