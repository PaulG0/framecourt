<?php


namespace Module_Business;

use Core\ConfigUser;

use Global\Global_EntrepriseApi;
use Global\Global_StringInteract;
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

  public static function CustomerSaveForm($dataToSave): array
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
        $created = Business_Request::CustomerSavePro(
          (string)($jsondata['name'] ?? ''),
          (string)($jsondata['vat_number'] ?? ''),
          (string)($jsondata['siret'] ?? ''),
          (string)($jsondata['siren'] ?? ''),
          (int)($jsondata['Id_Business__customers_pro_type'] ?? 5),
          ConfigUser::getUserCompagnyChoice()
        );

        $autoSync = !isset($jsondata['auto_sync']) || (string)$jsondata['auto_sync'] !== '0';
        $hasCode  = !empty($jsondata['siren']) || !empty($jsondata['siret']);
        $syncRes  = null;
        if ($autoSync && $hasCode && !empty($created['id_customer']) && !empty($created['id_customer_pro'])) {
          $syncRes = self::syncWebCustomerPro((int)$created['id_customer'], (int)$created['id_customer_pro']);
        }

        return [
          'success'         => true,
          'id_customer'     => (int)($created['id_customer'] ?? 0),
          'id_customer_pro' => (int)($created['id_customer_pro'] ?? 0),
          'synced'          => !empty($syncRes['success']),
        ];
      } else {
        Business_Request::CustomerSavePrivate(
          (string)($jsondata['firstname'] ?? ''),
          (string)($jsondata['lastname'] ?? ''),
          (string)($jsondata['birthday'] ?? ''),
          (string)($jsondata['mail'] ?? ''),
          (string)($jsondata['phone'] ?? ''),
          ConfigUser::getUserCompagnyChoice()
        );
        return ['success' => true];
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
        Business_Request::CustomerEditPro($jsondata['id_customer'], $jsondata['name'], $jsondata['vat_number'], $jsondata['siret'], $jsondata['siren'], $jsondata['Id_Business__customers_pro_type']);
      } else {
        // Appeler une méthode pour enregistrer un client particulier (non encore définie)
        Business_Request::CustomerEditPrivate($jsondata['id_customer'], $jsondata['firstname'], $jsondata['lastname'], $jsondata['birthday'], $jsondata['mail'], $jsondata['phone']);
      }
    } else {
      throw new \InvalidArgumentException("'typeCustomer' key is missing in the data.");
    }
  }






  private static function syncSiegeAddress(int $id_customer, array $siege, bool $isDefault = true): ?array
  {
    if (empty($siege)) {
      return null;
    }
    $streetParts = array_filter([
      trim((string)($siege['numero_voie'] ?? '')),
      trim((string)($siege['type_voie'] ?? '')),
      trim((string)($siege['libelle_voie'] ?? '')),
    ]);
    $street = !empty($streetParts) ? implode(' ', $streetParts) : trim((string)($siege['adresse'] ?? ''));
    $city = trim((string)($siege['libelle_commune'] ?? ''));
    $cp = (int)Global_StringInteract::onlyDigits((string)($siege['code_postal'] ?? '0'));
    $country = trim((string)($siege['libelle_pays_etranger'] ?? '')) ?: 'France';
    $additional = trim((string)($siege['complement_adresse'] ?? ''));

    if ($street === '' || $city === '' || $cp === 0) {
      return null;
    }

    $existing = Business_Request::checkExistingCustomerAddress($country, $city, $cp, $street, $additional, $id_customer);
    if ($existing == 0) {
      $newAddrId = Business_Request::createAddress($country, $city, $cp, $street, $additional);
      Business_Request::linkAddressToCustomer($newAddrId, $id_customer, $isDefault);
    } elseif ($existing == 1 || $existing == 2) {
      $addrId = Business_Request::getAddressId($country, $city, $cp, $street, $additional);
      if ($isDefault || $existing == 1) {
        Business_Request::linkAddressToCustomer($addrId, $id_customer, $isDefault);
      }
    }

    return [
      'country' => $country,
      'city' => $city,
      'cp' => $cp,
      'address' => $street,
      'additional_address' => $additional,
      'is_siege' => $isDefault,
    ];
  }

  /**
   * Synchronise le siège ET tous les établissements secondaires du client pro.
   */
  private static function syncAllCompanyAddresses(int $id_customer, array $company): array
  {
    $synced = [];
    $seenKeys = [];

    $siege = $company['siege'] ?? [];
    if (!empty($siege)) {
      $res = self::syncSiegeAddress($id_customer, $siege, true);
      if ($res) {
        $key = mb_strtolower($res['address'] . '|' . $res['cp'] . '|' . $res['city']);
        $seenKeys[$key] = true;
        $synced[] = $res;
      }
    }

    $siegeSiret = (string)($siege['siret'] ?? '');
    foreach (($company['matching_etablissements'] ?? []) as $etab) {
      $siret = (string)($etab['siret'] ?? '');
      $isSiege = !empty($etab['est_siege']) || ($siegeSiret !== '' && $siret === $siegeSiret);
      $res = self::syncSiegeAddress($id_customer, $etab, $isSiege);
      if ($res) {
        $key = mb_strtolower($res['address'] . '|' . $res['cp'] . '|' . $res['city']);
        if (!isset($seenKeys[$key])) {
          $seenKeys[$key] = true;
          $synced[] = $res;
        }
      }
    }

    return $synced;
  }

  private static function matchesDirigeantPerson(array $dirigeants, string $lastName, string $firstName, string $birthYear): bool
  {
    $targetLast = mb_strtolower(trim($lastName));
    $targetFirst = mb_strtolower(trim(explode(' ', $firstName)[0]));
    foreach ($dirigeants as $d) {
      if (($d['type_dirigeant'] ?? '') !== 'personne physique') {
        continue;
      }
      $dLast = mb_strtolower(trim((string)($d['nom'] ?? '')));
      $dFirst = mb_strtolower(trim((string)($d['prenoms'] ?? '')));
      $dYear = (string)($d['annee_de_naissance'] ?? '');
      if ($dLast === $targetLast && str_contains($dFirst, $targetFirst)) {
        if ($birthYear !== '' && $dYear !== '' && $birthYear !== $dYear) {
          continue;
        }
        return true;
      }
    }
    return false;
  }

  private static function ensureRelatedProCompany(array $company, int $compagnyChoice, string $firstName = '', string $lastName = ''): array
  {
    $siren = (string)($company['siren'] ?? '');
    $siege = $company['siege'] ?? [];
    $siret = (string)($siege['siret'] ?? ($siren . '00000'));
    $name = (string)($company['nom_complet'] ?? $company['nom_raison_sociale'] ?? $siren);
    $vat    = !empty($company['tva'][0]) ? (string)$company['tva'][0] : Global_EntrepriseApi::computeFrenchVat($siren);
    $typeId = Global_EntrepriseApi::mapNatureJuridiqueToTypeId((string)($company['nature_juridique'] ?? ''), 5);

    $existing = Business_Request::findCustomerProBySiren($siren);
    if ($existing) {
      $proId = (int)$existing['Id_Business__customers_pro'];
      $custId = (int)$existing['Id_Business__customers'];
      $status = 'existing';
    } else {
      Business_Request::CustomerSavePro($name, $vat, $siret, $siren, $typeId, $compagnyChoice);
      $created = Business_Request::findCustomerProBySiren($siren);
      $proId = (int)($created['Id_Business__customers_pro'] ?? 0);
      $custId = (int)($created['Id_Business__customers'] ?? 0);
      if ($custId > 0) {
        self::syncAllCompanyAddresses($custId, $company);
      }
      $status = 'created';
    }

    if ($proId > 0) {
      if ($firstName !== '' || $lastName !== '') {
        Business_Request::ensureProContactLinked($proId, $firstName, $lastName);
      }
      foreach (($company['dirigeants'] ?? []) as $d) {
        if (($d['type_dirigeant'] ?? '') === 'personne physique') {
          $dFirst = trim((string)($d['prenoms'] ?? ''));
          $dLast = trim((string)($d['nom'] ?? ''));
          if ($dFirst !== '' || $dLast !== '') {
            Business_Request::ensureProContactLinked($proId, $dFirst, $dLast);
          }
        }
      }
    }

    return [
      'id_customer' => $custId,
      'id_customer_pro' => $proId,
      'name' => $name,
      'siren' => $siren,
      'siret' => $siret,
      'city' => (string)($siege['libelle_commune'] ?? ''),
      'status' => $status,
    ];
  }
  public static function getAdresseListCustomerDetail_pro(int $id_customers): array
  {

    $id_user = ConfigUser::getUserId();
    $result = Business_Request::getAdresseListCustomerDetail_pro($id_customers, $id_user);

    return $result;
  }
  public static function AddAddressCustomerDetail_pro($dataJson)
  {

    // Décoder les données JSON en tableau associatif
    $jsondata = json_decode($dataJson, true);
    if (!isset($jsondata['is_default'])) {
      $jsondata['is_default'] = false;
    }

    $existingAddress = Business_Request::checkExistingCustomerAddress($jsondata["country"], $jsondata['city'], $jsondata['cp'], $jsondata['address'], $jsondata['additional_address'], $jsondata['id_customer']);
    $result = [];
    if ($existingAddress == 0) {

      $id_newAddress = Business_Request::createAddress($jsondata["country"], $jsondata['city'], $jsondata['cp'], $jsondata['address'], $jsondata['additional_address']);

      $result = Business_Request::linkAddressToCustomer($id_newAddress, $jsondata['id_customer'], $jsondata['is_default']);
    } elseif ($existingAddress == 1) {
      $id_Address = Business_Request::getAddressId($jsondata["country"], $jsondata['city'], $jsondata['cp'], $jsondata['address'], $jsondata['additional_address']);
      $result = Business_Request::linkAddressToCustomer($id_Address, $jsondata['id_customer'], $jsondata['is_default']);
    } elseif ($existingAddress == 2 && $jsondata['is_default'] == true) {

      $id_Address = Business_Request::getAddressId($jsondata["country"], $jsondata['city'], $jsondata['cp'], $jsondata['address'], $jsondata['additional_address']);

      $result = Business_Request::linkAddressToCustomer($id_Address, $jsondata['id_customer'], true);
    }
    return $result;
  }

  public static function getMemberListCustomerDetail_pro(int $id_customer): array
  {
    $result = Business_Request::getMemberListCustomerDetail_pro($id_customer);
    return $result;
  }

  public static function AddMemberCustomerDetail_pro($dataJson): array
  {
    $dataJson = json_decode($dataJson, true);
    $result = Business_Request::AddMemberCustomerDetail_pro($dataJson);
    return [];
  }

  public static function searchMemberCustomer(String $dataSearch, Int $id_customer): array
  {
    $result = Business_Request::searchMemberCustomer($dataSearch, $id_customer);
    return $result;
  }

  public static function getProjectListCustomerDetail_pro(Int $id_customer): array
  {
    $result = Business_Request::getProjectListCustomerDetail_pro($id_customer);
    return $result;
  }
  public static function getListServiceProCustomers_pro(Int $id_customer): array
  {
    $result = Business_Request::getListServiceProCustomers_pro($id_customer);
    return $result;
  }


  public static function removeMemberSend(int $id_customer, int $id_member)
  {
    // 1. Supprimer le lien
    $deleteLinkResult = Business_Request::unlinkCustomerProContact($id_customer, $id_member);

    // 2. Vérifier s'il reste d'autres liens
    $linkCountResult = Business_Request::countLinksForContact($id_member);
    if ($linkCountResult && $linkCountResult[0]['link_count'] == 0) {
      // 3. S'il n'y a plus de liens, supprimer complètement le contact
      $deleteContactResult = Business_Request::deleteCustomerProContact($id_member);
      return $deleteLinkResult && $deleteContactResult;
    }

    return $deleteLinkResult;
  }


  public static function removeAddressSend(int $id_customer, int $id_address)
  {
    // 1. Supprimer le lien entre l'adresse et le customer pro
    $deleteLinkResult = Business_Request::unlinkCustomerProAddress($id_customer, $id_address);

    // 2. Vérifier s'il reste d'autres liens
    $linkCountResult = Business_Request::countLinksForAddress($id_address);

    if ($linkCountResult && $linkCountResult['link_count'] == 0) {
      // 3. S'il n'y a plus de liens, supprimer complètement l'adresse
      $deleteAddressResult = Business_Request::deleteCustomerProAddress($id_address);
      return $deleteLinkResult && $deleteAddressResult;
    }

    return $deleteLinkResult;
  }


  private static function deletePhysicalFiles(array $privateNames): void
  {
    $uploadDir = BASE_DIR . 'Data/Business/Files/';
    foreach ($privateNames as $privateName) {
      if (empty($privateName)) {
        continue;
      }
      $filePath = $uploadDir . basename((string)$privateName);
      if (is_file($filePath)) {
        @unlink($filePath);
      }
    }
  }

  public static function removeProjectSend(int $idProject)
  {
    $res = Business_Request::deleteProjectCascade($idProject);
    self::deletePhysicalFiles($res['physical_files'] ?? []);
    return $res['success'] ?? false;
  }

  /**
   * Met à jour le nom et/ou le statut d'un projet.
   */
  public static function updateProject(int $idProject, ?string $name, ?string $status): array
  {
    if ($name === null && $status === null) {
      return ['success' => false, 'message' => 'Aucune donnée à mettre à jour.'];
    }

    // Validation du statut (3 caractères max)
    if ($status !== null) {
      $allowed = ['NEW','WIP','WAI','REV','END','CAN'];
      if (!in_array(strtoupper($status), $allowed, true)) {
        return ['success' => false, 'message' => 'Statut invalide.'];
      }
      $status = strtoupper($status);
    }

    // Validation du nom
    if ($name !== null) {
      $name = trim($name);
      if ($name === '') {
        return ['success' => false, 'message' => 'Le nom ne peut pas être vide.'];
      }
    }

    Business_Request::updateProject($idProject, $name, $status);
    return ['success' => true];
  }


  public static function AddProjectCustomer($dataJson)
  {
    $jsondata = json_decode($dataJson, true);

    if (!isset($jsondata['id_customer']) || !isset($jsondata['date_creation_project']) || !isset($jsondata['Name_project'])) {
      return ['success' => false, 'message' => 'Données incomplètes.'];
    }

    // Vérifier si un projet similaire existe déjà pour ce client
    $existingProjectId = Business_Request::checkExistingCustomerProject(
      $jsondata['id_customer'],
      $jsondata['date_creation_project'],
      $jsondata['Name_project']
    );

    if ($existingProjectId) {
      return ['success' => true, 'project_id' => $existingProjectId, 'message' => 'Projet déjà existant.'];
    }

    // Création du projet
    $projectId = Business_Request::createProject(
      $jsondata['id_customer'],
      $jsondata['date_creation_project'],
      $jsondata['Name_project']
    );

    return [
      'success' => (bool)$projectId,
      'project_id' => $projectId,
      'message' => $projectId ? 'Projet créé.' : 'Erreur lors de la création.'
    ];
  }


  public static function getProjectDetailById(int $id_project): array
  {
    $result = Business_Request::getProjectDetailById($id_project);
    return $result;
  }


  public static function createProductAndLinkToProject(String $productData): array
  {
    $productData = json_decode($productData, true);

    // Vérification des clés requises
    $requiredKeys = [
      'name',
      'reference',
      'price_ht',
      'quantity',
      'Id_Business__product_type_quantity',
      'Id_Business__vat',
      'Id_Business__project'
    ];

    foreach ($requiredKeys as $key) {
      if (!isset($productData[$key])) {
        return ['success' => false, 'message' => "Clé manquante : $key"];
      }
    }

    // Création du produit (table Business__product)
    $productId = Business_Request::createProduct(
      $productData['name'],
      $productData['reference'],
      floatval($productData['price_ht']),
      $productData['description'] ?? 'No Desc',
      intval($productData['Id_Business__vat']),
      intval($productData['Id_Business__product_type_quantity'])
    );

    if (!$productId) {
      return ['success' => false, 'message' => 'Erreur lors de la création du produit.'];
    }

    // Création du tier (table Business__product_tier)
    $tierId = Business_Request::createProductTier(
      $productId,
      floatval($productData['price_ht']),
      $productData['product_date_construction'] ?? date('Y-m-d'), // fallback à aujourd'hui
      intval($productData['Id_Business__vat']),
      intval($productData['Id_Business__constructor'] ?? 1), // valeur par défaut si absente
      intval($productData['Id_Business__type_property'] ?? 1),
      intval($productData['Id_Business__type'] ?? 1)
    );

    if (!$tierId) {
      return ['success' => false, 'message' => 'Erreur lors de la création du niveau de produit.'];
    }

    // Liaison du produit au projet (table Business__project_product)
    $linked = Business_Request::linkProductTierToProject(
      intval($productData['Id_Business__project']),
      $tierId,
      intval($productData['quantity'])
    );

    return [
      'success' => $linked,
      'product_id' => $productId,
      'product_tier_id' => $tierId,
      'message' => $linked ? 'Produit lié avec succès.' : 'Erreur lors du lien projet/produit.'
    ];
  }


  public static function createProductTierOnlyAndLinkToProject(String $productData): array
  {
    $productData = json_decode($productData, true);

    // Vérification des clés requises
    $requiredKeys = [
      'name',
      'price',
      'date_construction',
      'Id_Business__vat',
      'Id_Business__constructor',
      'Id_Business__type_property',
      'Id_Business__type',
      'quantity',
      'Id_Business__project'
    ];

    foreach ($requiredKeys as $key) {
      if (!isset($productData[$key])) {
        return ['success' => false, 'message' => "Clé manquante : $key"];
      }
    }

    // Création du produit dans Business__product (produit "virtuel" sans stock direct)
    $productId = Business_Request::createProduct(
      $productData['name'],
      $productData['reference'] ?? '',
      0, // prix stocké dans tier uniquement
      $productData['description'] ?? '',
      intval($productData['Id_Business__vat']),
      1 // Id_Business__product_type_quantity par défaut
    );

    if (!$productId) {
      return ['success' => false, 'message' => 'Erreur lors de la création du produit.'];
    }

    // Création du product_tier
    $tierId = Business_Request::createProductTier(
      $productData['name'],
      floatval($productData['price']),
      $productData['date_construction'],
      intval($productData['Id_Business__vat']),
      intval($productData['Id_Business__constructor']),
      intval($productData['Id_Business__type_property']),
      intval($productData['Id_Business__type'])
    );

    if (!$tierId) {
      return ['success' => false, 'message' => 'Erreur lors de la création du niveau de produit.'];
    }

    // Liaison au projet
    $linked = Business_Request::linkProductTierToProject(
      intval($productData['Id_Business__project']),
      $tierId,
      intval($productData['quantity'])
    );

    return [
      'success' => $linked,
      'product_id' => $productId,
      'product_tier_id' => $tierId,
      'message' => $linked ? 'Produit tier lié avec succès.' : 'Erreur lors du lien projet/produit tier.'
    ];
  }


  public static function getProductListByProject(Int $id_project): array
  {
    $result = Business_Request::getProductListByProject($id_project);
    return $result;
  }

  public static function removeProductProjectSend(int $idProject, Int $id_produit): array
  {
    $result = Business_Request::RemoveLinkPoductTierProject($idProject, $id_produit);
    $result2 = Business_Request::RemoveProductTier($id_produit);

    return [];
  }

  public static function getDataAddProductProject(): array
  {
    $result = [];

    $result['VAT'] = Business_Request::GetVATFullListForm();

    $result['constructor'] = Business_Request::GetConstrutorList();

    $result['type'] = Business_Request::GetTypeList();
    $result['property'] = Business_Request::GetTypePropertyList();
    return $result;
  }

  public static function getDataInfoProjectDetail(Int $idProject): array
  {
    $result = Business_Request::getDataInfoProjectDetail($idProject);
    return $result;
  }

  public static function getProjectFolderList(int $id_project, int $id_parent_folder): array
  {
    return Business_Request::getProjectFolderList($id_project, $id_parent_folder);
  }

  public static function createProjectFolder(string $dataJson): array
  {
    $data = json_decode($dataJson, true);

    $name = $data['name'] ?? '';
    $description = $data['description'] ?? '';
    $idProject = isset($data['Id_Business__project']) ? (int)$data['Id_Business__project'] : 0;
    $idParent = isset($data['Id_Business__project_folder_parent']) ? (int)$data['Id_Business__project_folder_parent'] : 0;

    if ($idProject <= 0) {
      return ['status' => 'error', 'message' => 'ID du projet manquant'];
    }

    return Business_Request::createProjectFolder($name, $description, $idProject, $idParent);
  }

  public static function getProjectFilesByFolder(int $idProject, int $idFolder): array
  {
    if ($idFolder < 0 || $idFolder === null) {
      $idFolder = 0; // Traiter les dossiers racine comme 0
    }
    return Business_Request::getProjectFilesByFolder($idProject, $idFolder);
  }



  public static function uploadProjectFiles(int $idProject, int $idFolder, array $files): array
  {
    if (empty($files) || empty($files['name'])) {
      return ['success' => false, 'message' => 'Aucun fichier reçu.'];
    }

    $uploadDir = BASE_DIR . '/Data/Business/Files/';
    if (!is_dir($uploadDir)) {
      mkdir($uploadDir, 0750, true);
    }

    // Liste blanche des extensions autorisées
    $allowedExtensions = ['pdf', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt', 'zip'];
    // Liste noire stricte de sécurité (défense en profondeur)
    $forbiddenExtensions = ['php', 'phtml', 'php3', 'php4', 'php5', 'php7', 'phar', 'inc', 'html', 'htm', 'js', 'svg', 'sh', 'exe', 'bat', 'cmd', 'cgi', 'pl', 'htaccess'];

    $maxFileSize = 25 * 1024 * 1024; // 25 Mo max

    $savedFiles = [];
    $errors = [];

    for ($i = 0; $i < count($files['name']); $i++) {
      $rawName = $files['name'][$i];
      $tmpPath = $files['tmp_name'][$i];
      $fileSize = $files['size'][$i] ?? 0;
      $fileError = $files['error'][$i] ?? UPLOAD_ERR_OK;

      if ($fileError !== UPLOAD_ERR_OK || !is_uploaded_file($tmpPath)) {
        $errors[] = "Erreur lors du téléversement du fichier : " . htmlspecialchars($rawName);
        continue;
      }

      if ($fileSize > $maxFileSize) {
        $errors[] = "Fichier trop volumineux (max 25 Mo) : " . htmlspecialchars($rawName);
        continue;
      }

      // Nettoyer et extraire l'extension
      $originalName = preg_replace('/[^\w\.\-\s]/u', '_', basename($rawName));
      $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

      // Validation stricte de l'extension
      if (!in_array($extension, $allowedExtensions, true) || in_array($extension, $forbiddenExtensions, true)) {
        $errors[] = "Type de fichier non autorisé : " . htmlspecialchars($originalName);
        continue;
      }

      // Validation du type MIME
      $finfo = new \finfo(FILEINFO_MIME_TYPE);
      $mimeType = $finfo->file($tmpPath);
      if (strpos($mimeType, 'php') !== false || strpos($mimeType, 'text/html') !== false || strpos($mimeType, 'application/x-httpd-php') !== false) {
        $errors[] = "Type MIME dangereux détecté : " . htmlspecialchars($originalName);
        continue;
      }

      // Génération d'un nom physique unique et imprédictible (anti-collision et anti-RCE)
      $privateName = 'file_' . bin2hex(random_bytes(16)) . '.' . $extension;
      $destination = $uploadDir . $privateName;

      if (move_uploaded_file($tmpPath, $destination)) {
        // Permissions restreintes sur le fichier sauvegardé
        @chmod($destination, 0640);

        $fileKey = sha1($privateName . microtime(true) . bin2hex(random_bytes(8)));

        // Appel cohérent à Business_Request
        $fileId = Business_Request::insertProjectFileFull(
          $originalName,
          $privateName,
          $fileKey,
          $idProject,
          $idFolder ?: null
        );

        $savedFiles[] = [
          'id'       => $fileId,
          'name'     => $originalName,
          'file_key' => $fileKey
        ];
      } else {
        $errors[] = "Échec de l'enregistrement du fichier : " . htmlspecialchars($originalName);
      }
    }

    $message = count($savedFiles) . ' fichier(s) enregistré(s) avec succès.';
    if (!empty($errors)) {
      $message .= ' Avertissements : ' . implode(' | ', $errors);
    }

    return [
      'success' => !empty($savedFiles),
      'message' => empty($savedFiles)
        ? (!empty($errors) ? implode(' | ', $errors) : 'Aucun fichier n’a pu être sauvegardé.')
        : $message,
      'files' => $savedFiles
    ];
  }





  public static function deleteProjectFile(int $idFile): array
  {
    $file = Business_Request::getProjectFileById($idFile);
    if (!$file) {
      return ['status' => 'error', 'message' => 'Fichier introuvable'];
    }

    self::deletePhysicalFiles([$file['private_name'] ?? '']);

    Business_Request::deleteProjectFile($idFile);
    return ['status' => 'success', 'message' => 'Fichier supprimé'];
  }



  public static function deleteProjectFolderRecursive(int $folderId): bool
  {
    // 1️⃣ Supprimer tous les fichiers du dossier (physiques + BDD)
    $files = Business_Request::getFilesDirectInFolder($folderId);
    foreach ($files as $file) {
      self::deletePhysicalFiles([$file['private_name'] ?? '']);
      Business_Request::deleteProjectFile((int)$file['Id_Business__project_file']);
    }

    // 2️⃣ Supprimer tous les sous-dossiers récursivement
    $subfolders = Business_Request::getSubFolders($folderId);
    foreach ($subfolders as $sub) {
      self::deleteProjectFolderRecursive((int)$sub['Id_Business__project_folder']);
    }

    // 3️⃣ Supprimer le dossier lui-même
    Business_Request::deleteProjectFolder($folderId);

    return true;
  }

    public static function getDataCustomers_pro(int $id_customers): array
    {
        $id_user = ConfigUser::getUserId();
        $result = Business_Request::getInfoCustomerDetail_pro($id_customers, $id_user);

        if (!empty($result['Id_Business__customers_pro'])) {
            $addons = Business_Request::getCustomerProDataAddons((int)$result['Id_Business__customers_pro']);
            foreach ($addons as $addon) {
                if ($addon['name'] === 'web_financial_profile') {
                    $decoded = json_decode((string)$addon['data_value'], true);
                    if (is_array($decoded)) {
                        $result['financial_profile'] = $decoded;
                        $result['financial_last_sync'] = $addon['date_creation'];
                    }
                }
            }
        }

        return $result;
    }

    public static function syncWebCustomerPro(int $id_customer, int $id_customer_pro): array
    {
        $id_user      = ConfigUser::getUserId();
        $customerInfo = Business_Request::getInfoCustomerDetail_pro($id_customer, $id_user);
        if (empty($customerInfo)) {
            return ['success' => false, 'message' => 'Client introuvable.'];
        }

        $rawSiret  = Global_StringInteract::onlyDigits((string)($customerInfo['siret'] ?? ''));
        $rawSiren  = Global_StringInteract::onlyDigits((string)($customerInfo['siren'] ?? ''));
        $queryCode = strlen($rawSiret) === 14 ? $rawSiret : (strlen($rawSiren) === 9 ? $rawSiren : ($rawSiret ?: $rawSiren));

        if ($queryCode === '') {
            return ['success' => false, 'message' => 'Veuillez renseigner un numéro SIRET ou SIREN avant de synchroniser.'];
        }

        $company = Global_EntrepriseApi::findByCode($queryCode);
        if (!$company) {
            return ['success' => false, 'message' => "Aucune entreprise trouvée sur l'annuaire officiel pour {$queryCode}."];
        }

        $siren       = (string)($company['siren'] ?? substr($queryCode, 0, 9));
        $siege       = $company['siege'] ?? [];
        $siret       = (string)($siege['siret'] ?? ($rawSiret ?: $siren . '00000'));
        $name        = (string)($company['nom_complet'] ?? $company['nom_raison_sociale'] ?? $customerInfo['pro_name'] ?? '');
        $vatNumber   = !empty($company['tva'][0]) ? (string)$company['tva'][0] : Global_EntrepriseApi::computeFrenchVat($siren);
        $legalTypeId = Global_EntrepriseApi::mapNatureJuridiqueToTypeId(
            (string)($company['nature_juridique'] ?? ''),
            (int)($customerInfo['Id_Business__customers_pro_type'] ?? 5)
        );

        $targetProId = $id_customer_pro > 0 ? $id_customer_pro : (int)($customerInfo['Id_Business__customers_pro'] ?? 0);
        if ($targetProId > 0) {
            Business_Request::CustomerEditPro($targetProId, $name, $vatNumber, $siret, $siren, $legalTypeId);
        }

        $syncedAddresses = self::syncAllCompanyAddresses($id_customer, $company);
        $syncedAddress   = $syncedAddresses[0] ?? null;
        [$dirigeants, $relatedCompanies] = self::syncDirigeantsAndRelatedCompanies($company, $siren, $targetProId);

        $financialProfile = Global_EntrepriseApi::buildFinancialProfile($siren, $company, $dirigeants);

        // Fusionner les parts sociales manuelles / auto déjà enregistrées
        if ($targetProId > 0) {
            self::applyStoredSharesToProfile($targetProId, $company, $financialProfile);
            Business_Request::upsertCustomerProDataAddon(
                $targetProId,
                'web_financial_profile',
                json_encode($financialProfile, JSON_UNESCAPED_UNICODE)
            );
        }

        return [
            'success'           => true,
            'company'           => [
                'name'                => $name,
                'siren'               => $siren,
                'siret'               => $siret,
                'vat_number'          => $vatNumber,
                'legal_type_id'       => $legalTypeId,
                'date_creation'       => (string)($company['date_creation'] ?? ''),
                'activite_principale' => (string)($company['activite_principale'] ?? ''),
            ],
            'address'           => $syncedAddress,
            'addresses_count'   => count($syncedAddresses),
            'dirigeants'        => $dirigeants,
            'related_companies' => $relatedCompanies,
            'financials'        => $financialProfile,
        ];
    }

    private static function syncDirigeantsAndRelatedCompanies(array $company, string $mainSiren, int $targetProId): array
    {
        $dirigeants       = [];
        $relatedCompanies = [];
        $seenSirens       = [$mainSiren => true];
        $compagnyChoice   = ConfigUser::getUserCompagnyChoice();

        foreach (($company['dirigeants'] ?? []) as $dirigeant) {
            $typeDirigeant = $dirigeant['type_dirigeant'] ?? '';

            if ($typeDirigeant === 'personne physique') {
                $lastName  = trim((string)($dirigeant['nom'] ?? ''));
                $firstName = trim((string)($dirigeant['prenoms'] ?? ''));
                $birthYear = (string)($dirigeant['annee_de_naissance'] ?? '');
                $qualite   = (string)($dirigeant['qualite'] ?? '');

                if ($targetProId > 0 && ($firstName !== '' || $lastName !== '')) {
                    Business_Request::ensureProContactLinked($targetProId, $firstName, $lastName);
                }

                $dirigeants[] = [
                    'type'               => 'personne physique',
                    'firstname'          => $firstName,
                    'lastname'           => $lastName,
                    'qualite'            => $qualite,
                    'annee_de_naissance' => $birthYear,
                ];

                if ($lastName !== '' && $firstName !== '') {
                    $otherSearch = Global_EntrepriseApi::searchEntreprise([
                        'nom_personne'       => $lastName,
                        'prenoms_personne'   => $firstName,
                        'etat_administratif' => 'A',
                        'per_page'           => 10,
                    ]);
                    foreach (($otherSearch['results'] ?? []) as $other) {
                        $otherSiren = (string)($other['siren'] ?? '');
                        if ($otherSiren === '' || isset($seenSirens[$otherSiren])) {
                            continue;
                        }
                        if (!self::matchesDirigeantPerson($other['dirigeants'] ?? [], $lastName, $firstName, $birthYear)) {
                            continue;
                        }
                        $seenSirens[$otherSiren] = true;
                        $relatedCompanies[] = self::ensureRelatedProCompany($other, $compagnyChoice, $firstName, $lastName);
                        if (count($relatedCompanies) >= 15) {
                            break;
                        }
                    }
                }
            } elseif ($typeDirigeant === 'personne morale') {
                $pmSiren = Global_StringInteract::onlyDigits((string)($dirigeant['siren'] ?? ''));
                $pmName  = (string)($dirigeant['denomination'] ?? '');

                $pmCustId = 0;
                $pmProId  = 0;

                if ($pmSiren !== '' && !isset($seenSirens[$pmSiren])) {
                    $pmCompany = Global_EntrepriseApi::findByCode($pmSiren);
                    if ($pmCompany && ($pmCompany['siren'] ?? '') === $pmSiren) {
                        $seenSirens[$pmSiren] = true;
                        $ensured = self::ensureRelatedProCompany($pmCompany, $compagnyChoice);
                        $pmCustId = (int)($ensured['id_customer'] ?? 0);
                        $pmProId  = (int)($ensured['id_customer_pro'] ?? 0);
                        $relatedCompanies[] = $ensured;
                    }
                } elseif ($pmSiren !== '') {
                    $existingPm = Business_Request::findCustomerProBySiren($pmSiren);
                    if ($existingPm) {
                        $pmCustId = (int)($existingPm['Id_Business__customers'] ?? 0);
                        $pmProId  = (int)($existingPm['Id_Business__customers_pro'] ?? 0);
                    }
                }

                $dirigeants[] = [
                    'type'            => 'personne morale',
                    'denomination'    => $pmName,
                    'siren'           => $pmSiren,
                    'qualite'         => (string)($dirigeant['qualite'] ?? ''),
                    'id_customer'     => $pmCustId,
                    'id_customer_pro' => $pmProId,
                ];
            }
        }

        return [$dirigeants, $relatedCompanies];
    }

    public static function getRelatedCompaniesByCustomer(
        int $id_customer,
        ?string $targetSiren = null,
        ?string $targetFirstname = null,
        ?string $targetLastname = null
    ): array {
        try {
            $cleanTargetSiren = $targetSiren ? Global_StringInteract::onlyDigits($targetSiren) : '';
            $cleanFirst       = trim((string)$targetFirstname);
            $cleanLast        = trim((string)$targetLastname);

            $customer = $id_customer > 0 ? Business_Request::getCustomerIdentityForRelatedSearch($id_customer) : [];
            if (empty($customer) && $cleanTargetSiren === '' && $cleanFirst === '' && $cleanLast === '') {
                return ['success' => false, 'message' => 'Client introuvable.', 'companies' => []];
            }

            $isPro                 = !empty($customer['Id_Business__customers_pro']);
            $companiesBySiren      = [];
            $companiesWithoutSiren = [];
            $mainSiren             = $isPro ? Global_StringInteract::onlyDigits((string)($customer['siren'] ?? '')) : '';

            // Cas 1 : Ciblage direct d'une personne morale (actionnaire / dirigeant société via SIREN)
            if ($cleanTargetSiren !== '') {
                $local = Business_Request::findCustomerProBySiren($cleanTargetSiren);
                if ($local) {
                    $companiesBySiren[$cleanTargetSiren] = [
                        'name'            => (string)($local['name'] ?? $cleanTargetSiren),
                        'siren'           => $cleanTargetSiren,
                        'siret'           => (string)($local['siret'] ?? ''),
                        'role'            => 'Personne morale liée (ERP)',
                        'city'            => '',
                        'in_erp'          => true,
                        'id_customer'     => (int)$local['Id_Business__customers'],
                        'id_customer_pro' => (int)$local['Id_Business__customers_pro'],
                    ];
                } else {
                    $apiCompany = Global_EntrepriseApi::findByCode($cleanTargetSiren);
                    if ($apiCompany) {
                        $siege = $apiCompany['siege'] ?? [];
                        $companiesBySiren[$cleanTargetSiren] = [
                            'name'            => (string)($apiCompany['nom_complet'] ?? $apiCompany['nom_raison_sociale'] ?? $cleanTargetSiren),
                            'siren'           => $cleanTargetSiren,
                            'siret'           => (string)($siege['siret'] ?? ''),
                            'role'            => 'Personne morale liée',
                            'city'            => (string)($siege['libelle_commune'] ?? ''),
                            'in_erp'          => false,
                            'id_customer'     => 0,
                            'id_customer_pro' => 0,
                        ];
                    }
                }

                return [
                    'success'        => true,
                    'customer_label' => $cleanTargetSiren,
                    'is_pro'         => $isPro,
                    'companies'      => array_values($companiesBySiren),
                ];
            }

            // Cas 2 : Ciblage direct d'une personne physique (actionnaire, dirigeant ou membre)
            if ($cleanFirst !== '' || $cleanLast !== '') {
                if ($cleanFirst !== '' && $cleanLast !== '') {
                    foreach (Business_Request::getLocalCompaniesByPersonName($cleanFirst, $cleanLast) as $localRow) {
                        $s = Global_StringInteract::onlyDigits((string)($localRow['siren'] ?? ''));
                        $entry = [
                            'name'            => (string)$localRow['name'],
                            'siren'           => $s,
                            'siret'           => (string)($localRow['siret'] ?? ''),
                            'role'            => "Contact / Dirigeant ({$cleanFirst} {$cleanLast})",
                            'city'            => '',
                            'in_erp'          => true,
                            'id_customer'     => (int)$localRow['Id_Business__customers'],
                            'id_customer_pro' => (int)$localRow['Id_Business__customers_pro'],
                        ];
                        if ($s !== '') {
                            $companiesBySiren[$s] = $entry;
                        } else {
                            $companiesWithoutSiren[] = $entry;
                        }
                    }

                    $apiRes = Global_EntrepriseApi::searchEntreprise([
                        'nom_personne'       => $cleanLast,
                        'prenoms_personne'   => $cleanFirst,
                        'etat_administratif' => 'A',
                        'per_page'           => 15,
                    ]);
                    foreach (($apiRes['results'] ?? []) as $other) {
                        $s = Global_StringInteract::onlyDigits((string)($other['siren'] ?? ''));
                        if ($s === '' || isset($companiesBySiren[$s])) {
                            continue;
                        }
                        if (!self::matchesDirigeantPerson($other['dirigeants'] ?? [], $cleanLast, $cleanFirst, '')) {
                            continue;
                        }
                        $local = Business_Request::findCustomerProBySiren($s);
                        $siege = $other['siege'] ?? [];
                        $qualite = 'Dirigeant';
                        foreach (($other['dirigeants'] ?? []) as $d) {
                            if (($d['type_dirigeant'] ?? '') === 'personne physique'
                                && mb_strtolower(trim((string)($d['nom'] ?? ''))) === mb_strtolower($cleanLast)) {
                                $qualite = (string)($d['qualite'] ?? 'Dirigeant');
                                break;
                            }
                        }

                        $companiesBySiren[$s] = [
                            'name'            => (string)($other['nom_complet'] ?? $other['nom_raison_sociale'] ?? $s),
                            'siren'           => $s,
                            'siret'           => (string)($siege['siret'] ?? ''),
                            'role'            => "{$qualite} ({$cleanFirst} {$cleanLast})",
                            'city'            => (string)($siege['libelle_commune'] ?? ''),
                            'in_erp'          => !empty($local),
                            'id_customer'     => (int)($local['Id_Business__customers'] ?? 0),
                            'id_customer_pro' => (int)($local['Id_Business__customers_pro'] ?? 0),
                        ];
                    }
                }

                return [
                    'success'        => true,
                    'customer_label' => trim("{$cleanFirst} {$cleanLast}"),
                    'is_pro'         => $isPro,
                    'companies'      => array_merge(array_values($companiesBySiren), $companiesWithoutSiren),
                ];
            }

            // Cas 3 : Recherche globale sur toute la fiche client (comportement existant)
            if ($isPro) {
                $proId = (int)$customer['Id_Business__customers_pro'];

                $addons = Business_Request::getCustomerProDataAddons($proId);
                foreach ($addons as $addon) {
                    if ($addon['name'] === 'web_financial_profile') {
                        $profile = json_decode((string)$addon['data_value'], true);
                        foreach (($profile['dirigeants'] ?? []) as $dir) {
                            if (($dir['type'] ?? '') === 'personne morale' && !empty($dir['siren'])) {
                                $s = Global_StringInteract::onlyDigits((string)$dir['siren']);
                                if ($s !== '' && $s !== $mainSiren) {
                                    $local = Business_Request::findCustomerProBySiren($s);
                                    $companiesBySiren[$s] = [
                                        'name'            => (string)($dir['denomination'] ?? ($local['name'] ?? $s)),
                                        'siren'           => $s,
                                        'siret'           => (string)($local['siret'] ?? ''),
                                        'role'            => (string)($dir['qualite'] ?? 'Dirigeant (Personne morale)'),
                                        'city'            => '',
                                        'in_erp'          => !empty($local),
                                        'id_customer'     => (int)($local['Id_Business__customers'] ?? 0),
                                        'id_customer_pro' => (int)($local['Id_Business__customers_pro'] ?? 0),
                                    ];
                                }
                            }
                        }
                    }
                }

                $members = Business_Request::getMemberListCustomerDetail_pro($id_customer) ?: [];
                foreach ($members as $member) {
                    $fName = trim((string)($member['prenom'] ?? ''));
                    $lName = trim((string)($member['nom'] ?? ''));
                    if ($fName === '' || $lName === '') {
                        continue;
                    }

                    foreach (Business_Request::getLocalCompaniesByPersonName($fName, $lName) as $localRow) {
                        $s = Global_StringInteract::onlyDigits((string)($localRow['siren'] ?? ''));
                        if ($s !== '' && $s === $mainSiren) {
                            continue;
                        }
                        $entry = [
                            'name'            => (string)$localRow['name'],
                            'siren'           => $s,
                            'siret'           => (string)($localRow['siret'] ?? ''),
                            'role'            => "Via {$fName} {$lName}",
                            'city'            => '',
                            'in_erp'          => true,
                            'id_customer'     => (int)$localRow['Id_Business__customers'],
                            'id_customer_pro' => (int)$localRow['Id_Business__customers_pro'],
                        ];
                        if ($s !== '') {
                            $companiesBySiren[$s] = $entry;
                        } else {
                            $companiesWithoutSiren[] = $entry;
                        }
                    }

                    $apiRes = Global_EntrepriseApi::searchEntreprise([
                        'nom_personne'       => $lName,
                        'prenoms_personne'   => $fName,
                        'etat_administratif' => 'A',
                        'per_page'           => 10,
                    ]);
                    foreach (($apiRes['results'] ?? []) as $other) {
                        $s = Global_StringInteract::onlyDigits((string)($other['siren'] ?? ''));
                        if ($s === '' || $s === $mainSiren || isset($companiesBySiren[$s])) {
                            continue;
                        }
                        if (!self::matchesDirigeantPerson($other['dirigeants'] ?? [], $lName, $fName, '')) {
                            continue;
                        }
                        $local = Business_Request::findCustomerProBySiren($s);
                        $siege = $other['siege'] ?? [];
                        $companiesBySiren[$s] = [
                            'name'            => (string)($other['nom_complet'] ?? $other['nom_raison_sociale'] ?? $s),
                            'siren'           => $s,
                            'siret'           => (string)($siege['siret'] ?? ''),
                            'role'            => "Dirigeant ({$fName} {$lName})",
                            'city'            => (string)($siege['libelle_commune'] ?? ''),
                            'in_erp'          => !empty($local),
                            'id_customer'     => (int)($local['Id_Business__customers'] ?? 0),
                            'id_customer_pro' => (int)($local['Id_Business__customers_pro'] ?? 0),
                        ];
                    }
                }

                $label = (string)($customer['pro_name'] ?? 'Entreprise');
            } else {
                $fName = trim((string)($customer['firstname'] ?? ''));
                $lName = trim((string)($customer['lastname'] ?? ''));
                $label = trim("{$fName} {$lName}");

                if ($fName !== '' && $lName !== '') {
                    foreach (Business_Request::getLocalCompaniesByPersonName($fName, $lName) as $localRow) {
                        $s = Global_StringInteract::onlyDigits((string)($localRow['siren'] ?? ''));
                        $entry = [
                            'name'            => (string)$localRow['name'],
                            'siren'           => $s,
                            'siret'           => (string)($localRow['siret'] ?? ''),
                            'role'            => 'Contact / Dirigeant (ERP)',
                            'city'            => '',
                            'in_erp'          => true,
                            'id_customer'     => (int)$localRow['Id_Business__customers'],
                            'id_customer_pro' => (int)$localRow['Id_Business__customers_pro'],
                        ];
                        if ($s !== '') {
                            $companiesBySiren[$s] = $entry;
                        } else {
                            $companiesWithoutSiren[] = $entry;
                        }
                    }

                    $apiRes = Global_EntrepriseApi::searchEntreprise([
                        'nom_personne'       => $lName,
                        'prenoms_personne'   => $fName,
                        'etat_administratif' => 'A',
                        'per_page'           => 15,
                    ]);
                    foreach (($apiRes['results'] ?? []) as $other) {
                        $s = Global_StringInteract::onlyDigits((string)($other['siren'] ?? ''));
                        if ($s === '' || isset($companiesBySiren[$s])) {
                            continue;
                        }
                        if (!self::matchesDirigeantPerson($other['dirigeants'] ?? [], $lName, $fName, '')) {
                            continue;
                        }
                        $local = Business_Request::findCustomerProBySiren($s);
                        $siege = $other['siege'] ?? [];
                        $qualite = 'Dirigeant';
                        foreach (($other['dirigeants'] ?? []) as $d) {
                            if (($d['type_dirigeant'] ?? '') === 'personne physique'
                                && mb_strtolower(trim((string)($d['nom'] ?? ''))) === mb_strtolower($lName)) {
                                $qualite = (string)($d['qualite'] ?? 'Dirigeant');
                                break;
                            }
                        }

                        $companiesBySiren[$s] = [
                            'name'            => (string)($other['nom_complet'] ?? $other['nom_raison_sociale'] ?? $s),
                            'siren'           => $s,
                            'siret'           => (string)($siege['siret'] ?? ''),
                            'role'            => $qualite,
                            'city'            => (string)($siege['libelle_commune'] ?? ''),
                            'in_erp'          => !empty($local),
                            'id_customer'     => (int)($local['Id_Business__customers'] ?? 0),
                            'id_customer_pro' => (int)($local['Id_Business__customers_pro'] ?? 0),
                        ];
                    }
                }
            }

            $companies = array_merge(array_values($companiesBySiren), $companiesWithoutSiren);

            return [
                'success'        => true,
                'customer_label' => $label,
                'is_pro'         => $isPro,
                'companies'      => $companies,
            ];
        } catch (\Throwable $e) {
            error_log('getRelatedCompaniesByCustomer error: ' . $e->getMessage());
            return [
                'success'   => false,
                'message'   => 'Erreur lors de la recherche des entreprises liées.',
                'companies' => [],
            ];
        }
    }
    public static function getDataCustomers_private(int $id_customers): array
    {
        $id_user = ConfigUser::getUserId();
        return Business_Request::getInfoCustomerDetail_private($id_customers, $id_user);
    }

    public static function deleteCustomer(int $id_customer): array
    {
        if ($id_customer <= 0) {
            return ['success' => false, 'message' => 'Identifiant client invalide.'];
        }

        $id_user = ConfigUser::getUserId();
        $customerInfo = Business_Request::getInfoCustomerDetail_pro($id_customer, $id_user);
        if (empty($customerInfo)) {
            return ['success' => false, 'message' => 'Client introuvable ou accès non autorisé.'];
        }

        $res = Business_Request::deleteCustomerCascade($id_customer);

        // Supprimer les fichiers physiques associés sur le disque
        self::deletePhysicalFiles($res['physical_files'] ?? []);

        return [
            'success' => $res['success'],
            'message' => $res['success'] ? 'Client et toutes ses données associées supprimés.' : 'Erreur lors de la suppression du client.'
        ];
    }

    /**
     * Applique les parts sociales enregistrées (et auto-détecte 100% pour EURL/SASU unipersonnelles).
     */
    private static function applyStoredSharesToProfile(int $id_customer_pro, array $company, array &$financialProfile): void
    {
        $nature = (string)($company['nature_juridique'] ?? '');
        $isUnipersonnelle = in_array($nature, ['5498', '5720'], true);

        $addons = Business_Request::getCustomerProDataAddons($id_customer_pro);
        $storedShares = [];
        foreach ($addons as $addon) {
            if ($addon['name'] === 'shareholders_ownership') {
                $decoded = json_decode((string)$addon['data_value'], true);
                if (is_array($decoded)) {
                    $storedShares = $decoded;
                }
            }
        }

        // Si unipersonnelle et 1 seul dirigeant, pré-remplir 100% si non déjà défini
        $dirigeants = $financialProfile['dirigeants'] ?? [];
        if ($isUnipersonnelle && count($dirigeants) === 1 && empty($storedShares)) {
            $d = $dirigeants[0];
            $isMorale = ($d['type'] ?? '') === 'personne morale';
            $key = $isMorale
                ? ('pm_' . ($d['siren'] ?? mb_strtolower((string)($d['denomination'] ?? ''))))
                : ('pp_' . mb_strtolower(trim(($d['firstname'] ?? '') . ' ' . ($d['lastname'] ?? ''))));

            $storedShares[$key] = [
                'type'        => $d['type'] ?? 'personne physique',
                'siren'       => (string)($d['siren'] ?? ''),
                'firstname'   => (string)($d['firstname'] ?? ''),
                'lastname'    => (string)($d['lastname'] ?? ''),
                'denomination'=> (string)($d['denomination'] ?? ''),
                'parts'       => 100.0,
            ];
            Business_Request::upsertCustomerProDataAddon(
                $id_customer_pro,
                'shareholders_ownership',
                json_encode($storedShares, JSON_UNESCAPED_UNICODE)
            );
        }

        if (!empty($storedShares)) {
            $byKey = [];
            foreach (($financialProfile['actionnaires'] ?? []) as $act) {
                $k = (($act['type'] ?? '') === 'personne morale')
                    ? ('pm_' . ($act['siren'] ?? mb_strtolower((string)($act['denomination'] ?? ''))))
                    : ('pp_' . mb_strtolower(trim(($act['firstname'] ?? '') . ' ' . ($act['lastname'] ?? ''))));
                $byKey[$k] = $act;
            }
            foreach ($storedShares as $k => $s) {
                $existing = $byKey[$k] ?? [];
                $byKey[$k] = array_merge($existing, [
                    'type'               => $s['type'] ?? ($existing['type'] ?? 'personne physique'),
                    'siren'              => $s['siren'] ?? ($existing['siren'] ?? ''),
                    'firstname'          => $s['firstname'] ?? ($existing['firstname'] ?? ''),
                    'lastname'           => $s['lastname'] ?? ($existing['lastname'] ?? ''),
                    'denomination'       => $s['denomination'] ?? ($existing['denomination'] ?? ''),
                    'pourcentage_parts'  => (float)($s['parts'] ?? 0),
                ]);
            }
            $financialProfile['actionnaires'] = array_values($byKey);
        }
    }

    /**
     * Recherche multi-critères d'entreprises (SIRET, SIREN, TVA, nom, adresse) pour l'ajout rapide.
     */
    public static function searchCompanyWeb(string $query): array
    {
        $items = Global_EntrepriseApi::searchCompaniesSmart($query, 15);
        foreach ($items as &$item) {
            $local = Business_Request::findCustomerProBySiren((string)$item['siren']);
            $item['in_erp']          = !empty($local);
            $item['id_customer']     = (int)($local['Id_Business__customers'] ?? 0);
            $item['id_customer_pro'] = (int)($local['Id_Business__customers_pro'] ?? 0);
        }
        unset($item);

        return [
            'success' => true,
            'results' => $items,
        ];
    }

    /**
     * Importe et synchronise complètement une entreprise dans l'ERP à partir de son SIREN.
     */
    public static function importCompanyBySiren(string $siren): array
    {
        $cleanSiren = Global_StringInteract::onlyDigits($siren);
        if (strlen($cleanSiren) !== 9) {
            return ['success' => false, 'message' => 'Numéro SIREN invalide (9 chiffres requis).'];
        }

        $company = Global_EntrepriseApi::findByCode($cleanSiren);
        if (!$company) {
            return ['success' => false, 'message' => "Aucune entreprise trouvée pour le SIREN {$cleanSiren}."];
        }

        $compagnyChoice = ConfigUser::getUserCompagnyChoice();
        $ensured = self::ensureRelatedProCompany($company, $compagnyChoice);

        if (!empty($ensured['id_customer']) && !empty($ensured['id_customer_pro'])) {
            self::syncWebCustomerPro((int)$ensured['id_customer'], (int)$ensured['id_customer_pro']);
        }

        return [
            'success'         => true,
            'id_customer'     => (int)($ensured['id_customer'] ?? 0),
            'id_customer_pro' => (int)($ensured['id_customer_pro'] ?? 0),
            'name'            => (string)($ensured['name'] ?? ''),
            'siren'           => $cleanSiren,
        ];
    }

    /**
     * Enregistre le pourcentage de parts sociales pour une partie prenante (PP ou PM).
     */
    public static function saveStakeholderShare(
        int $id_customer_pro,
        string $entity_type,
        int $id_contact,
        string $siren,
        string $label,
        float $percent
    ): array {
        if ($id_customer_pro <= 0) {
            return ['success' => false, 'message' => 'Identifiant client pro invalide.'];
        }
        $pct = max(0.0, min(100.0, $percent));

        if ($entity_type === 'personne physique' && $id_contact > 0) {
            Business_Request::upsertContactPropertyShare($id_customer_pro, $id_contact, $pct);
        }

        $addons = Business_Request::getCustomerProDataAddons($id_customer_pro);
        $storedShares = [];
        $profile = null;
        foreach ($addons as $addon) {
            if ($addon['name'] === 'shareholders_ownership') {
                $dec = json_decode((string)$addon['data_value'], true);
                if (is_array($dec)) $storedShares = $dec;
            } elseif ($addon['name'] === 'web_financial_profile') {
                $dec = json_decode((string)$addon['data_value'], true);
                if (is_array($dec)) $profile = $dec;
            }
        }

        $cleanSiren = Global_StringInteract::onlyDigits($siren);
        $key = $entity_type === 'personne morale'
            ? ('pm_' . ($cleanSiren !== '' ? $cleanSiren : mb_strtolower(trim($label))))
            : ('pp_' . mb_strtolower(trim($label)));

        $partsName = preg_split('/\s+/', trim($label), 2);
        $storedShares[$key] = [
            'type'         => $entity_type,
            'siren'        => $cleanSiren,
            'firstname'    => $entity_type === 'personne physique' ? ($partsName[0] ?? '') : '',
            'lastname'     => $entity_type === 'personne physique' ? ($partsName[1] ?? '') : '',
            'denomination' => $entity_type === 'personne morale' ? trim($label) : '',
            'parts'        => $pct,
        ];

        Business_Request::upsertCustomerProDataAddon(
            $id_customer_pro,
            'shareholders_ownership',
            json_encode($storedShares, JSON_UNESCAPED_UNICODE)
        );

        if (is_array($profile)) {
            $dummyCompany = [];
            self::applyStoredSharesToProfile($id_customer_pro, $dummyCompany, $profile);
            Business_Request::upsertCustomerProDataAddon(
                $id_customer_pro,
                'web_financial_profile',
                json_encode($profile, JSON_UNESCAPED_UNICODE)
            );
        }

        return ['success' => true, 'percent' => $pct];
    }

    /**
     * Retourne la liste des propriétaires / dirigeants personnes morales + parts pour l'onglet Membre.
     */
    public static function getStakeholdersSummary(int $id_customer, int $id_customer_pro): array
    {
        $addons = $id_customer_pro > 0 ? Business_Request::getCustomerProDataAddons($id_customer_pro) : [];
        $profile = null;
        $storedShares = [];
        foreach ($addons as $addon) {
            if ($addon['name'] === 'web_financial_profile') {
                $profile = json_decode((string)$addon['data_value'], true);
            } elseif ($addon['name'] === 'shareholders_ownership') {
                $storedShares = json_decode((string)$addon['data_value'], true) ?: [];
            }
        }

        $moralEntities = [];
        $seenPm = [];

        $candidates = array_merge(
            is_array($profile['dirigeants'] ?? null) ? $profile['dirigeants'] : [],
            is_array($profile['actionnaires'] ?? null) ? $profile['actionnaires'] : []
        );

        foreach ($candidates as $c) {
            if (($c['type'] ?? '') !== 'personne morale') {
                continue;
            }
            $siren = Global_StringInteract::onlyDigits((string)($c['siren'] ?? ''));
            $name  = trim((string)($c['denomination'] ?? $c['nom'] ?? ''));
            $key   = $siren !== '' ? $siren : mb_strtolower($name);
            if ($key === '' || isset($seenPm[$key])) {
                continue;
            }
            $seenPm[$key] = true;

            $local = $siren !== '' ? Business_Request::findCustomerProBySiren($siren) : null;
            $shareKey = 'pm_' . ($siren !== '' ? $siren : mb_strtolower($name));
            $pct = $storedShares[$shareKey]['parts'] ?? ($c['pourcentage_parts'] ?? null);

            $moralEntities[] = [
                'denomination'    => $name ?: $siren,
                'siren'           => $siren,
                'qualite'         => (string)($c['qualite'] ?? 'Propriétaire / Dirigeant'),
                'percent_action'  => $pct !== null ? (float)$pct : null,
                'in_erp'          => !empty($local),
                'id_customer'     => (int)($local['Id_Business__customers'] ?? 0),
                'id_customer_pro' => (int)($local['Id_Business__customers_pro'] ?? 0),
            ];
        }

        return [
            'success'        => true,
            'moral_entities' => $moralEntities,
            'stored_shares'  => $storedShares,
        ];
    }

}
