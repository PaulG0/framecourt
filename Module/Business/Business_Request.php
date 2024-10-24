<?php

namespace Module_Business;

use Core\DatabaseConnection;
class Business_Request
{

  public static function GetMenuListData() : array
  {
    $sql = 'SELECT * FROM `Core__module` ';
    $result = DatabaseConnection::executeQuery($sql);
    return  $result;
  }

}