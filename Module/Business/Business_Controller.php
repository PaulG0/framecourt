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
        Business_Request::CustomerSavePro($jsondata['name'], $jsondata['vat_number'], $jsondata['siret'], $jsondata['siren'], $jsondata['Id_Business__customers_pro_type'], ConfigUser::getUserCompagnyChoice());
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
        Business_Request::CustomerEditPro($jsondata['id_customer'], $jsondata['name'], $jsondata['vat_number'], $jsondata['siret'], $jsondata['siren'], $jsondata['Id_Business__customers_pro_type']);
      } else {
        // Appeler une méthode pour enregistrer un client particulier (non encore définie)
        Business_Request::CustomerEditPrivate($jsondata['id_customer'], $jsondata['firstname'], $jsondata['lastname'], $jsondata['birthday'], $jsondata['mail'], $jsondata['phone']);
      }
    } else {
      throw new \InvalidArgumentException("'typeCustomer' key is missing in the data.");
    }
  }






  private static function syncSiegeAddress(int $id_customer, array $siege): ?array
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
      Business_Request::linkAddressToCustomer($newAddrId, $id_customer, true);
    } elseif ($existing == 1) {
      $addrId = Business_Request::getAddressId($country, $city, $cp, $street, $additional);
      Business_Request::linkAddressToCustomer($addrId, $id_customer, true);
    } elseif ($existing == 2) {
      $addrId = Business_Request::getAddressId($country, $city, $cp, $street, $additional);
      Business_Request::linkAddressToCustomer($addrId, $id_customer, true);
    }

    return [
      'country' => $country,
      'city' => $city,
      'cp' => $cp,
      'address' => $street,
      'additional_address' => $additional,
    ];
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
        self::syncSiegeAddress($custId, $siege);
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


  public static function removeProjectSend(int $idProject)
  {
    $deleteOffers = Business_Request::deleteOffersByProject($idProject);

    // 2. Récupérer les product_tier liés au projet
    $productTiers = Business_Request::getProductTiersByProject($idProject);

    // 3. Supprimer les liaisons project ↔ produits
    $deleteProjectProducts = Business_Request::deleteProjectProducts($idProject);

    // 4. Pour chaque product_tier, vérifier s’il est encore utilisé ailleurs et le supprimer s’il est orphelin
    $deletedTiers = true;
    foreach ($productTiers as $tier) {
      $tierId = $tier['Id_Business__product_tier'];
      $stillUsed = Business_Request::isProductTierStillUsed($tierId);
      if (!$stillUsed) {
        $deletedTiers = $deletedTiers && Business_Request::deleteProductTier($tierId);
      }
    }

    // 5. Supprimer enfin le projet
    $deleteProject = Business_Request::deleteProject($idProject);

    return $deleteOffers && $deleteProjectProducts && $deletedTiers && $deleteProject;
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

    $uploadDir = BASE_DIR . 'Data/Business/Files/';
    $path = $uploadDir . $file['private_name'];

    if (file_exists($path)) {
      unlink($path);
    }

    Business_Request::deleteProjectFile($idFile);
    return ['status' => 'success', 'message' => 'Fichier supprimé'];
  }



  public static function deleteProjectFolderRecursive(int $folderId): bool
  {
    // 1️⃣ Supprimer tous les fichiers du dossier
    $files = Business_Request::getProjectFilesByFolder(0, $folderId); // le 0 si id_project n'est pas nécessaire ici
    foreach ($files as $file) {
      $uploadDir = BASE_DIR . 'Data/Business/Files/';
      $filePath = $uploadDir . $file['private_name'];
      if (file_exists($filePath)) unlink($filePath); // supprime le fichier physique
      Business_Request::deleteProjectFile($file['Id_Business__project_file']);
    }

    // 2️⃣ Supprimer tous les sous-dossiers récursivement
    $subfolders = Business_Request::getSubFolders($folderId);
    foreach ($subfolders as $sub) {
      self::deleteProjectFolderRecursive($sub['Id_Business__project_folder']);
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

        $syncedAddress = self::syncSiegeAddress($id_customer, $siege);
        [$dirigeants, $relatedCompanies] = self::syncDirigeantsAndRelatedCompanies($company, $siren, $targetProId);

        $financialProfile = Global_EntrepriseApi::buildFinancialProfile($siren, $company, $dirigeants);

        if ($targetProId > 0) {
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

                $dirigeants[] = [
                    'type'         => 'personne morale',
                    'denomination' => $pmName,
                    'siren'        => $pmSiren,
                    'qualite'      => (string)($dirigeant['qualite'] ?? ''),
                ];

                if ($pmSiren !== '' && !isset($seenSirens[$pmSiren])) {
                    $pmCompany = Global_EntrepriseApi::findByCode($pmSiren);
                    if ($pmCompany && ($pmCompany['siren'] ?? '') === $pmSiren) {
                        $seenSirens[$pmSiren] = true;
                        $relatedCompanies[] = self::ensureRelatedProCompany($pmCompany, $compagnyChoice);
                    }
                }
            }
        }

        return [$dirigeants, $relatedCompanies];
    }
}
