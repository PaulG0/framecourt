<?php

namespace Test\Module;

use Test\TestCase;
use Module_Global\Global_Controller;
use Module_Global\Global_Ajax;
use Core\ConfigUser;

class ModuleGlobalTest extends TestCase
{
    public function testCompagnyChoiceNewDataUnauthorized(): void
    {
        $_SESSION = [];
        $_COOKIE = [];

        $result = Global_Controller::CompagnyChoiceNewData(9999);
        $this->assertFalse($result, "Un utilisateur non connecté ne doit pas pouvoir changer de compagnie");
    }

    public function testGlobalAjaxInstantiationAndRegisteredActions(): void
    {
        $ajax = new Global_Ajax();
        $this->assertInstanceOf(Global_Ajax::class, $ajax);

        $reflection = new \ReflectionClass($ajax);
        $prop = $reflection->getProperty('ListRequest');
        $prop->setAccessible(true);
        $list = $prop->getValue($ajax);

        $this->assertArrayHasKey('connectLogin', $list);
        $this->assertArrayHasKey('Logout', $list);
        $this->assertArrayHasKey('MenuListData', $list);
        $this->assertArrayHasKey('CompagnyChoiceData', $list);
    }
}
