<?php
namespace globals;

use Core\DatabaseConnection;
class Global_Request
{

  public static getModuleList()
  {
    $sql = 'SELECT * FROM module';
    $arguments = [];
    $result = DatabaseConnection::executeQuery($sql);
    return $result;
  }

}