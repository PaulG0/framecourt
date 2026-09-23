<?php


namespace Module_Global;

use Core\ConfigUser;
use Core\ConfigProtect;

class Global_Controller
{

  /**
   * 
   * @return array
   */
  public static function GetMenuListData(): array
  {
    $result['menu'] = ConfigUser::getModuleUser();
    $i = 0;
    foreach ($result['menu'] as $menu) {
      if ($menu['name'] == "Global") {

        $result['global_info']['default_name'] = $menu['name_public'];
      }
      //var_dump(Global_Request::GetMenuListData($menu["Id_moduleProject"],$menu['level']));
      $result['menu'][$i]['sub_level'] = Global_Request::GetMenuListData($menu["Id_moduleProject"], $menu['level']);
      $i++;
    }

    return $result;
  }

  /**
   * Summary of CompagnyChoiceData
   * @return array
   */
  public static function CompagnyChoiceData(): array
  {
    return ConfigUser::getUserCompanies();
  }
  public static function CompagnyChoiceNewData(Int $CompagnyChoiceNew): bool
  {
    if (!ConfigUser::validateSessionAndCookie()) {
      return false;
    }

    $userCompanies = ConfigUser::getUserCompanies();
    $allowedCompanyIds = array_map('intval', array_column($userCompanies['list'] ?? [], 'Id_compagny'));

    // L'option 0 correspond à "Toutes mes entreprises autorisées"
    if ($CompagnyChoiceNew === 0 || in_array($CompagnyChoiceNew, $allowedCompanyIds, true)) {
      $_SESSION['compagnyChoice'] = $CompagnyChoiceNew;
      return true;
    }

    error_log("Tentative non autorisée de sélection de compagnie ($CompagnyChoiceNew) par l'utilisateur ID: " . ConfigUser::getUserId());
    return false;
  }


  public function getDownloadSecureLink(string $file_key)
  {
    // Vérifie la session utilisateur
    if (!ConfigUser::validateSessionAndCookie()) {
      http_response_code(403);
      echo json_encode(["error" => "Accès refusé"]);
      return;
    }

    // Génère un token sécurisé (clé temporaire encodée)
    $encodedKey = ConfigProtect::encryptData([
      'file_key' => $file_key,
      'timestamp' => time(),
      'user_id' => $_SESSION['user_id']
    ]);

    $secureUrl = $_ENV['DOWNLOAD_URL'] . '/' . urlencode($encodedKey);

    echo json_encode(['secure_url' => $secureUrl]);
  }
}
