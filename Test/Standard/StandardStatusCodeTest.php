<?php

namespace Test\Standard;

use Test\TestCase;
use Standard\Standard_statusCode;

class StandardStatusCodeTest extends TestCase
{
    public function testStandardStatusCodeSuccess(): void
    {
        $payload = ['item' => 'valeur'];
        $code = new Standard_statusCode(200, $payload);

        $this->assertEquals(200, $code->getCode());
        $this->assertEquals('OK', $code->getMessage());
        $this->assertEquals($payload, $code->getData());

        $json = $code->toJson();
        $this->assertTrue(is_string($json));
        $decoded = json_decode($json, true);
        $this->assertEquals(200, $decoded['code']);
        $this->assertEquals('OK', $decoded['message']);
        $this->assertEquals($payload, $decoded['data']);
    }

    public function testStandardStatusCodeErrors(): void
    {
        $code404 = new Standard_statusCode(404);
        $this->assertEquals(404, $code404->getCode());
        $this->assertEquals('Not Found', $code404->getMessage());

        $code403 = new Standard_statusCode(403);
        $this->assertEquals(403, $code403->getCode());
        $this->assertEquals('Forbidden', $code403->getMessage());
    }

    public function testEasterEggStatusDescription(): void
    {
        $code601 = new Standard_statusCode(601);
        $this->assertEquals("Ah Ah Ah! You Didn't Say The Magic Word", $code601->getMessage());
    }
}
