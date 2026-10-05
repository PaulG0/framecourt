<?php

namespace Test\Core;

use Test\TestCase;
use Core\GlobalCore;

class GlobalCoreTest extends TestCase
{
    public function testImportNodeLibrariesGeneratesValidHtml(): void
    {
        $html = GlobalCore::importNodeLibraries();

        $this->assertNotNull($html);
        $this->assertTrue(is_string($html));
        $this->assertStringContains('node_modules/boxicons/css/boxicons.min.css', $html);
        $this->assertStringContains('node_modules/apexcharts/dist/apexcharts.min.js', $html);
        $this->assertStringContains('node_modules/crypto-js/crypto-js.js', $html);
    }

    public function testGenerateJavaScriptImportsReturnsStructuredArray(): void
    {
        $imports = GlobalCore::generateJavaScriptImports(['Global']);

        $this->assertTrue(is_array($imports));
        $this->assertArrayHasKey('import', $imports);
        $this->assertArrayHasKey('body', $imports);
        $this->assertStringContains('import', $imports['import']);
    }

    public function testGetFullUrlWithSimulatedGlobals(): void
    {
        $_SERVER['HTTPS'] = 'off';
        $_SERVER['SERVER_PORT'] = '80';
        $_SERVER['HTTP_HOST'] = 'localhost';
        $_SERVER['REQUEST_URI'] = '/projet/framecourt/index.php';

        $url = GlobalCore::getFullUrl();
        $this->assertEquals('http://localhost/projet/framecourt/index.php', $url);
    }
}
