<?php

namespace Test\Core;

use Test\TestCase;
use Core\Router;

class RouterTest extends TestCase
{
    public function testGetPageInfoFallbackReturnsGlobalDefault(): void
    {
        $unknownUrl = 'http://localhost/projet/framecourt/unknown-page-' . uniqid();
        $pageInfo = Router::getPageInfo($unknownUrl);

        $this->assertTrue(is_array($pageInfo));
        $this->assertArrayHasKey('page_class', $pageInfo);
        $this->assertEquals('Global_Default', $pageInfo['page_class']);
        $this->assertArrayHasKey('perm', $pageInfo);
    }

    public function testGetPageDetailsFromDBHandlesInvalidUrl(): void
    {
        $url = 'http://localhost/projet/framecourt/non-numeric-id';
        $details = Router::getPageDetailsFromDB($url);

        $this->assertTrue(is_array($details));
        $this->assertArrayHasKey('page_class', $details);
    }
}
