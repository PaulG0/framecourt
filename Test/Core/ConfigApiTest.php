<?php

namespace Test\Core;

use Test\TestCase;
use Core\ConfigAPI;

class ConfigApiTest extends TestCase
{
    private string $originalSecret;

    protected function setUp(): void
    {
        $this->originalSecret = $_ENV['API_SECRET'] ?? '';
        $_ENV['API_SECRET'] = 'test_api_secret_key_12345';
    }

    protected function tearDown(): void
    {
        $_ENV['API_SECRET'] = $this->originalSecret;
        unset($_SERVER['HTTP_AUTHORIZATION']);
    }

    public function testAuthenticateSucceedsWithValidBearerToken(): void
    {
        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer test_api_secret_key_12345';
        $result = ConfigAPI::authenticate();
        $this->assertTrue($result, "L'authentification doit réussir avec le token Bearer valide");
    }

    public function testAuthenticateFailsWithInvalidToken(): void
    {
        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer wrong_token_value';
        $result = ConfigAPI::authenticate();
        $this->assertFalse($result, "L'authentification doit échouer avec un token invalide");
    }

    public function testAuthenticateFailsWhenNoHeaderProvided(): void
    {
        unset($_SERVER['HTTP_AUTHORIZATION']);
        $result = ConfigAPI::authenticate();
        $this->assertFalse($result, "L'authentification doit échouer sans en-tête Authorization");
    }
}
