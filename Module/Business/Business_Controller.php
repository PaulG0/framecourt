<?php


namespace Module_Business;

use Core\ConfigUser;

class Business_Controller
{


  public static function CustomerList(): array
  {
    $result = Business_Request::CustomerList(ConfigUser::getUserId(), ConfigUser::getUserCompagnyChoice());
    return $result;
  }
  public static function CustomerProTypeList(): array
  {
    $result = Business_Request::CustomerProTypeList();
    return $result;
  }

  public static function CustomerSaveForm($dataToSave): void
  {
    // Décoder les données JSON en tableau associatif
    $jsondata = json_decode($dataToSave, true);

    // Vérifier si la conversion JSON a réussi
    if (json_last_error() !== JSON_ERROR_NONE) {
      throw new \InvalidArgumentException("Invalid JSON data: " . json_last_error_msg());
    }

    // Vérifier si 'typeCustomer' existe dans le tableau
    if (isset($jsondata['client_type_form'])) {
      if ($jsondata['client_type_form'] === 'pro') {
        Business_Request::CustomerSavePro($jsondata['name'], $jsondata['vat_number'],  $jsondata['siret'], $jsondata['siren'], $jsondata['Id_Business__customers_pro_type'], ConfigUser::getUserCompagnyChoice());
      } else {
        // Appeler une méthode pour enregistrer un client particulier (non encore définie)
        Business_Request::CustomerSavePrivate($jsondata['firstname'], $jsondata['lastname'], $jsondata['birthday'], $jsondata['mail'], $jsondata['phone'], ConfigUser::getUserCompagnyChoice());
      }
    } else {
      throw new \InvalidArgumentException("'typeCustomer' key is missing in the data.");
    }
  }


  public static function CustomerEditForm($dataToSave): void
  {
    // Décoder les données JSON en tableau associatif
    $jsondata = json_decode($dataToSave, true);

    // Vérifier si la conversion JSON a réussi
    if (json_last_error() !== JSON_ERROR_NONE) {
      throw new \InvalidArgumentException("Invalid JSON data: " . json_last_error_msg());
    }

    // Vérifier si 'typeCustomer' existe dans le tableau
    if (isset($jsondata['client_type_form'])) {
      if ($jsondata['client_type_form'] == 'pro') {
        Business_Request::CustomerEditPro($jsondata['id_customer'], $jsondata['name'], $jsondata['vat_number'],  $jsondata['siret'], $jsondata['siren'], $jsondata['Id_Business__customers_pro_type']);
      } else {
        // Appeler une méthode pour enregistrer un client particulier (non encore définie)
        Business_Request::CustomerEditPrivate($jsondata['id_customer'], $jsondata['firstname'], $jsondata['lastname'], $jsondata['birthday'], $jsondata['mail'], $jsondata['phone']);
      }
    } else {
      throw new \InvalidArgumentException("'typeCustomer' key is missing in the data.");
    }
  }
  public static function getDataCustomers_pro(Int $id_customers): array
  {

    $id_user = ConfigUser::getUserId();
    $result = Business_Request::getInfoCustomerDetail_pro($id_customers, $id_user);

    return $result;
  }
  public static function getAdresseListCustomerDetail_pro(Int $id_customers): array
  {

    $id_user = ConfigUser::getUserId();
    $result = Business_Request::getAdresseListCustomerDetail_pro($id_customers, $id_user);

    return $result;
  }
}
