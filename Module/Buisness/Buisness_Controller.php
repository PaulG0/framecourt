<?php


namespace Module_Buisness;


class Buisness_Controller {


  public static function GetMenuListData()
  {
   $result = Buisness_Request::GetMenuListData();
    return $result;
  }

}