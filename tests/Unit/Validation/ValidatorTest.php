<?php

namespace Think\Tests\Unit\Validation;

use PHPUnit\Framework\TestCase;
use Think\Exception\ValidateException;
use Think\Validation\Validator;

class ValidatorTest extends TestCase
{
    private Validator $validator;

    protected function setUp(): void
    {
        $this->validator = new Validator();
    }

    public function testConfirmedAcceptsMatchingValue(): void
    {
        $this->validator->validate(
            ['password' => 'secret', 'password_confirmation' => 'secret'],
            ['password' => 'required|confirmed']
        );

        $this->assertFalse($this->validator->fails());
    }

    public function testConfirmedRejectsMissingOrMismatchedValue(): void
    {
        try {
            $this->validator->validate(['password' => 'secret'], ['password' => 'confirmed']);
            $this->fail('Missing confirmation should fail');
        } catch (ValidateException $e) {
            $this->assertArrayHasKey('password', $e->getError());
            $this->assertStringContainsString('confirmed', $e->getMessage());
            $this->assertStringNotContainsString('Array', $e->getMessage());
        }

        $this->expectException(ValidateException::class);
        $this->validator->validate(
            ['password' => 'secret', 'password_confirmation' => 'different'],
            ['password' => 'confirmed']
        );
    }

    public function testUnknownRuleIsRejected(): void
    {
        $this->expectException(ValidateException::class);
        $this->expectExceptionMessageMatches('/unknown_rule/');

        $this->validator->validate(['field' => 'value'], ['field' => 'unknown_rule']);
    }

    public function testOptionalEmptyValueDoesNotRequireConfirmation(): void
    {
        $this->validator->validate([], ['password' => 'confirmed']);

        $this->assertFalse($this->validator->fails());
    }

    public function testNestedErrorsAreFlattenedWithoutWarnings(): void
    {
        $exception = new ValidateException([
            'email' => ['The email field is required.', 'The email must be valid'],
        ], 422);

        $this->assertSame(422, $exception->getCode());
        $this->assertSame(
            'The email field is required.' . PHP_EOL . 'The email must be valid',
            $exception->getMessage()
        );
    }
}
