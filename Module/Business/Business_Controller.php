<?php

namespace Module_Business;

use Core\ConfigUser;
use Global\Global_EntrepriseApi;
use Global\Global_StringInteract;

class Business_Controller
{
    public static function CustomerList(): array
    {
        return Business_Request::CustomerList(ConfigUser::getUserId(), ConfigUser::getUserCompagnyChoice());
    }

    public static function CustomerProTypeList(): array
    {
        return Business_Request::CustomerProTypeList();
    }

    public static function CustomerSaveForm($dataToSave): array
    {
        $jsondata = json_decode($dataToSave, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \InvalidArgumentException("Invalid JSON data: " . json_last_error_msg());
        }

        if (!isset($jsondata['client_type_form'])) {
            throw new \InvalidArgumentException("'client_type_form' key is missing in the data.");
        }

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
        }

        $createdId = Business_Request::CustomerSavePrivate(
            trim((string)($jsondata['firstname'] ?? '')),
            trim((string)($jsondata['lastname'] ?? '')),
            trim((string)($jsondata['birthday'] ?? '')),
            trim((string)($jsondata['mail'] ?? '')),
            trim((string)($jsondata['phone'] ?? '')),
            ConfigUser::getUserCompagnyChoice()
        );

        return [
            'success'     => $createdId > 0,
            'id_customer' => $createdId,
        ];
    }

    public static function CustomerEditForm($dataToSave): array
    {
        $jsondata = json_decode($dataToSave, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \InvalidArgumentException("Invalid JSON data: " . json_last_error_msg());
        }

        if (!isset($jsondata['client_type_form'])) {
            throw new \InvalidArgumentException("'client_type_form' key is missing in the data.");
        }

        if ($jsondata['client_type_form'] === 'pro') {
            Business_Request::CustomerEditPro(
                (int)($jsondata['id_customer'] ?? 0),
                (string)($jsondata['name'] ?? ''),
                (string)($jsondata['vat_number'] ?? ''),
                (string)($jsondata['siret'] ?? ''),
                (string)($jsondata['siren'] ?? ''),
                (int)($jsondata['Id_Business__customers_pro_type'] ?? 5)
            );
        } else {
            Business_Request::CustomerEditPrivate(
                (int)($jsondata['id_customer'] ?? 0),
                trim((string)($jsondata['firstname'] ?? '')),
                trim((string)($jsondata['lastname'] ?? '')),
                trim((string)($jsondata['birthday'] ?? '')),
                trim((string)($jsondata['mail'] ?? '')),
                trim((string)($jsondata['phone'] ?? ''))
            );
        }

        return ['success' => true];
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
            if ($addrId !== null && ($isDefault || $existing == 1)) {
                Business_Request::linkAddressToCustomer($addrId, $id_customer, $isDefault);
            }
        }

        return [
            'country'            => $country,
            'city'               => $city,
            'cp'                 => $cp,
            'address'            => $street,
            'additional_address' => $additional,
            'is_siege'           => $isDefault,
        ];
    }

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
        $cleanLast = trim(preg_replace('/\s*\(.*?\)\s*/', ' ', $lastName));
        $targetLast = mb_strtolower(trim(explode(' ', $cleanLast)[0]));
        $targetFirst = mb_strtolower(trim(explode(' ', $firstName)[0]));

        foreach ($dirigeants as $d) {
            if (($d['type_dirigeant'] ?? '') !== 'personne physique') {
                continue;
            }
            $dLast = mb_strtolower(trim((string)($d['nom'] ?? '')));
            $dFirst = mb_strtolower(trim((string)($d['prenoms'] ?? '')));
            $dYear = (string)($d['annee_de_naissance'] ?? '');

            if ($targetLast !== '' && str_contains($dLast, $targetLast) && $targetFirst !== '' && str_contains($dFirst, $targetFirst)) {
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
        $siren  = (string)($company['siren'] ?? '');
        $siege  = $company['siege'] ?? [];
        $siret  = (string)($siege['siret'] ?? ($siren . '00000'));
        $name   = (string)($company['nom_complet'] ?? $company['nom_raison_sociale'] ?? $siren);
        $vat    = !empty($company['tva'][0]) ? (string)$company['tva'][0] : Global_EntrepriseApi::computeFrenchVat($siren);
        $typeId = Global_EntrepriseApi::mapNatureJuridiqueToTypeId((string)($company['nature_juridique'] ?? ''), 5);

        $existing = Business_Request::findCustomerProBySiren($siren);
        if ($existing) {
            $proId  = (int)$existing['Id_Business__customers_pro'];
            $custId = (int)$existing['Id_Business__customers'];
            $status = 'existing';
        } else {
            $created = Business_Request::CustomerSavePro($name, $vat, $siret, $siren, $typeId, $compagnyChoice);
            $proId   = (int)($created['id_customer_pro'] ?? 0);
            $custId  = (int)($created['id_customer'] ?? 0);
            if ($custId > 0) {
                self::syncAllCompanyAddresses($custId, $company);
            }
            $status = 'created';
        }

        if ($proId > 0) {
            if ($firstName !== '' || $lastName !== '') {
                Business_Request::ensureProContactLinked($proId, $firstName, $lastName, $compagnyChoice);
            }
            foreach (($company['dirigeants'] ?? []) as $d) {
                if (($d['type_dirigeant'] ?? '') === 'personne physique') {
                    $dFirst = trim((string)($d['prenoms'] ?? ''));
                    $dLast  = trim((string)($d['nom'] ?? ''));
                    if ($dFirst !== '' || $dLast !== '') {
                        Business_Request::ensureProContactLinked($proId, $dFirst, $dLast, $compagnyChoice);
                    }
                }
            }
        }

        return [
            'id_customer'     => $custId,
            'id_customer_pro' => $proId,
            'name'            => $name,
            'siren'           => $siren,
            'siret'           => $siret,
            'city'            => (string)($siege['libelle_commune'] ?? ''),
            'status'          => $status,
        ];
    }

    public static function getAdresseListCustomerDetail_pro(int $id_customers): array
    {
        $id_user = ConfigUser::getUserId();
        return Business_Request::getAdresseListCustomerDetail_pro($id_customers, $id_user);
    }

    public static function AddAddressCustomerDetail_pro($dataJson)
    {
        $jsondata = json_decode($dataJson, true);
        if (!isset($jsondata['is_default'])) {
            $jsondata['is_default'] = false;
        }

        $additional = (string)($jsondata['additional_address'] ?? '');
        $cp         = (int)($jsondata['cp'] ?? 0);
        $customerId = (int)($jsondata['id_customer'] ?? 0);

        $existingAddress = Business_Request::checkExistingCustomerAddress(
            (string)$jsondata["country"],
            (string)$jsondata['city'],
            $cp,
            (string)$jsondata['address'],
            $additional,
            $customerId
        );

        $result = false;
        if ($existingAddress == 0) {
            $id_newAddress = Business_Request::createAddress(
                (string)$jsondata["country"],
                (string)$jsondata['city'],
                $cp,
                (string)$jsondata['address'],
                $additional
            );
            if ($id_newAddress) {
                $result = Business_Request::linkAddressToCustomer((int)$id_newAddress, $customerId, (bool)$jsondata['is_default']);
            }
        } elseif ($existingAddress == 1) {
            $id_Address = Business_Request::getAddressId(
                (string)$jsondata["country"],
                (string)$jsondata['city'],
                $cp,
                (string)$jsondata['address'],
                $additional
            );
            if ($id_Address !== null) {
                $result = Business_Request::linkAddressToCustomer($id_Address, $customerId, (bool)$jsondata['is_default']);
            }
        } elseif ($existingAddress == 2 && !empty($jsondata['is_default'])) {
            $id_Address = Business_Request::getAddressId(
                (string)$jsondata["country"],
                (string)$jsondata['city'],
                $cp,
                (string)$jsondata['address'],
                $additional
            );
            if ($id_Address !== null) {
                $result = Business_Request::linkAddressToCustomer($id_Address, $customerId, true);
            }
        }
        return $result;
    }

    public static function getMemberListCustomerDetail_pro(int $id_customer): array
    {
        return Business_Request::getMemberListCustomerDetail_pro($id_customer);
    }

    public static function AddMemberCustomerDetail_pro($dataJson): array
    {
        $decoded = json_decode($dataJson, true);
        $ok = is_array($decoded) ? Business_Request::AddMemberCustomerDetail_pro($decoded) : false;
        return ['success' => $ok];
    }

    public static function searchMemberCustomer(string $dataSearch, int $id_customer): array
    {
        return Business_Request::searchMemberCustomer($dataSearch, $id_customer) ?: [];
    }

    public static function getProjectListCustomerDetail_pro(int $id_customer): array
    {
        return Business_Request::getProjectListCustomerDetail_pro($id_customer);
    }

    public static function getListServiceProCustomers_pro(int $id_customer): array
    {
        return Business_Request::getListServiceProCustomers_pro($id_customer) ?: [];
    }

    public static function removeMemberSend(int $id_customer, int $id_member)
    {
        $deleteLinkResult = Business_Request::unlinkCustomerProContact($id_customer, $id_member);

        $linkCountResult = Business_Request::countLinksForContact($id_member);
        if ($linkCountResult && ($linkCountResult[0]['link_count'] ?? 0) == 0) {
            $deleteContactResult = Business_Request::deleteCustomerProContact($id_member);
            return $deleteLinkResult && $deleteContactResult;
        }

        return $deleteLinkResult;
    }

    public static function removeAddressSend(int $id_customer, int $id_address)
    {
        $deleteLinkResult = Business_Request::unlinkCustomerProAddress($id_customer, $id_address);

        $linkCountResult = Business_Request::countLinksForAddress($id_address);
        if ($linkCountResult && ($linkCountResult['link_count'] ?? 0) == 0) {
            $deleteAddressResult = Business_Request::deleteCustomerProAddress($id_address);
            return $deleteLinkResult && $deleteAddressResult;
        }

        return $deleteLinkResult;
    }

    private static function deletePhysicalFiles(array $privateNames): void
    {
        $uploadDir = rtrim(BASE_DIR, '/\\') . '/Data/Business/Files/';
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

    public static function updateProject(int $idProject, ?string $name, ?string $status): array
    {
        if ($name === null && $status === null) {
            return ['success' => false, 'message' => 'Aucune donnée à mettre à jour.'];
        }

        if ($status !== null) {
            $allowed = ['NEW', 'WIP', 'WAI', 'REV', 'END', 'CAN'];
            if (!in_array(strtoupper($status), $allowed, true)) {
                return ['success' => false, 'message' => 'Statut invalide.'];
            }
            $status = strtoupper($status);
        }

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

        $existingProjectId = Business_Request::checkExistingCustomerProject(
            $jsondata['id_customer'],
            $jsondata['date_creation_project'],
            $jsondata['Name_project']
        );

        if ($existingProjectId) {
            return ['success' => true, 'project_id' => $existingProjectId, 'message' => 'Projet déjà existant.'];
        }

        $projectId = Business_Request::createProject(
            $jsondata['id_customer'],
            $jsondata['date_creation_project'],
            $jsondata['Name_project']
        );

        return [
            'success'    => (bool)$projectId,
            'project_id' => $projectId,
            'message'    => $projectId ? 'Projet créé.' : 'Erreur lors de la création.'
        ];
    }

    public static function getProjectDetailById(int $id_project): array
    {
        return Business_Request::getProjectDetailById($id_project);
    }

    public static function createProductAndLinkToProject(string $productData): array
    {
        $productData = json_decode($productData, true);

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

        $tierId = Business_Request::createProductTier(
            $productId,
            floatval($productData['price_ht']),
            $productData['product_date_construction'] ?? date('Y-m-d'),
            intval($productData['Id_Business__vat']),
            intval($productData['Id_Business__constructor'] ?? 1),
            intval($productData['Id_Business__type_property'] ?? 1),
            intval($productData['Id_Business__type'] ?? 1)
        );

        if (!$tierId) {
            return ['success' => false, 'message' => 'Erreur lors de la création du niveau de produit.'];
        }

        $linked = Business_Request::linkProductTierToProject(
            intval($productData['Id_Business__project']),
            $tierId,
            intval($productData['quantity'])
        );

        return [
            'success'         => (bool)$linked,
            'product_id'      => $productId,
            'product_tier_id' => $tierId,
            'message'         => $linked ? 'Produit lié avec succès.' : 'Erreur lors du lien projet/produit.'
        ];
    }

    public static function createProductTierOnlyAndLinkToProject(string $productData): array
    {
        $productData = json_decode($productData, true);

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

        $productId = Business_Request::createProduct(
            $productData['name'],
            $productData['reference'] ?? '',
            0,
            $productData['description'] ?? '',
            intval($productData['Id_Business__vat']),
            1
        );

        if (!$productId) {
            return ['success' => false, 'message' => 'Erreur lors de la création du produit.'];
        }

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

        $linked = Business_Request::linkProductTierToProject(
            intval($productData['Id_Business__project']),
            $tierId,
            intval($productData['quantity'])
        );

        return [
            'success'         => (bool)$linked,
            'product_id'      => $productId,
            'product_tier_id' => $tierId,
            'message'         => $linked ? 'Produit tier lié avec succès.' : 'Erreur lors du lien projet/produit tier.'
        ];
    }

    public static function getProductListByProject(int $id_project): array
    {
        return Business_Request::getProductListByProject($id_project);
    }

    public static function removeProductProjectSend(int $idProject, int $id_produit): array
    {
        Business_Request::RemoveLinkPoductTierProject($idProject, $id_produit);
        Business_Request::RemoveProductTier($id_produit);

        return ['success' => true];
    }

    public static function getDataAddProductProject(): array
    {
        return [
            'VAT'         => Business_Request::GetVATFullListForm(),
            'constructor' => Business_Request::GetConstrutorList(),
            'type'        => Business_Request::GetTypeList(),
            'property'    => Business_Request::GetTypePropertyList(),
        ];
    }

    public static function getDataInfoProjectDetail(int $idProject): array
    {
        return Business_Request::getDataInfoProjectDetail($idProject);
    }

    public static function getProjectFolderList(int $id_project, int $id_parent_folder): array
    {
        return Business_Request::getProjectFolderList($id_project, $id_parent_folder);
    }

    public static function createProjectFolder(string $dataJson): array
    {
        $data = json_decode($dataJson, true);

        $name        = (string)($data['name'] ?? '');
        $description = (string)($data['description'] ?? '');
        $idProject   = isset($data['Id_Business__project']) ? (int)$data['Id_Business__project'] : 0;
        $idParent    = isset($data['Id_Business__project_folder_parent']) ? (int)$data['Id_Business__project_folder_parent'] : 0;

        if ($idProject <= 0) {
            return ['status' => 'error', 'message' => 'ID du projet manquant'];
        }

        return Business_Request::createProjectFolder($name, $description, $idProject, $idParent > 0 ? $idParent : null);
    }

    public static function getProjectFilesByFolder(int $idProject, int $idFolder): array
    {
        if ($idFolder < 0) {
            $idFolder = 0;
        }
        return Business_Request::getProjectFilesByFolder($idProject, $idFolder);
    }

    public static function uploadProjectFiles(int $idProject, int $idFolder, array $files): array
    {
        if (empty($files) || empty($files['name'])) {
            return ['success' => false, 'message' => 'Aucun fichier reçu.'];
        }

        $uploadDir = rtrim(BASE_DIR, '/\\') . '/Data/Business/Files/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0750, true);
        }

        $allowedExtensions   = ['pdf', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt', 'zip'];
        $forbiddenExtensions = ['php', 'phtml', 'php3', 'php4', 'php5', 'php7', 'phar', 'inc', 'html', 'htm', 'js', 'svg', 'sh', 'exe', 'bat', 'cmd', 'cgi', 'pl', 'htaccess'];
        $maxFileSize         = 25 * 1024 * 1024;

        $savedFiles = [];
        $errors     = [];

        for ($i = 0; $i < count($files['name']); $i++) {
            $rawName   = $files['name'][$i];
            $tmpPath   = $files['tmp_name'][$i];
            $fileSize  = $files['size'][$i] ?? 0;
            $fileError = $files['error'][$i] ?? UPLOAD_ERR_OK;

            if ($fileError !== UPLOAD_ERR_OK || !is_uploaded_file($tmpPath)) {
                $errors[] = "Erreur lors du téléversement du fichier : " . htmlspecialchars($rawName);
                continue;
            }

            if ($fileSize > $maxFileSize) {
                $errors[] = "Fichier trop volumineux (max 25 Mo) : " . htmlspecialchars($rawName);
                continue;
            }

            $originalName = preg_replace('/[^\w\.\-\s]/u', '_', basename($rawName));
            $extension    = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

            if (!in_array($extension, $allowedExtensions, true) || in_array($extension, $forbiddenExtensions, true)) {
                $errors[] = "Type de fichier non autorisé : " . htmlspecialchars($originalName);
                continue;
            }

            $finfo    = new \finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->file($tmpPath);
            if (strpos($mimeType, 'php') !== false || strpos($mimeType, 'text/html') !== false || strpos($mimeType, 'application/x-httpd-php') !== false) {
                $errors[] = "Type MIME dangereux détecté : " . htmlspecialchars($originalName);
                continue;
            }

            $privateName = 'file_' . bin2hex(random_bytes(16)) . '.' . $extension;
            $destination = $uploadDir . $privateName;

            if (move_uploaded_file($tmpPath, $destination)) {
                @chmod($destination, 0640);
                $fileKey = sha1($privateName . microtime(true) . bin2hex(random_bytes(8)));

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
            'files'   => $savedFiles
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
        $files = Business_Request::getFilesDirectInFolder($folderId);
        foreach ($files as $file) {
            self::deletePhysicalFiles([$file['private_name'] ?? '']);
            Business_Request::deleteProjectFile((int)$file['Id_Business__project_file']);
        }

        $subfolders = Business_Request::getSubFolders($folderId);
        foreach ($subfolders as $sub) {
            self::deleteProjectFolderRecursive((int)$sub['Id_Business__project_folder']);
        }

        Business_Request::deleteProjectFolder($folderId);
        return true;
    }

    public static function getDataCustomers_pro(int $id_customers): array
    {
        $id_user = ConfigUser::getUserId();
        $result  = Business_Request::getInfoCustomerDetail_pro($id_customers, $id_user);

        if (!empty($result['Id_Business__customers_pro'])) {
            $addons = Business_Request::getCustomerProDataAddons((int)$result['Id_Business__customers_pro']);
            foreach ($addons as $addon) {
                if ($addon['name'] === 'web_financial_profile') {
                    $decoded = json_decode((string)$addon['data_value'], true);
                    if (is_array($decoded)) {
                        $result['financial_profile']   = $decoded;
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
                    Business_Request::ensureProContactLinked($targetProId, $firstName, $lastName, $compagnyChoice);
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
                        $ensured              = self::ensureRelatedProCompany($pmCompany, $compagnyChoice);
                        $pmCustId             = (int)($ensured['id_customer'] ?? 0);
                        $pmProId              = (int)($ensured['id_customer_pro'] ?? 0);
                        $relatedCompanies[]   = $ensured;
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

            $realCustomerId        = (int)($customer['Id_Business__customers'] ?? $id_customer);
            $isPro                 = !empty($customer['Id_Business__customers_pro']);
            $companiesBySiren      = [];
            $companiesWithoutSiren = [];
            $mainSiren             = $isPro ? Global_StringInteract::onlyDigits((string)($customer['siren'] ?? '')) : '';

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

                foreach (Business_Request::getSubsidiaryCompaniesBySiren($cleanTargetSiren) as $sub) {
                    $subSiren = Global_StringInteract::onlyDigits((string)($sub['siren'] ?? ''));
                    if ($subSiren !== '' && $subSiren !== $mainSiren && !isset($companiesBySiren[$subSiren])) {
                        $companiesBySiren[$subSiren] = [
                            'name'            => (string)$sub['name'],
                            'siren'           => $subSiren,
                            'siret'           => (string)($sub['siret'] ?? ''),
                            'role'            => (string)$sub['role'],
                            'city'            => '',
                            'in_erp'          => true,
                            'id_customer'     => (int)$sub['Id_Business__customers'],
                            'id_customer_pro' => (int)$sub['Id_Business__customers_pro'],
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

                    $apiLast  = trim(preg_replace('/\s*\(.*?\)\s*/', ' ', $cleanLast));
                    $apiFirst = trim(explode(' ', $cleanFirst)[0]);

                    $apiRes = Global_EntrepriseApi::searchEntreprise([
                        'nom_personne'       => $apiLast,
                        'prenoms_personne'   => $apiFirst,
                        'etat_administratif' => 'A',
                        'per_page'           => 15,
                    ]);
                    foreach (($apiRes['results'] ?? []) as $other) {
                        $s = Global_StringInteract::onlyDigits((string)($other['siren'] ?? ''));
                        if ($s === '' || isset($companiesBySiren[$s])) {
                            continue;
                        }
                        if (!self::matchesDirigeantPerson($other['dirigeants'] ?? [], $apiLast, $apiFirst, '')) {
                            continue;
                        }
                        $local = Business_Request::findCustomerProBySiren($s);
                        $siege = $other['siege'] ?? [];
                        $companiesBySiren[$s] = [
                            'name'            => (string)($other['nom_complet'] ?? $other['nom_raison_sociale'] ?? $s),
                            'siren'           => $s,
                            'siret'           => (string)($siege['siret'] ?? ''),
                            'role'            => "Dirigeant ({$cleanFirst} {$cleanLast})",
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

            if ($isPro) {
                $proId          = (int)$customer['Id_Business__customers_pro'];
                $addons         = Business_Request::getCustomerProDataAddons($proId);
                $peopleToSearch = [];

                if ($mainSiren !== '') {
                    foreach (Business_Request::getSubsidiaryCompaniesBySiren($mainSiren) as $sub) {
                        $subSiren = Global_StringInteract::onlyDigits((string)($sub['siren'] ?? ''));
                        if ($subSiren !== '' && $subSiren !== $mainSiren) {
                            $companiesBySiren[$subSiren] = [
                                'name'            => (string)$sub['name'],
                                'siren'           => $subSiren,
                                'siret'           => (string)($sub['siret'] ?? ''),
                                'role'            => (string)$sub['role'],
                                'city'            => '',
                                'in_erp'          => true,
                                'id_customer'     => (int)$sub['Id_Business__customers'],
                                'id_customer_pro' => (int)$sub['Id_Business__customers_pro'],
                            ];
                        }
                    }
                }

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
                            } elseif (($dir['type'] ?? '') === 'personne physique') {
                                $f = trim((string)($dir['firstname'] ?? $dir['prenoms'] ?? ''));
                                $l = trim((string)($dir['lastname'] ?? $dir['nom'] ?? ''));
                                if ($f !== '' && $l !== '') {
                                    $peopleToSearch[mb_strtolower("$f|$l")] = ['firstname' => $f, 'lastname' => $l];
                                }
                            }
                        }

                        foreach (($profile['actionnaires'] ?? []) as $act) {
                            if (($act['type'] ?? '') === 'personne morale' && !empty($act['siren'])) {
                                $s = Global_StringInteract::onlyDigits((string)$act['siren']);
                                if ($s !== '' && $s !== $mainSiren && !isset($companiesBySiren[$s])) {
                                    $local = Business_Request::findCustomerProBySiren($s);
                                    $companiesBySiren[$s] = [
                                        'name'            => (string)($act['denomination'] ?? ($local['name'] ?? $s)),
                                        'siren'           => $s,
                                        'siret'           => (string)($local['siret'] ?? ''),
                                        'role'            => 'Actionnaire (Personne morale)',
                                        'city'            => '',
                                        'in_erp'          => !empty($local),
                                        'id_customer'     => (int)($local['Id_Business__customers'] ?? 0),
                                        'id_customer_pro' => (int)($local['Id_Business__customers_pro'] ?? 0),
                                    ];
                                }
                            } else {
                                $f = trim((string)($act['firstname'] ?? $act['prenom'] ?? ''));
                                $l = trim((string)($act['lastname'] ?? $act['nom'] ?? ''));
                                if ($f !== '' && $l !== '') {
                                    $peopleToSearch[mb_strtolower("$f|$l")] = ['firstname' => $f, 'lastname' => $l];
                                }
                            }
                        }
                    }
                }

                $members = Business_Request::getMemberListCustomerDetail_pro($realCustomerId);
                foreach ($members as $member) {
                    $f = trim((string)($member['prenom'] ?? ''));
                    $l = trim((string)($member['nom'] ?? ''));
                    if ($f !== '' && $l !== '') {
                        $peopleToSearch[mb_strtolower("$f|$l")] = ['firstname' => $f, 'lastname' => $l];
                    }
                }

                foreach ($peopleToSearch as $person) {
                    $fName = $person['firstname'];
                    $lName = $person['lastname'];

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
                            if (!isset($companiesBySiren[$s])) {
                                $companiesBySiren[$s] = $entry;
                            }
                        } else {
                            $companiesWithoutSiren[] = $entry;
                        }
                    }

                    $apiLast  = trim(preg_replace('/\s*\(.*?\)\s*/', ' ', $lName));
                    $apiFirst = trim(explode(' ', $fName)[0]);

                    $apiRes = Global_EntrepriseApi::searchEntreprise([
                        'nom_personne'       => $apiLast,
                        'prenoms_personne'   => $apiFirst,
                        'etat_administratif' => 'A',
                        'per_page'           => 10,
                    ]);
                    foreach (($apiRes['results'] ?? []) as $other) {
                        $s = Global_StringInteract::onlyDigits((string)($other['siren'] ?? ''));
                        if ($s === '' || $s === $mainSiren || isset($companiesBySiren[$s])) {
                            continue;
                        }
                        if (!self::matchesDirigeantPerson($other['dirigeants'] ?? [], $apiLast, $apiFirst, '')) {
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

                    $apiLast  = trim(preg_replace('/\s*\(.*?\)\s*/', ' ', $lName));
                    $apiFirst = trim(explode(' ', $fName)[0]);

                    $apiRes = Global_EntrepriseApi::searchEntreprise([
                        'nom_personne'       => $apiLast,
                        'prenoms_personne'   => $apiFirst,
                        'etat_administratif' => 'A',
                        'per_page'           => 15,
                    ]);
                    foreach (($apiRes['results'] ?? []) as $other) {
                        $s = Global_StringInteract::onlyDigits((string)($other['siren'] ?? ''));
                        if ($s === '' || isset($companiesBySiren[$s])) {
                            continue;
                        }
                        if (!self::matchesDirigeantPerson($other['dirigeants'] ?? [], $apiLast, $apiFirst, '')) {
                            continue;
                        }
                        $local = Business_Request::findCustomerProBySiren($s);
                        $siege = $other['siege'] ?? [];
                        $companiesBySiren[$s] = [
                            'name'            => (string)($other['nom_complet'] ?? $other['nom_raison_sociale'] ?? $s),
                            'siren'           => $s,
                            'siret'           => (string)($siege['siret'] ?? ''),
                            'role'            => 'Dirigeant',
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
                'message'   => 'Erreur lors de la recherche des entreprises liées : ' . $e->getMessage(),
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

        $id_user  = ConfigUser::getUserId();
        $identity = Business_Request::getCustomerIdentityForRelatedSearch($id_customer);
        if (empty($identity) || !Business_Request::canUserAccessCustomer($id_customer, $id_user)) {
            return ['success' => false, 'message' => 'Client introuvable ou accès non autorisé.'];
        }

        $res = Business_Request::deleteCustomerCascade($id_customer);
        self::deletePhysicalFiles($res['physical_files'] ?? []);

        return [
            'success' => $res['success'],
            'message' => $res['success'] ? 'Client et toutes ses données associées supprimés.' : 'Erreur lors de la suppression du client.'
        ];
    }

    private static function applyStoredSharesToProfile(int $id_customer_pro, array $company, array &$financialProfile): void
    {
        $nature           = (string)($company['nature_juridique'] ?? '');
        $isUnipersonnelle = in_array($nature, ['5498', '5720'], true);

        $addons       = Business_Request::getCustomerProDataAddons($id_customer_pro);
        $storedShares = [];
        foreach ($addons as $addon) {
            if ($addon['name'] === 'shareholders_ownership') {
                $decoded = json_decode((string)$addon['data_value'], true);
                if (is_array($decoded)) {
                    $storedShares = $decoded;
                }
            }
        }

        $dirigeants = $financialProfile['dirigeants'] ?? [];
        if ($isUnipersonnelle && count($dirigeants) === 1 && empty($storedShares)) {
            $d        = $dirigeants[0];
            $isMorale = ($d['type'] ?? '') === 'personne morale';
            $key      = $isMorale
                ? ('pm_' . ($d['siren'] ?? mb_strtolower((string)($d['denomination'] ?? ''))))
                : ('pp_' . mb_strtolower(trim(($d['firstname'] ?? '') . ' ' . ($d['lastname'] ?? ''))));

            $storedShares[$key] = [
                'type'         => $d['type'] ?? 'personne physique',
                'siren'        => (string)($d['siren'] ?? ''),
                'firstname'    => (string)($d['firstname'] ?? ''),
                'lastname'     => (string)($d['lastname'] ?? ''),
                'denomination' => (string)($d['denomination'] ?? ''),
                'parts'        => 100.0,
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
                $existing  = $byKey[$k] ?? [];
                $byKey[$k] = array_merge($existing, [
                    'type'              => $s['type'] ?? ($existing['type'] ?? 'personne physique'),
                    'siren'             => $s['siren'] ?? ($existing['siren'] ?? ''),
                    'firstname'         => $s['firstname'] ?? ($existing['firstname'] ?? ''),
                    'lastname'          => $s['lastname'] ?? ($existing['lastname'] ?? ''),
                    'denomination'      => $s['denomination'] ?? ($existing['denomination'] ?? ''),
                    'pourcentage_parts' => (float)($s['parts'] ?? 0),
                ]);
            }
            $financialProfile['actionnaires'] = array_values($byKey);
        }
    }

    public static function searchCompanyWeb(string $query): array
    {
        $items = Global_EntrepriseApi::searchCompaniesSmart($query, 15);
        foreach ($items as &$item) {
            $local                   = Business_Request::findCustomerProBySiren((string)$item['siren']);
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
        $ensured        = self::ensureRelatedProCompany($company, $compagnyChoice);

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

        $addons       = Business_Request::getCustomerProDataAddons($id_customer_pro);
        $storedShares = [];
        $profile      = null;
        foreach ($addons as $addon) {
            if ($addon['name'] === 'shareholders_ownership') {
                $dec = json_decode((string)$addon['data_value'], true);
                if (is_array($dec)) {
                    $storedShares = $dec;
                }
            } elseif ($addon['name'] === 'web_financial_profile') {
                $dec = json_decode((string)$addon['data_value'], true);
                if (is_array($dec)) {
                    $profile = $dec;
                }
            }
        }

        $cleanSiren = Global_StringInteract::onlyDigits($siren);
        $key        = $entity_type === 'personne morale'
            ? ('pm_' . ($cleanSiren !== '' ? $cleanSiren : mb_strtolower(trim($label))))
            : ('pp_' . mb_strtolower(trim($label)));

        $partsName          = preg_split('/\s+/', trim($label), 2);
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

    public static function getStakeholdersSummary(int $id_customer, int $id_customer_pro): array
    {
        $addons       = $id_customer_pro > 0 ? Business_Request::getCustomerProDataAddons($id_customer_pro) : [];
        $profile      = null;
        $storedShares = [];
        foreach ($addons as $addon) {
            if ($addon['name'] === 'web_financial_profile') {
                $profile = json_decode((string)$addon['data_value'], true);
            } elseif ($addon['name'] === 'shareholders_ownership') {
                $storedShares = json_decode((string)$addon['data_value'], true) ?: [];
            }
        }

        $moralEntities = [];
        $seenPm        = [];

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

            $local    = $siren !== '' ? Business_Request::findCustomerProBySiren($siren) : null;
            $shareKey = 'pm_' . ($siren !== '' ? $siren : mb_strtolower($name));
            $pct      = $storedShares[$shareKey]['parts'] ?? ($c['pourcentage_parts'] ?? null);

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



    public static function getProjectSolutionList(int $id_project): array
    {
        if ($id_project <= 0) {
            return [];
        }
        return Business_Request::getProjectSolutionList($id_project);
    }

    public static function addProjectSolution(string $dataJson): array
    {
        $data = json_decode($dataJson, true);
        if (!is_array($data)) {
            return ['success' => false, 'message' => 'Données JSON invalides.'];
        }

        $idProject   = (int)($data['id_project'] ?? 0);
        $name        = trim((string)($data['name'] ?? ''));
        $status      = strtoupper(trim((string)($data['status'] ?? 'PRO')));
        $description = trim((string)($data['description'] ?? ''));
        $cost        = isset($data['cost']) && $data['cost'] !== '' && $data['cost'] !== null
            ? (float)$data['cost']
            : null;

        if ($idProject <= 0 || mb_strlen($name) < 2) {
            return ['success' => false, 'message' => 'Projet ou titre de solution invalide.'];
        }

        $allowedStatuses = ['PRO', 'VAL', 'WIP', 'REJ'];
        if (!in_array($status, $allowedStatuses, true)) {
            $status = 'PRO';
        }

        $solutionId = Business_Request::addProjectSolution($idProject, $name, $status, $cost, $description);

        return [
            'success'     => $solutionId > 0,
            'id_solution' => $solutionId,
        ];
    }

    public static function deleteProjectSolution(int $id_solution): array
    {
        if ($id_solution <= 0) {
            return ['success' => false, 'message' => 'Identifiant de solution invalide.'];
        }

        $deleted = Business_Request::deleteProjectSolution($id_solution);
        return ['success' => (bool)$deleted];
    }
}