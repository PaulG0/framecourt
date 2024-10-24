<?php


namespace Module_Business;


class Business_Controller {


  public static function GetMenuListData()
  {
   $result = Business_Request::GetMenuListData();
    return $result;
  }

}