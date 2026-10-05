<?php

namespace Test\Core;

use Test\TestCase;
use Core\ConfigUser;

class ConfigUserTest extends TestCase
{
    private array $originalSession;
    private array $originalCookie;

    protected function setUp(): void
    {
        $this->originalSession = $_SESSION ?? [];
        $this->originalCookie = $_COOKIE ?? [];
    }

    protected function tearDown(): void
    {
        $_SESSION = $this->originalSession;
        $_COOKIE = $this->originalCookie;
    }

    public function testValidateSessionAndCookieReturnsFalseWhenEmpty(): void
    {
        $_SESSION = [];
        $_COOKIE = [];

        $isValid = ConfigUser::validateSessionAndCookie();
        $this->assertFalse($isValid, 'Une session/cookie vide doit renvoyer false');
    }

    public function testGetUserIdReturnsZeroWhenUnauthenticated(): void
    {
        $_SESSION = [];
        $userId = ConfigUser::getUserId();
        $this->assertEquals(0, $userId);
    }

    public function testAuthenticateFailsWithNonExistentUser(): void
    {
        $fakeUser = ConfigUser::authenticate('non_existent_user_99999', 'invalid_pwd');
        $this->assertNull($fakeUser, 'Un utilisateur inexistant doit retourner null');
    }
}
