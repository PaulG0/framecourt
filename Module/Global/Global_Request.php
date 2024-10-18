<?php

namespace Module_Global;

use Core\DatabaseConnection;
class Global_Request
{

  public static function GetMenuListData() : array
  {
    $sql = 'SELECT * FROM core__module';
    $result = DatabaseConnection::executeQuery($sql);
   
    return  $result;
  }

}