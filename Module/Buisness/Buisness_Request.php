<?php

namespace Module_Buisness;

use Core\DatabaseConnection;
class Buisness_Request
{

  public static function GetMenuListData() : array
  {
    $sql = 'SELECT * FROM `Core__module` ';
    $result = DatabaseConnection::executeQuery($sql);
    return  $result;
  }

}