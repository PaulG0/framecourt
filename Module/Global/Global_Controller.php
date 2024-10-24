<?php


namespace Module_Global;

use Core\ConfigUser;

class Global_Controller
{


  public static function GetMenuListData()
  {
    $result['menu'] = ConfigUser::getModuleUser();
    $i = 0;
    foreach ($result['menu'] as $menu) {
      if ($menu['name'] == "Global") {

        $result['global_info']['default_name'] = $menu['name_public'];
      }
      //var_dump(Global_Request::GetMenuListData($menu["Id_moduleProject"],$menu['level']));
     $result['menu'][$i]['sub_level'] = Global_Request::GetMenuListData($menu["Id_moduleProject"],$menu['level']);
     $i++;
    }

    return $result;
  }
}
