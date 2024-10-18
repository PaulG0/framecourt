<?php


namespace Module_Global;


class Global_Controller {


  public static function GetMenuListData()
  {

   $result = Global_Request::GetMenuListData();
   var_dump($result);
    return $result;
  }

}