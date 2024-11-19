<?php


namespace Module_Business;

use Core\ConfigUser;

class Business_Controller
{


  public static function CustomerList()
  {
    $result = Business_Request::CustomerList(ConfigUser::getUserId(), ConfigUser::getUserCompagnyChoice());


    return $result;
  }
}
