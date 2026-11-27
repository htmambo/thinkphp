<?php

namespace Think\Tests\Unit\Security;

use PHPUnit\Framework\TestCase;
use Think\Form\Form;
use Think\Security\CsrfProtection;
use Think\Security\CsrfTokenManager;

class CsrfTokenManagerTest extends TestCase
{
    protected function setUp(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION = [];
        C('CSRF_SESSION_KEY', '_csrf_tokens');
        C('CSRF_LIFETIME', 7200);
        C('CSRF_ONE_TIME', false);
        C('CSRF_TOKEN_NAME', '_token');
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    public function testLegacyApiAndManagerShareTokens(): void
    {
        $token = CsrfProtection::getToken();
        $manager = new CsrfTokenManager();

        $this->assertSame(64, strlen($token));
        $this->assertTrue($manager->validate($token));
        $this->assertTrue(CsrfProtection::validate($token));
        $this->assertArrayHasKey('_csrf_tokens', $_SESSION);
        $this->assertArrayNotHasKey('_csrf_token', $_SESSION);
    }

    public function testRegenerateRotatesSharedToken(): void
    {
        $oldToken = CsrfProtection::getToken();
        $newToken = CsrfProtection::regenerate();

        $this->assertNotSame($oldToken, $newToken);
        $this->assertFalse(CsrfProtection::validate($oldToken));
        $this->assertTrue(CsrfProtection::validate($newToken));
    }

    public function testFormTokenPassesMiddlewareManagerValidation(): void
    {
        $form = new Form();
        $method = new \ReflectionMethod($form, 'getCsrfToken');
        $token = $method->invoke($form);

        $this->assertTrue((new CsrfTokenManager())->validate($token));
    }

    public function testCsrfHelpersFollowDisabledConfiguration(): void
    {
        C('CSRF_ON', false);

        $this->assertSame('', csrf_field());
        $this->assertSame('', csrf_meta());
        $this->assertSame('', csrf_value());
        $this->assertTrue(csrf_verify('not-required'));
    }
}
