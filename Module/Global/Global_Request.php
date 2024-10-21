<?php

namespace Module_Global;

use Core\DatabaseConnection;
class Global_Request
{

  public static function GetMenuListData() : array
  {
    $sql = 'SELECT * FROM `Core__module` ';
    $result = DatabaseConnection::executeQuery($sql);
    var_dump($result);
    return  ['Global'];
  }

}