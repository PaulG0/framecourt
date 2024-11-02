<?php


namespace Module_Business;

use Core\ConfigUser;

class Business_Controller
{


  public static function CustomerList()
  {
    $result = [ConfigUser::getUserCompagnyChoice()];
    return $result;
  }
}