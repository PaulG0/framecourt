<?php

namespace Module_Global;

use Core\DatabaseConnection;
use PDO;
class Global_Request
{

  public static function GetMenuListData(Int $module, Int $level) 
  {
    $sql = 'SELECT * FROM `Core__menu_module` WHERE  `Id_moduleProject` = :ID_Module AND `level` <= :user_level ';
    $params = [
      ':ID_Module' => [$module, PDO::PARAM_INT],
      ':user_level' => [$level, PDO::PARAM_INT] 
    ];
    $result = DatabaseConnection::executeQuery($sql,$params,'fetchAll');

    return $result;
  } 

}