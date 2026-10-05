<?php

namespace Test\Module;

use Test\TestCase;
use Module_Business\Business_Ajax;

class ModuleBusinessTest extends TestCase
{
    public function testBusinessAjaxInstantiation(): void
    {
        $ajax = new Business_Ajax();
        $this->assertInstanceOf(Business_Ajax::class, $ajax);

        $reflection = new \ReflectionClass($ajax);
        $prop = $reflection->getProperty('ListRequest');
        $prop->setAccessible(true);
        $list = $prop->getValue($ajax);

        $this->assertTrue(is_array($list));
    }
}
