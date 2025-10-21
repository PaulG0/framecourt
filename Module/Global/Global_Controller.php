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
  public static function CompagnyChoiceNewData(Int $CompagnyChoiceNew): void
  {
    $_SESSION['compagnyChoice'] = $CompagnyChoiceNew;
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
