<?php


namespace Module_Global;


class Global_Controller {


  public static function GetMenuListData()
  {
   $result = Global_Request::GetMenuListData();
    return $result;
  }

}