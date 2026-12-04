<?php

namespace Module_Business;

use PDO;
use Core\ConfigUser;
use Core\DatabaseConnection;
use Global\Global_StringInteract;

class Business_Request
{
    public static function CustomerList(int $userId, int $idCompagny = 0): array
    {
        $sql = 'SELECT 
            bc.Id_Business__customers,
            bc.creation_date,
            bcp.firstname,
            bcp.lastname,
            bcp.mail,
            bcp.phone,
            bcp.birthday,
            bccp.name AS pro_name,
            bccp.Id_Business__customers_pro AS id_customer_pro,
            bccp.vat_number,
            bccp.siret,
            bccp.siren,
            bccp.Id_Business__customers_pro_type,
            COALESCE(bcp.Id_Business__customers_private, bccp.Id_Business__customers_pro) AS Id_Business__customers_type
        FROM Business__customers bc
        LEFT JOIN Business__customers_private bcp 
            ON bc.Id_Business__customers = bcp.Id_Business__customers
        LEFT JOIN Business__customers_pro bccp 
            ON bc.Id_Business__customers = bccp.Id_Business__customers
        INNER JOIN Business__cutomers_link_compagny clc 
            ON bc.Id_Business__customers = clc.Id_Business__customers
        WHERE clc.Id_compagny IN (
            SELECT DISTINCT Id_compagny
            FROM (
                SELECT DISTINCT c.Id_compagny
                FROM Users__compagny c
                INNER JOIN Users__work uw ON uw.Id_compagny = c.Id_compagny
                WHERE uw.Id_users = :userId1
                UNION
                SELECT DISTINCT c2.Id_compagny
                FROM Users__compagny c2
                INNER JOIN Users__compagnyUserGroup cug ON cug.Id_compagny = c2.Id_compagny
                INNER JOIN Users__userMember um ON um.Id_user_groupe = cug.Id_user_groupe
                WHERE um.Id_users = :userId2
            ) UserCompanies
            WHERE :id_compagny1 = 0 OR Id_compagny = :id_compagny2
        )';

        $params = [
            ':id_compagny1' => [$idCompagny, PDO::PARAM_INT],
            ':id_compagny2' => [$idCompagny, PDO::PARAM_INT],
            ':userId1'      => [$userId, PDO::PARAM_INT],
            ':userId2'      => [$userId, PDO::PARAM_INT]
        ];

        $result = DatabaseConnection::executeQuery($sql, $params, 'fetchAll');
        return is_array($result) ? $result : [];
    }

    public static function CustomerProTypeList(): array
    {
        $sql = 'SELECT Id_Business__customers_pro_type as id, name, fullname FROM Business__customers_legal_status';
        $result = DatabaseConnection::executeQuery($sql, [], 'fetchAll');
        return is_array($result) ? $result : [];
    }

    public static function CustomerSavePro(
        string $name,
        string $vat_number,
        string $siret,
        string $siren,
        int $Id_Business__customers_pro_type,
        int $compagnyChoice = 0
    ): array {
        $sql = "INSERT INTO `Business__customers` (`creation_date`) VALUES (NOW())";
        DatabaseConnection::executeQuery($sql);

        $id = (int)DatabaseConnection::getLastInsertId();
        $sql = "INSERT INTO `Business__customers_pro` (`name`, `vat_number`, `siret`, `siren`, `Id_Business__customers_pro_type`, `Id_Business__customers`) 
                VALUES (:name, :vat_number, :siret, :siren, :Id_Business__customers_pro_type, :Id_Business__customers)";
        $params = [
            ':name'                            => [$name, PDO::PARAM_STR],
            ':vat_number'                      => [$vat_number, PDO::PARAM_STR],
            ':siret'                           => [$siret, PDO::PARAM_STR],
            ':siren'                           => [$siren, PDO::PARAM_STR],
            ':Id_Business__customers_pro_type' => [$Id_Business__customers_pro_type, PDO::PARAM_INT],
            ':Id_Business__customers'          => [$id, PDO::PARAM_INT]
        ];

        DatabaseConnection::executeQuery($sql, $params);
        $idPro = (int)DatabaseConnection::getLastInsertId();

        if ($compagnyChoice != 0) {
            $sql = "INSERT INTO Business__cutomers_link_compagny (Id_Business__customers, Id_compagny) VALUES (:Id_Business__customers, :Id_compagny)";
            DatabaseConnection::executeQuery($sql, [
                ':Id_Business__customers' => [$id, PDO::PARAM_INT],
                ':Id_compagny'            => [$compagnyChoice, PDO::PARAM_INT]
            ]);
        } else {
            $compagnyList = ConfigUser::getUserCompanies();
            foreach (($compagnyList['list'] ?? []) as $compagny) {
                $sql = "INSERT INTO Business__cutomers_link_compagny (Id_Business__customers, Id_compagny) VALUES (:Id_Business__customers, :Id_compagny)";
                DatabaseConnection::executeQuery($sql, [
                    ':Id_Business__customers' => [$id, PDO::PARAM_INT],
                    ':Id_compagny'            => [(int)$compagny['Id_compagny'], PDO::PARAM_INT]
                ]);
            }
        }

        return [
            'id_customer'     => $id,
            'id_customer_pro' => $idPro,
        ];
    }

    public static function CustomerSavePrivate(
        string $firstname,
        string $lastname,
        string $birthday,
        string $mail,
        string $phone,
        int $compagnyChoice = 0
    ): int {
        $sql = "INSERT INTO `Business__customers` (`creation_date`) VALUES (NOW())";
        DatabaseConnection::executeQuery($sql);

        $id = (int)DatabaseConnection::getLastInsertId();
        $cleanBirthday = trim($birthday);
        $hasValidDate  = ($cleanBirthday !== '' && $cleanBirthday !== '0000-00-00');

        $sql = "INSERT INTO `Business__customers_private` 
                    (`firstname`, `lastname`, `birthday`, `mail`, `phone`, `Id_Business__customers`) 
                VALUES 
                    (:firstname, :lastname, :birthday, :mail, :phone, :Id_Business__customers)";

        $params = [
            ':firstname'               => [$firstname, PDO::PARAM_STR],
            ':lastname'                => [$lastname, PDO::PARAM_STR],
            ':birthday'                => [$hasValidDate ? $cleanBirthday : null, $hasValidDate ? PDO::PARAM_STR : PDO::PARAM_NULL],
            ':mail'                    => [$mail, PDO::PARAM_STR],
            ':phone'                   => [$phone, PDO::PARAM_STR],
            ':Id_Business__customers'  => [$id, PDO::PARAM_INT]
        ];

        DatabaseConnection::executeQuery($sql, $params);

        if ($compagnyChoice != 0) {
            $sql = "INSERT INTO Business__cutomers_link_compagny (Id_Business__customers, Id_compagny) 
                    VALUES (:Id_Business__customers, :Id_compagny)";
            DatabaseConnection::executeQuery($sql, [
                ':Id_Business__customers' => [$id, PDO::PARAM_INT],
                ':Id_compagny'            => [$compagnyChoice, PDO::PARAM_INT]
            ]);
        } else {
            $compagnyList = ConfigUser::getUserCompanies();
            foreach (($compagnyList['list'] ?? []) as $compagny) {
                $sql = "INSERT INTO Business__cutomers_link_compagny (Id_Business__customers, Id_compagny) 
                        VALUES (:Id_Business__customers, :Id_compagny)";
                DatabaseConnection::executeQuery($sql, [
                    ':Id_Business__customers' => [$id, PDO::PARAM_INT],
                    ':Id_compagny'            => [(int)$compagny['Id_compagny'], PDO::PARAM_INT]
                ]);
            }
        }

        return $id;
    }

    public static function CustomerEditPro(
        int $id,
        string $name,
        string $vat_number,
        string $siret,
        string $siren,
        int $Id_Business__customers_pro_type
    ): void {
        $sql = "UPDATE `Business__customers_pro`
                SET
                  name = :name,
                  vat_number = :vat_number,
                  siret = :siret,
                  siren = :siren,
                  Id_Business__customers_pro_type = :Id_Business__customers_pro_type  
                WHERE 
                  Id_Business__customers_pro = :Id_Business__customers_pro";
        $params = [
            ':name'                            => [$name, PDO::PARAM_STR],
            ':vat_number'                      => [$vat_number, PDO::PARAM_STR],
            ':siret'                           => [$siret, PDO::PARAM_STR],
            ':siren'                           => [$siren, PDO::PARAM_STR],
            ':Id_Business__customers_pro_type' => [$Id_Business__customers_pro_type, PDO::PARAM_INT],
            ':Id_Business__customers_pro'      => [$id, PDO::PARAM_INT]
        ];

        DatabaseConnection::executeQuery($sql, $params);
    }

    public static function CustomerEditPrivate(
        int $id,
        string $firstname,
        string $lastname,
        string $birthday,
        string $mail,
        string $phone
    ): void {
        $cleanBirthday = trim($birthday);
        $hasValidDate  = ($cleanBirthday !== '' && $cleanBirthday !== '0000-00-00');

        $sql = "UPDATE Business__customers_private
                SET 
                  firstname = :firstname,
                  lastname = :lastname,
                  birthday = :birthday,
                  mail = :mail,
                  phone = :phone
                WHERE
                  Id_Business__customers_private = :Id_Business__customers_private";

        $params = [
            ':firstname'                     => [$firstname, PDO::PARAM_STR],
            ':lastname'                      => [$lastname, PDO::PARAM_STR],
            ':birthday'                      => [$hasValidDate ? $cleanBirthday : null, $hasValidDate ? PDO::PARAM_STR : PDO::PARAM_NULL],
            ':mail'                          => [$mail, PDO::PARAM_STR],
            ':phone'                         => [$phone, PDO::PARAM_STR],
            ':Id_Business__customers_private' => [$id, PDO::PARAM_INT]
        ];

        DatabaseConnection::executeQuery($sql, $params);
    }

    public static function canUserAccessCustomer(int $id_customers, int $id_user): bool
    {
        $sql = "SELECT 1
                FROM Business__cutomers_link_compagny bclc
                WHERE bclc.Id_Business__customers = :Id_Business__customers
                  AND (
                      EXISTS (
                          SELECT 1
                          FROM Users__work uw
                          WHERE uw.Id_compagny = bclc.Id_compagny
                            AND uw.Id_users = :userId1
                      )
                      OR EXISTS (
                          SELECT 1
                          FROM Users__compagnyUserGroup cug
                          INNER JOIN Users__userMember um 
                              ON um.Id_user_groupe = cug.Id_user_groupe
                          WHERE cug.Id_compagny = bclc.Id_compagny
                            AND um.Id_users = :userId2
                      )
                  )
                LIMIT 1";

        $res = DatabaseConnection::executeQuery($sql, [
            ':Id_Business__customers' => [$id_customers, PDO::PARAM_INT],
            ':userId1'                => [$id_user, PDO::PARAM_INT],
            ':userId2'                => [$id_user, PDO::PARAM_INT],
        ], 'fetch');

        return !empty($res);
    }

    public static function getInfoCustomerDetail_pro(int $id_customers, int $id_user): array
    {
        $sql = "SELECT 
            bc.Id_Business__customers,
            bc.creation_date,
            bccp.name AS pro_name,
            bccp.vat_number,
            bccp.siret,
            bccp.siren,
            bccp.Id_Business__customers_pro_type,
            bccp.Id_Business__customers_pro,
            bclc.Id_compagny AS linked_company,
            ba.Id_Business__address AS default_address_id,
            ba.country AS default_country,
            ba.city AS default_city,
            ba.address AS default_address,
            ba.additional_address AS default_additional_address,
            ba.cp AS default_cp
        FROM Business__customers bc
        LEFT JOIN Business__customers_pro bccp 
            ON bc.Id_Business__customers = bccp.Id_Business__customers
        LEFT JOIN Business__cutomers_link_compagny bclc 
            ON bc.Id_Business__customers = bclc.Id_Business__customers
        LEFT JOIN Business__address_customers bac 
            ON bc.Id_Business__customers = bac.Id_Business__customers
            AND bac.default_address = 1
        LEFT JOIN Business__address ba
            ON bac.Id_Business__address = ba.Id_Business__address
        WHERE bc.Id_Business__customers = :Id_Business__customers
          AND (
              EXISTS (
                  SELECT 1
                  FROM Users__work uw
                  WHERE uw.Id_compagny = bclc.Id_compagny
                    AND uw.Id_users = :userId1
              )
              OR EXISTS (
                  SELECT 1
                  FROM Users__compagnyUserGroup cug
                  INNER JOIN Users__userMember um 
                      ON um.Id_user_groupe = cug.Id_user_groupe
                  WHERE cug.Id_compagny = bclc.Id_compagny
                    AND um.Id_users = :userId
              )
          )";

        $params = [
            ':Id_Business__customers' => [$id_customers, PDO::PARAM_INT],
            ':userId1'                => [$id_user, PDO::PARAM_INT],
            ':userId'                 => [$id_user, PDO::PARAM_INT]
        ];
        $result = DatabaseConnection::executeQuery($sql, $params, 'fetch');
        return is_array($result) ? $result : [];
    }

    public static function getAdresseListCustomerDetail_pro(int $id_customers, int $id_user): array
    {
        $sql = "SELECT 
            ba.Id_Business__address AS address_id,
            ba.country AS country,
            ba.city AS city,
            ba.address AS address,
            ba.additional_address AS additional_address,
            ba.cp AS cp,
            CASE 
                WHEN bac.default_address = 1 THEN 1 
                ELSE 0 
            END AS is_default
        FROM Business__address ba
        INNER JOIN Business__address_customers bac 
            ON ba.Id_Business__address = bac.Id_Business__address
        INNER JOIN Business__customers bc
            ON bac.Id_Business__customers = bc.Id_Business__customers
        LEFT JOIN Business__cutomers_link_compagny bclc 
            ON bc.Id_Business__customers = bclc.Id_Business__customers
        WHERE bc.Id_Business__customers = :Id_Business__customers
          AND (
              EXISTS (
                  SELECT 1
                  FROM Users__work uw
                  WHERE uw.Id_compagny = bclc.Id_compagny
                    AND uw.Id_users = :userId1
              )
              OR EXISTS (
                  SELECT 1
                  FROM Users__compagnyUserGroup cug
                  INNER JOIN Users__userMember um 
                      ON um.Id_user_groupe = cug.Id_user_groupe
                  WHERE cug.Id_compagny = bclc.Id_compagny
                    AND um.Id_users = :userId
              )
          )
        ORDER BY is_default DESC, ba.city ASC";

        $params = [
            ':Id_Business__customers' => [$id_customers, PDO::PARAM_INT],
            ':userId1'                => [$id_user, PDO::PARAM_INT],
            ':userId'                 => [$id_user, PDO::PARAM_INT]
        ];
        $result = DatabaseConnection::executeQuery($sql, $params, 'fetchAll');
        return is_array($result) ? $result : [];
    }

    public static function checkExistingCustomerAddress(string $country, string $city, int $cp, string $address, string $additional_address, int $id_customers): int
    {
        $sql = "SELECT 
          CASE 
              WHEN EXISTS (
                  SELECT 1 
                  FROM Business__address_customers bac
                  INNER JOIN Business__address ba 
                      ON bac.Id_Business__address = ba.Id_Business__address
                  WHERE ba.country = :country1
                    AND ba.city = :city1
                    AND ba.address = :address1
                    AND ((ba.additional_address IS NULL OR ba.additional_address = '') AND (:additional_address IS NULL OR :additional_address1 = '') OR ba.additional_address = :additional_address2)
                    AND ba.cp = :cp1
                    AND bac.Id_Business__customers = :Id_Business__customers
              ) THEN 2
              WHEN EXISTS (
                  SELECT 1 
                  FROM Business__address ba
                  WHERE ba.country = :country
                    AND ba.city = :city
                    AND ba.address = :address
                    AND ((ba.additional_address IS NULL OR ba.additional_address = '') AND (:additional_address3 IS NULL OR :additional_address4 = '') OR ba.additional_address = :additional_address5)
                    AND ba.cp = :cp
              ) THEN 1
              ELSE 0
          END AS address_status";

        $params = [
            ':country'                => [$country, PDO::PARAM_STR],
            ':city'                   => [$city, PDO::PARAM_STR],
            ':address'                => [$address, PDO::PARAM_STR],
            ':additional_address'     => [$additional_address, PDO::PARAM_STR],
            ':additional_address1'    => [$additional_address, PDO::PARAM_STR],
            ':additional_address2'    => [$additional_address, PDO::PARAM_STR],
            ':additional_address3'    => [$additional_address, PDO::PARAM_STR],
            ':additional_address4'    => [$additional_address, PDO::PARAM_STR],
            ':additional_address5'    => [$additional_address, PDO::PARAM_STR],
            ':cp'                     => [$cp, PDO::PARAM_INT],
            ':country1'               => [$country, PDO::PARAM_STR],
            ':city1'                  => [$city, PDO::PARAM_STR],
            ':address1'               => [$address, PDO::PARAM_STR],
            ':cp1'                    => [$cp, PDO::PARAM_INT],
            ':Id_Business__customers' => [$id_customers, PDO::PARAM_INT]
        ];

        $result = DatabaseConnection::executeQuery($sql, $params, 'fetch');
        return isset($result['address_status']) ? (int)$result['address_status'] : 0;
    }

    public static function createAddress(string $country, string $city, int $cp, string $address, string $additional_address = "")
    {
        $sql = "INSERT INTO Business__address (country, city, cp, address, additional_address)
                VALUES (:country, :city, :cp, :address, :additional_address)";

        $params = [
            ':country'            => [$country, PDO::PARAM_STR],
            ':city'               => [$city, PDO::PARAM_STR],
            ':cp'                 => [$cp, PDO::PARAM_INT],
            ':address'            => [$address, PDO::PARAM_STR],
            ':additional_address' => [$additional_address, PDO::PARAM_STR]
        ];

        $result = DatabaseConnection::executeQuery($sql, $params);
        return $result ? DatabaseConnection::getLastInsertId() : false;
    }

    public static function linkAddressToCustomer(int $addressId, int $customerId, bool $is_default = false): bool
    {
        if ($is_default) {
            DatabaseConnection::executeQuery(
                "UPDATE Business__address_customers SET default_address = 0 WHERE Id_Business__customers = :customerId",
                [':customerId' => [$customerId, PDO::PARAM_INT]]
            );
            $defaultVal = 1;
        } else {
            $defaultVal = 0;
        }

        DatabaseConnection::executeQuery(
            "DELETE FROM `Business__address_customers` WHERE `Id_Business__customers` = :customerId AND `Id_Business__address` = :addressId",
            [
                ':addressId'  => [$addressId, PDO::PARAM_INT],
                ':customerId' => [$customerId, PDO::PARAM_INT]
            ]
        );

        $sqlInsertLink = "INSERT INTO Business__address_customers (Id_Business__address, Id_Business__customers, default_address)
                          VALUES (:addressId, :customerId, :defaultAddress)";

        $resultInsert = DatabaseConnection::executeQuery($sqlInsertLink, [
            ':addressId'      => [$addressId, PDO::PARAM_INT],
            ':customerId'     => [$customerId, PDO::PARAM_INT],
            ':defaultAddress' => [$defaultVal, PDO::PARAM_INT]
        ]);

        return (bool)$resultInsert;
    }

    public static function getAddressId(string $country, string $city, int $cp, string $address, string $additional_address): ?int
    {
        $sql = "SELECT Id_Business__address
                FROM Business__address
                WHERE country = :country
                  AND city = :city
                  AND cp = :cp
                  AND address = :address
                  AND (((additional_address IS NULL OR additional_address = '') AND (:additional_address IS NULL OR :additional_address1 = '')) OR additional_address = :additional_address2)";

        $params = [
            ':country'             => [$country, PDO::PARAM_STR],
            ':city'                => [$city, PDO::PARAM_STR],
            ':cp'                  => [$cp, PDO::PARAM_INT],
            ':address'             => [$address, PDO::PARAM_STR],
            ':additional_address'  => [$additional_address, PDO::PARAM_STR],
            ':additional_address1' => [$additional_address, PDO::PARAM_STR],
            ':additional_address2' => [$additional_address, PDO::PARAM_STR]
        ];

        $result = DatabaseConnection::executeQuery($sql, $params, 'fetch');
        return isset($result['Id_Business__address']) ? (int)$result['Id_Business__address'] : null;
    }

    public static function checkAddressLinkedClients(int $addressId, int $id_customer)
    {
        $sql = "SELECT COUNT(*) AS client_count FROM Business__address_customers WHERE Id_Business__address = :address_id AND Id_Business__customers != :id_customer";
        $result = DatabaseConnection::executeQuery($sql, [
            ':address_id'  => [$addressId, PDO::PARAM_INT],
            ':id_customer' => [$id_customer, PDO::PARAM_INT],
        ], 'fetch');

        return $result['client_count'] ?? 0;
    }

    public static function unlinkCustomerAddress(int $id_customer, int $id_address): void
    {
        DatabaseConnection::executeQuery(
            "DELETE FROM Business__address_customers WHERE Id_Business__address = :address_id AND Id_Business__customers = :id_customer",
            [
                ':address_id'  => [$id_address, PDO::PARAM_INT],
                ':id_customer' => [$id_customer, PDO::PARAM_INT],
            ]
        );
    }

    public static function removeAddress(int $id_address): void
    {
        DatabaseConnection::executeQuery(
            "DELETE FROM Business__address WHERE Id_Business__address = :address_id",
            [':address_id' => [$id_address, PDO::PARAM_INT]]
        );
    }

    public static function findCustomerProBySiren(string $siren): ?array
    {
        $sql = "SELECT Id_Business__customers_pro, Id_Business__customers, name, siren, siret
                FROM Business__customers_pro
                WHERE siren = :siren
                LIMIT 1";
        $result = DatabaseConnection::executeQuery($sql, [':siren' => [$siren, PDO::PARAM_STR]], 'fetch');
        return is_array($result) && !empty($result) ? $result : null;
    }

    public static function getCustomerIdentityForRelatedSearch(int $id_customer): array
    {
        if ($id_customer <= 0) {
            return [];
        }

        $sql = "SELECT 
                    bc.Id_Business__customers,
                    bccp.Id_Business__customers_pro,
                    bccp.name AS pro_name,
                    bccp.siren,
                    bcp.Id_Business__customers_private,
                    bcp.firstname,
                    bcp.lastname
                FROM Business__customers bc
                LEFT JOIN Business__customers_pro bccp 
                    ON bccp.Id_Business__customers = bc.Id_Business__customers
                LEFT JOIN Business__customers_private bcp 
                    ON bcp.Id_Business__customers = bc.Id_Business__customers
WHERE bc.Id_Business__customers = :id_customer
   OR bcp.Id_Business__customers_private = :id_customer_priv
   OR bccp.Id_Business__customers_pro = :id_customer_pro
LIMIT 1";

        $row = DatabaseConnection::executeQuery($sql, [
            ':id_customer'      => [$id_customer, PDO::PARAM_INT],
            ':id_customer_priv' => [$id_customer, PDO::PARAM_INT],
            ':id_customer_pro'  => [$id_customer, PDO::PARAM_INT],
        ], 'fetch');

        return is_array($row) ? $row : [];
    }


    public static function getLocalCompaniesByPersonName(string $firstname, string $lastname): array
    {
        $cleanLast = trim(preg_replace('/\s*\(.*?\)\s*/', ' ', $lastname));
        $lastToken = trim(explode(' ', $cleanLast)[0]);
        $firstToken = trim(explode(' ', trim($firstname))[0]);

        $sql = "SELECT DISTINCT
                    bcp.Id_Business__customers,
                    bcp.Id_Business__customers_pro,
                    bcp.name,
                    bcp.siren,
                    bcp.siret,
                    bcp.vat_number
                FROM Business__customers_pro bcp
                INNER JOIN Business__customers_pro_contact_info cpci
                    ON bcp.Id_Business__customers_pro = cpci.Id_Business__customers_pro
                INNER JOIN Business__customers_pro_contact cpc
                    ON cpci.Id_Business__customers_pro_contact = cpc.Id_Business__customers_pro_contact
                WHERE LOWER(TRIM(cpc.firstname)) LIKE LOWER(:firstname)
                  AND LOWER(TRIM(cpc.lastname)) LIKE LOWER(:lastname)";

        $result = DatabaseConnection::executeQuery($sql, [
            ':firstname' => [$firstToken . '%', PDO::PARAM_STR],
            ':lastname'  => [$lastToken . '%', PDO::PARAM_STR]
        ], 'fetchAll');

        return is_array($result) ? $result : [];
    }

    public static function getMemberListCustomerDetail_pro(int $id_customer): array
    {
        $sql = "SELECT 
                  bcc.Id_Business__customers_pro_contact AS id_contact,
                  bcc.firstname AS prenom,
                  bcc.lastname AS nom,
                  bcc.mail AS email,
                  bcc.phone AS telephone
                FROM Business__customers_pro_contact AS bcc
                INNER JOIN Business__customers_pro_contact_info AS bcpc 
                  ON bcc.Id_Business__customers_pro_contact = bcpc.Id_Business__customers_pro_contact
                INNER JOIN Business__customers_pro AS bcp 
                  ON bcpc.Id_Business__customers_pro = bcp.Id_Business__customers_pro
                WHERE bcp.Id_Business__customers = :Id_Business__customers";

        $result = DatabaseConnection::executeQuery($sql, [
            ':Id_Business__customers' => [$id_customer, PDO::PARAM_INT]
        ], 'fetchAll');

        return is_array($result) ? $result : [];
    }

    public static function getCustomerProDataAddons(int $id_customer_pro): array
    {
        $sql = "SELECT name, data_value, date_creation
                FROM Business__customers_pro_data_addon
                WHERE Id_Business__customers_pro = :id_pro
                ORDER BY name ASC";

        $result = DatabaseConnection::executeQuery($sql, [
            ':id_pro' => [$id_customer_pro, PDO::PARAM_INT],
        ], 'fetchAll');

        return is_array($result) ? $result : [];
    }

    public static function getSubsidiaryCompaniesBySiren(string $siren): array
    {
        $cleanSiren = Global_StringInteract::onlyDigits($siren);
        if ($cleanSiren === '') {
            return [];
        }

        $sql = "SELECT
                    bcp.Id_Business__customers,
                    bcp.Id_Business__customers_pro,
                    bcp.name,
                    bcp.siren,
                    bcp.siret,
                    addon.data_value
                FROM Business__customers_pro bcp
                INNER JOIN Business__customers_pro_data_addon addon
                    ON bcp.Id_Business__customers_pro = addon.Id_Business__customers_pro
                WHERE addon.name = 'web_financial_profile'
                  AND bcp.siren != :siren
                  AND addon.data_value LIKE :siren_like";

        $rows = DatabaseConnection::executeQuery($sql, [
            ':siren'      => [$cleanSiren, PDO::PARAM_STR],
            ':siren_like' => ['%' . $cleanSiren . '%', PDO::PARAM_STR],
        ], 'fetchAll');

        if (!is_array($rows)) {
            return [];
        }

        $results = [];
        foreach ($rows as $row) {
            $profile = json_decode((string)($row['data_value'] ?? ''), true);
            if (!is_array($profile)) {
                continue;
            }

            $roleFound = null;

            foreach (($profile['dirigeants'] ?? []) as $dir) {
                if (($dir['type'] ?? '') === 'personne morale'
                    && Global_StringInteract::onlyDigits((string)($dir['siren'] ?? '')) === $cleanSiren) {
                    $qualite = trim((string)($dir['qualite'] ?? ''));
                    $roleFound = $qualite !== '' ? "Filiale / Détenue ({$qualite})" : 'Filiale / Dirigée par la société';
                    break;
                }
            }

            if ($roleFound === null) {
                foreach (($profile['actionnaires'] ?? []) as $act) {
                    if (($act['type'] ?? '') === 'personne morale'
                        && Global_StringInteract::onlyDigits((string)($act['siren'] ?? '')) === $cleanSiren) {
                        $roleFound = 'Filiale / Participation (Actionnaire PM)';
                        break;
                    }
                }
            }

            if ($roleFound !== null) {
                $results[] = [
                    'Id_Business__customers'     => (int)$row['Id_Business__customers'],
                    'Id_Business__customers_pro' => (int)$row['Id_Business__customers_pro'],
                    'name'                       => (string)$row['name'],
                    'siren'                      => (string)$row['siren'],
                    'siret'                      => (string)$row['siret'],
                    'role'                       => $roleFound,
                ];
            }
        }

        return $results;
    }

    public static function getDataCustomers_private(int $id_customer)
    {
        $sql = "SELECT
                    bc.Id_Business__customers,
                    bc.creation_date,
                    bcp.Id_Business__customers_private,
                    bcp.firstname,
                    bcp.lastname,
                    bcp.birthday,
                    bcp.mail,
                    bcp.phone,
                    ba.country AS default_country,
                    ba.city AS default_city,
                    ba.cp AS default_cp,
                    ba.address AS default_address,
                    ba.additional_address AS default_additional_address
                FROM Business__customers bc
                INNER JOIN Business__customers_private bcp
                    ON bc.Id_Business__customers = bcp.Id_Business__customers
                LEFT JOIN Business__address_customers bac
                    ON bc.Id_Business__customers = bac.Id_Business__customers
                   AND bac.default_address = 1
                LEFT JOIN Business__address ba
                    ON bac.Id_Business__address = ba.Id_Business__address
                WHERE bc.Id_Business__customers = :id_customer
                   OR bcp.Id_Business__customers_private = :id_customer_priv
                LIMIT 1";

        $result = DatabaseConnection::executeQuery($sql, [
            ':id_customer'      => [$id_customer, PDO::PARAM_INT],
            ':id_customer_priv' => [$id_customer, PDO::PARAM_INT],
        ], 'fetch');

        return is_array($result) ? $result : [];
    }

    public static function upsertContactPropertyShare(int $id_customer_pro, int $id_contact, float $percent): void
    {
        if ($id_customer_pro <= 0 || $id_contact <= 0) {
            return;
        }
        $sql = "INSERT INTO Business__customers_property (Id_Business__customers_pro, Id_Business__customers_pro_contact, percent_action)
                VALUES (:id_pro, :id_contact, :pct)
                ON DUPLICATE KEY UPDATE percent_action = VALUES(percent_action)";
        DatabaseConnection::executeQuery($sql, [
            ':id_pro'     => [$id_customer_pro, PDO::PARAM_INT],
            ':id_contact' => [$id_contact, PDO::PARAM_INT],
            ':pct'        => [(string)round($percent, 2), PDO::PARAM_STR],
        ]);
    }

    public static function searchMemberCustomer(string $dataSearch, int $id_customer)
    {
        $intDataSearch = intval($dataSearch);
        $sql = "SELECT 
            bcc.Id_Business__customers_pro_contact AS id_contact,
            bcc.firstname AS prenom,
            bcc.lastname AS nom,
            bcc.mail AS email,
            bcc.phone AS telephone
          FROM Business__customers_pro_contact AS bcc
          INNER JOIN Business__customers_pro_contact_info AS bcpc 
            ON bcc.Id_Business__customers_pro_contact = bcpc.Id_Business__customers_pro_contact
          INNER JOIN Business__customers_pro AS bcp 
            ON bcpc.Id_Business__customers_pro = bcp.Id_Business__customers_pro
          WHERE bcp.Id_Business__customers = :Id_Business__customers AND
          (bcc.firstname LIKE :dataSearch OR bcc.lastname LIKE :dataSearch1 OR bcc.mail LIKE :dataSearch2 OR bcc.phone = :dataSearch3)";

        $params = [
            ':dataSearch'             => ["%$dataSearch%", PDO::PARAM_STR],
            ':dataSearch1'            => ["%$dataSearch%", PDO::PARAM_STR],
            ':dataSearch2'            => ["%$dataSearch%", PDO::PARAM_STR],
            ':dataSearch3'            => [$intDataSearch, PDO::PARAM_INT],
            ':Id_Business__customers' => [$id_customer, PDO::PARAM_INT]
        ];
        return DatabaseConnection::executeQuery($sql, $params);
    }

    public static function createMember(array $memberData)
    {
        $sql = "INSERT INTO Business__customers_pro_contact (firstname, lastname, mail, phone) 
                VALUES (:firstname, :lastname, :mail, :phone)";

        $params = [
            ':firstname' => [$memberData['firstname'], PDO::PARAM_STR],
            ':lastname'  => [$memberData['lastname'], PDO::PARAM_STR],
            ':mail'      => [$memberData['mail'], PDO::PARAM_STR],
            ':phone'     => [$memberData['phone'], PDO::PARAM_STR],
        ];

        return DatabaseConnection::executeQuery($sql, $params);
    }

    public static function isMemberLinkedToService(int $memberId)
    {
        $sql = "SELECT COUNT(*) FROM Business__service_customers_pro 
                WHERE Id_Business__customers_pro_contact = :member_id";
        $result = DatabaseConnection::executeQuery($sql, [
            ':member_id' => [$memberId, PDO::PARAM_INT],
        ]);
        return ($result[0]['COUNT(*)'] ?? 0) > 0;
    }

    public static function unlinkMemberFromService(int $memberId, int $serviceId)
    {
        $sql = "DELETE FROM Business__service_customers_pro 
                WHERE Id_Business__customers_pro_contact = :member_id 
                AND Id_service_pro = :service_id";
        return DatabaseConnection::executeQuery($sql, [
            ':member_id'  => [$memberId, PDO::PARAM_INT],
            ':service_id' => [$serviceId, PDO::PARAM_INT],
        ]);
    }

    public static function linkServiceToMember(int $memberId, int $serviceId)
    {
        $sql = "INSERT INTO Business__service_customers_pro (Id_Business__customers_pro_contact, Id_service_pro) 
                VALUES (:member_id, :service_id)";
        return DatabaseConnection::executeQuery($sql, [
            ':member_id'  => [$memberId, PDO::PARAM_INT],
            ':service_id' => [$serviceId, PDO::PARAM_INT],
        ]);
    }

    public static function addServiceToCompany(int $companyId, array $serviceData)
    {
        $sql = "INSERT INTO Business__service_pro (name, phone, mail, Id_Business__customers_pro) 
                VALUES (:name, :phone, :mail, :company_id)";
        return DatabaseConnection::executeQuery($sql, [
            ':name'       => [$serviceData['name'], PDO::PARAM_STR],
            ':phone'      => [$serviceData['phone'], PDO::PARAM_STR],
            ':mail'       => [$serviceData['mail'], PDO::PARAM_STR],
            ':company_id' => [$companyId, PDO::PARAM_INT],
        ]);
    }

    public static function updateServiceInfo(int $serviceId, array $serviceData)
    {
        $sql = "UPDATE Business__service_pro 
                SET name = :name, phone = :phone, mail = :mail 
                WHERE Id_service_pro = :service_id";
        return DatabaseConnection::executeQuery($sql, [
            ':name'       => [$serviceData['name'], PDO::PARAM_STR],
            ':phone'      => [$serviceData['phone'], PDO::PARAM_STR],
            ':mail'       => [$serviceData['mail'], PDO::PARAM_STR],
            ':service_id' => [$serviceId, PDO::PARAM_INT],
        ]);
    }

    public static function removeMember(int $memberId)
    {
        $sql = "DELETE FROM Business__customers_pro_contact 
                WHERE Id_Business__customers_pro_contact = :member_id";
        return DatabaseConnection::executeQuery($sql, [
            ':member_id' => [$memberId, PDO::PARAM_INT],
        ]);
    }

    public static function addContactToCustomerPro(int $customerProId, array $contactData)
    {
        $sql = "INSERT INTO Business__customers_pro_contact (firstname, lastname, mail, phone) 
                VALUES (:firstname, :lastname, :mail, :phone)";
        $result = DatabaseConnection::executeQuery($sql, [
            ':firstname' => [$contactData['firstname'], PDO::PARAM_STR],
            ':lastname'  => [$contactData['lastname'], PDO::PARAM_STR],
            ':mail'      => [$contactData['mail'], PDO::PARAM_STR],
            ':phone'     => [$contactData['phone'], PDO::PARAM_STR],
        ]);

        $contactId = DatabaseConnection::getLastInsertId();

        $sqlLink = "INSERT INTO Business__customers_property (Id_Business__customers_pro, Id_Business__customers_pro_contact) 
                    VALUES (:customer_pro_id, :contact_id)";
        $resultLink = DatabaseConnection::executeQuery($sqlLink, [
            ':customer_pro_id' => [$customerProId, PDO::PARAM_INT],
            ':contact_id'      => [$contactId, PDO::PARAM_INT],
        ]);

        return $result && $resultLink;
    }

    public static function removeContactFromCustomerPro(int $customerProId, int $contactId)
    {
        $params = [
            ':customer_pro_id' => [$customerProId, PDO::PARAM_INT],
            ':contact_id'      => [$contactId, PDO::PARAM_INT],
        ];
        $result = DatabaseConnection::executeQuery(
            "DELETE FROM Business__customers_property WHERE Id_Business__customers_pro = :customer_pro_id AND Id_Business__customers_pro_contact = :contact_id",
            $params
        );
        $resultDelete = DatabaseConnection::executeQuery(
            "DELETE FROM Business__customers_pro_contact WHERE Id_Business__customers_pro_contact = :contact_id",
            [':contact_id' => [$contactId, PDO::PARAM_INT]]
        );
        return $result && $resultDelete;
    }

    public static function isContactLinkedToCustomerPro(int $customerProId, int $contactId)
    {
        $sql = "SELECT COUNT(*) FROM Business__customers_property 
                WHERE Id_Business__customers_pro = :customer_pro_id 
                AND Id_Business__customers_pro_contact = :contact_id";
        $result = DatabaseConnection::executeQuery($sql, [
            ':customer_pro_id' => [$customerProId, PDO::PARAM_INT],
            ':contact_id'      => [$contactId, PDO::PARAM_INT],
        ]);
        return ($result[0]['COUNT(*)'] ?? 0) > 0;
    }

    public static function linkServiceToContact(int $contactId, int $serviceId)
    {
        return DatabaseConnection::executeQuery(
            "INSERT INTO Business__service_customers_pro (Id_Business__customers_pro_contact, Id_service_pro) VALUES (:contact_id, :service_id)",
            [
                ':contact_id' => [$contactId, PDO::PARAM_INT],
                ':service_id' => [$serviceId, PDO::PARAM_INT],
            ]
        );
    }

    public static function unlinkServiceFromContact(int $contactId, int $serviceId)
    {
        return DatabaseConnection::executeQuery(
            "DELETE FROM Business__service_customers_pro WHERE Id_Business__customers_pro_contact = :contact_id AND Id_service_pro = :service_id",
            [
                ':contact_id' => [$contactId, PDO::PARAM_INT],
                ':service_id' => [$serviceId, PDO::PARAM_INT],
            ]
        );
    }

    public static function updateServiceForContact(int $contactId, int $serviceId, array $serviceData)
    {
        $sql = "UPDATE Business__service_pro 
                SET name = :name, phone = :phone, mail = :mail 
                WHERE Id_service_pro = :service_id AND Id_service_pro IN 
                (SELECT Id_service_pro FROM Business__service_customers_pro 
                WHERE Id_Business__customers_pro_contact = :contact_id)";
        return DatabaseConnection::executeQuery($sql, [
            ':name'       => [$serviceData['name'], PDO::PARAM_STR],
            ':phone'      => [$serviceData['phone'], PDO::PARAM_STR],
            ':mail'       => [$serviceData['mail'], PDO::PARAM_STR],
            ':service_id' => [$serviceId, PDO::PARAM_INT],
            ':contact_id' => [$contactId, PDO::PARAM_INT],
        ]);
    }

    public static function getServicesForContact(int $contactId)
    {
        $sql = "SELECT s.name, s.phone, s.mail 
                FROM Business__service_pro s 
                JOIN Business__service_customers_pro sc ON s.Id_service_pro = sc.Id_service_pro 
                WHERE sc.Id_Business__customers_pro_contact = :contact_id";
        return DatabaseConnection::executeQuery($sql, [
            ':contact_id' => [$contactId, PDO::PARAM_INT],
        ]);
    }

    public static function getContactsForCustomerPro(int $customerProId)
    {
        $sql = "SELECT c.firstname, c.lastname, c.mail, c.phone 
                FROM Business__customers_pro_contact c 
                JOIN Business__customers_property cp ON c.Id_Business__customers_pro_contact = cp.Id_Business__customers_pro_contact 
                WHERE cp.Id_Business__customers_pro = :customer_pro_id";
        return DatabaseConnection::executeQuery($sql, [
            ':customer_pro_id' => [$customerProId, PDO::PARAM_INT],
        ]);
    }

    public static function removeAllServicesForContact(int $contactId)
    {
        return DatabaseConnection::executeQuery(
            "DELETE FROM Business__service_customers_pro WHERE Id_Business__customers_pro_contact = :contact_id",
            [':contact_id' => [$contactId, PDO::PARAM_INT]]
        );
    }

    public static function getProjectListCustomerDetail_pro(int $id_customer): array
    {
        $sql = "SELECT 
            p.name,
            p.Id_Business__project,
            p.date_creation,
            p.Id_Business_project_final,
            p.status,
            p.Id_Business__customers,
            COALESCE(SUM(bt.price * pp.quantity), 0) AS estimate
          FROM Business__project p
          LEFT JOIN Business__project_product pp ON p.Id_Business__project = pp.Id_Business__project
          LEFT JOIN Business__product_tier bt ON pp.Id_Business__product_tier = bt.Id_Business__product_tier
          WHERE p.Id_Business__customers = :id_customer 
          GROUP BY 
            p.Id_Business__project,
            p.name,
            p.date_creation,
            p.Id_Business_project_final,
            p.status,
            p.Id_Business__customers";
        $result = DatabaseConnection::executeQuery($sql, [
            ':id_customer' => [$id_customer, PDO::PARAM_INT],
        ], "fetchAll");
        return is_array($result) ? $result : [];
    }

    public static function getListServiceProCustomers_pro(int $id_customer)
    {
        $sql = "SELECT Id_service_pro, name
                FROM Business__service_pro
                WHERE Id_Business__customers_pro = :id_customer";
        return DatabaseConnection::executeQuery($sql, [
            ':id_customer' => [$id_customer, PDO::PARAM_INT],
        ]);
    }

    public static function AddMemberCustomerDetail_pro($dataJson): bool
    {
        $contactId = 0;
        $email = trim((string)($dataJson['email'] ?? ''));

        if ($email !== '') {
            $sqlCheck = "SELECT Id_Business__customers_pro_contact 
                         FROM Business__customers_pro_contact 
                         WHERE mail = :mail
                         LIMIT 1";
            $existingContact = DatabaseConnection::executeQuery($sqlCheck, [
                ':mail' => [$email, PDO::PARAM_STR],
            ]);
            if (!empty($existingContact[0]['Id_Business__customers_pro_contact'])) {
                $contactId = (int)$existingContact[0]['Id_Business__customers_pro_contact'];
            }
        }

        if ($contactId === 0) {
            $sqlInsertContact = "INSERT INTO Business__customers_pro_contact (firstname, lastname, mail, phone) 
                                 VALUES (:firstname, :lastname, :mail, :phone)";
            DatabaseConnection::executeQuery($sqlInsertContact, [
                ':firstname' => [(string)($dataJson['first_name'] ?? ''), PDO::PARAM_STR],
                ':lastname'  => [(string)($dataJson['last_name'] ?? ''), PDO::PARAM_STR],
                ':mail'      => [$email, PDO::PARAM_STR],
                ':phone'     => [(string)($dataJson['phone'] ?? ''), PDO::PARAM_STR],
            ]);
            $contactId = (int)DatabaseConnection::getLastInsertId();
        }

        $linkServiceResult = true;
        $serviceId = (int)($dataJson['service'] ?? 0);
        if ($serviceId > 0) {
            $linkServiceResult = (bool)DatabaseConnection::executeQuery(
                "INSERT INTO Business__service_customers_pro (Id_Business__customers_pro_contact, Id_service_pro) VALUES (:contact_id, :service_pro_id)",
                [
                    ':contact_id'     => [$contactId, PDO::PARAM_INT],
                    ':service_pro_id' => [$serviceId, PDO::PARAM_INT],
                ]
            );
        }

        $linkCustomerProResult = (bool)DatabaseConnection::executeQuery(
            "INSERT INTO Business__customers_pro_contact_info (Id_Business__customers_pro, Id_Business__customers_pro_contact) VALUES (:customer_pro_id, :contact_id)",
            [
                ':customer_pro_id' => [(int)($dataJson['id_customer_pro'] ?? 0), PDO::PARAM_INT],
                ':contact_id'      => [$contactId, PDO::PARAM_INT],
            ]
        );

        return $linkServiceResult && $linkCustomerProResult;
    }

    public static function unlinkCustomerProContact(int $customerProId, int $contactId)
    {
        return DatabaseConnection::executeQuery(
            "DELETE FROM Business__customers_pro_contact_info WHERE Id_Business__customers_pro = :customer_pro_id AND Id_Business__customers_pro_contact = :contact_id",
            [
                ':customer_pro_id' => [$customerProId, PDO::PARAM_INT],
                ':contact_id'      => [$contactId, PDO::PARAM_INT]
            ]
        );
    }

    public static function countLinksForContact(int $contactId)
    {
        return DatabaseConnection::executeQuery(
            "SELECT COUNT(*) as link_count FROM Business__customers_pro_contact_info WHERE Id_Business__customers_pro_contact = :contact_id",
            [':contact_id' => [$contactId, PDO::PARAM_INT]]
        );
    }

    public static function deleteCustomerProContact(int $contactId)
    {
        return DatabaseConnection::executeQuery(
            "DELETE FROM Business__customers_pro_contact WHERE Id_Business__customers_pro_contact = :contact_id",
            [':contact_id' => [$contactId, PDO::PARAM_INT]]
        );
    }

    public static function unlinkCustomerProAddress(int $customerProId, int $addressId)
    {
        return DatabaseConnection::executeQuery(
            "DELETE FROM Business__address_customers WHERE Id_Business__customers = :customer_pro_id AND Id_Business__address = :address_id",
            [
                ':customer_pro_id' => [$customerProId, PDO::PARAM_INT],
                ':address_id'      => [$addressId, PDO::PARAM_INT],
            ]
        );
    }

    public static function countLinksForAddress(int $addressId)
    {
        return DatabaseConnection::executeQuery(
            "SELECT COUNT(*) AS link_count FROM Business__address_customers WHERE Id_Business__address = :address_id",
            [':address_id' => [$addressId, PDO::PARAM_INT]],
            'fetch'
        );
    }

    public static function deleteCustomerProAddress(int $addressId)
    {
        return DatabaseConnection::executeQuery(
            "DELETE FROM Business__address WHERE Id_Business__address = :address_id",
            [':address_id' => [$addressId, PDO::PARAM_INT]]
        );
    }

    public static function unlinkProjectFromCustomer(int $projectId): bool
    {
        DatabaseConnection::executeQuery(
            "UPDATE Business__project SET Id_Business__customers = NULL WHERE Id_Business__project = :project_id",
            [':project_id' => [$projectId, PDO::PARAM_INT]]
        );
        return true;
    }

    public static function countProjectsForCustomerByProjectId(int $projectId): int
    {
        $project = DatabaseConnection::executeQuery(
            "SELECT Id_Business__customers FROM Business__project WHERE Id_Business__project = :project_id",
            [':project_id' => [$projectId, PDO::PARAM_INT]],
            'fetch'
        );
        if (!$project || empty($project['Id_Business__customers'])) {
            return 0;
        }

        $result = DatabaseConnection::executeQuery(
            "SELECT COUNT(*) AS project_count FROM Business__project WHERE Id_Business__customers = :customer_id",
            [':customer_id' => [$project['Id_Business__customers'], PDO::PARAM_INT]],
            'fetch'
        );
        return (int)($result['project_count'] ?? 0);
    }

    public static function deleteOffersByProject(int $projectId)
    {
        return DatabaseConnection::executeQuery(
            "DELETE FROM Business__offer WHERE Id_Business__project = :project_id",
            [':project_id' => [$projectId, PDO::PARAM_INT]]
        );
    }

    public static function getProductTiersByProject(int $projectId): array
    {
        return DatabaseConnection::executeQuery(
            "SELECT Id_Business__product_tier FROM Business__project_product WHERE Id_Business__project = :project_id",
            [':project_id' => [$projectId, PDO::PARAM_INT]],
            'fetchAll'
        ) ?? [];
    }

    public static function deleteProjectProducts(int $projectId)
    {
        return DatabaseConnection::executeQuery(
            "DELETE FROM Business__project_product WHERE Id_Business__project = :project_id",
            [':project_id' => [$projectId, PDO::PARAM_INT]]
        );
    }

    public static function isProductTierStillUsed(int $productTierId): bool
    {
        $params = [':tier_id' => [$productTierId, PDO::PARAM_INT]];
        $count1 = DatabaseConnection::executeQuery(
            "SELECT COUNT(*) AS count_project FROM Business__project_product WHERE Id_Business__product_tier = :tier_id",
            $params,
            'fetch'
        );
        $count2 = DatabaseConnection::executeQuery(
            "SELECT COUNT(*) AS count_offer FROM Business__product_offer WHERE Id_Business__product_tier = :tier_id",
            $params,
            'fetch'
        );

        return ($count1['count_project'] ?? 0) > 0 || ($count2['count_offer'] ?? 0) > 0;
    }

    public static function deleteProductTier(int $productTierId)
    {
        return DatabaseConnection::executeQuery(
            "DELETE FROM Business__product_tier WHERE Id_Business__product_tier = :tier_id",
            [':tier_id' => [$productTierId, PDO::PARAM_INT]]
        );
    }

    public static function deleteProject(int $projectId)
    {
        return DatabaseConnection::executeQuery(
            "DELETE FROM Business__project WHERE Id_Business__project = :project_id",
            [':project_id' => [$projectId, PDO::PARAM_INT]]
        );
    }

    public static function updateProject(int $projectId, ?string $name, ?string $status): void
    {
        $sets   = [];
        $params = [':project_id' => [$projectId, PDO::PARAM_INT]];

        if ($name !== null) {
            $sets[]          = 'name = :name';
            $params[':name'] = [$name, PDO::PARAM_STR];
        }
        if ($status !== null) {
            $sets[]            = 'status = :status';
            $params[':status'] = [$status, PDO::PARAM_STR];
        }

        if (empty($sets)) {
            return;
        }

        $sql = "UPDATE Business__project SET " . implode(', ', $sets) . " WHERE Id_Business__project = :project_id";
        DatabaseConnection::executeQuery($sql, $params);
    }

    public static function checkExistingCustomerProject($customerId, $dateCreation, $name)
    {
        $sql = "SELECT Id_Business__project 
                FROM Business__project 
                WHERE Id_Business__customers = :customer_id 
                  AND date_creation = :date_creation 
                  AND name = :name 
                LIMIT 1";

        $result = DatabaseConnection::executeQuery($sql, [
            ':customer_id'   => [$customerId, PDO::PARAM_INT],
            ':date_creation' => [$dateCreation, PDO::PARAM_STR],
            ':name'          => [$name, PDO::PARAM_STR],
        ], 'fetch');

        return $result['Id_Business__project'] ?? null;
    }

    public static function createProject($customerId, $dateCreation, $name)
    {
        $sql = "INSERT INTO Business__project (Id_Business__customers, date_creation, name, status)
                VALUES (:customer_id, :date_creation, :name, 1)";

        $success = DatabaseConnection::executeQuery($sql, [
            ':customer_id'   => [$customerId, PDO::PARAM_INT],
            ':date_creation' => [$dateCreation, PDO::PARAM_STR],
            ':name'          => [$name, PDO::PARAM_STR],
        ]);
        return $success ? DatabaseConnection::getLastInsertId() : null;
    }

    public static function getProjectDetailById(int $id_project): array
    {
        $sql = "SELECT 
            p.Id_Business__project,
            p.name,
            p.status,
            p.date_creation,
            p.Id_Business_project_final,
            p.Id_Business__customers,
            cp.name AS pro_name,
            cp.vat_number,
            cp.siret,
            cp.siren,
            ls.name AS legal_status_name,
            ls.fullname AS legal_status_fullname,
            COALESCE(SUM(bt.price * pp.quantity), 0) AS estimate,
            COUNT(DISTINCT pp.Id_Business__product_tier) AS product_count
        FROM Business__project p
        LEFT JOIN Business__project_product pp 
            ON p.Id_Business__project = pp.Id_Business__project
        LEFT JOIN Business__product_tier bt 
            ON pp.Id_Business__product_tier = bt.Id_Business__product_tier
        LEFT JOIN Business__customers_pro cp 
            ON p.Id_Business__customers = cp.Id_Business__customers
        LEFT JOIN Business__customers_legal_status ls 
            ON cp.Id_Business__customers_pro_type = ls.Id_Business__customers_pro_type
        WHERE p.Id_Business__project = :Id_Business__project
        GROUP BY 
            p.Id_Business__project,
            p.name,
            p.status,
            p.date_creation,
            p.Id_Business_project_final,
            p.Id_Business__customers,
            cp.name,
            cp.vat_number,
            cp.siret,
            cp.siren,
            ls.name,
            ls.fullname";

        return DatabaseConnection::executeQuery($sql, [
            ':Id_Business__project' => [$id_project, PDO::PARAM_INT]
        ], "fetch") ?: [];
    }

    public static function createProduct($name, $reference, $price_ht, $description, $vatId, $typeQtyId)
    {
        $sql = "INSERT INTO Business__product (
                    name, reference, price_ht, descritption, Id_Business__vat, Id_Business__product_type_quantity
                ) VALUES (
                    :name, :reference, :price_ht, :description, :vatId, :typeQtyId
                )";

        $success = DatabaseConnection::executeQuery($sql, [
            ':name'        => [$name, PDO::PARAM_STR],
            ':reference'   => [$reference, PDO::PARAM_STR],
            ':price_ht'    => [$price_ht, PDO::PARAM_STR],
            ':description' => [$description, PDO::PARAM_STR],
            ':vatId'       => [$vatId, PDO::PARAM_INT],
            ':typeQtyId'   => [$typeQtyId, PDO::PARAM_INT],
        ]);
        return $success ? DatabaseConnection::getLastInsertId() : null;
    }

    public static function createProductTier($productName, $price, $dateConstruction, $vatId, $constructorId, $typePropertyId, $typeId)
    {
        $sql = "INSERT INTO Business__product_tier (
                    name, price, date_construction, Id_Business__vat, Id_Business__constructor, Id_Business_type_property, Id_Business__type 
                ) VALUES (
                    :name, :price, :date_construction, :vat, :constructor, :type_property, :type
                )";

        $success = DatabaseConnection::executeQuery($sql, [
            ':name'              => [$productName, PDO::PARAM_STR],
            ':price'             => [$price, PDO::PARAM_STR],
            ':date_construction' => [$dateConstruction, PDO::PARAM_STR],
            ':vat'               => [$vatId, PDO::PARAM_INT],
            ':constructor'       => [$constructorId, PDO::PARAM_INT],
            ':type_property'     => [$typePropertyId, PDO::PARAM_INT],
            ':type'              => [$typeId, PDO::PARAM_INT],
        ]);
        return $success ? DatabaseConnection::getLastInsertId() : null;
    }

    public static function linkProductTierToProject($projectId, $productTierId, $quantity)
    {
        $sql = "INSERT INTO Business__project_product (
                    Id_Business__project, Id_Business__product_tier, quantity
                ) VALUES (
                    :project, :tier, :quantity
                )";

        return DatabaseConnection::executeQuery($sql, [
            ':project'  => [$projectId, PDO::PARAM_INT],
            ':tier'     => [$productTierId, PDO::PARAM_INT],
            ':quantity' => [$quantity, PDO::PARAM_INT],
        ]);
    }

    public static function getProductListByProject(int $id_project): array
    {
        $sql = "SELECT 
              pt.Id_Business__product_tier,
              pt.name AS product_tier_name,
              pt.price,
              pt.date_construction,
              vat.vat_value,
              c.name AS constructor_name,
              tp.name AS type_property_name,
              t.name AS type_name,
              pp.quantity
          FROM Business__project_product pp
          INNER JOIN Business__product_tier pt 
              ON pp.Id_Business__product_tier = pt.Id_Business__product_tier
          LEFT JOIN Business__vat vat 
              ON pt.Id_Business__vat = vat.Id_Business__vat
          LEFT JOIN Business__constructor c 
              ON pt.Id_Business__constructor = c.Id_Business__constructor
          LEFT JOIN Business__type_property tp 
              ON pt.Id_Business_type_property = tp.Id_Business_type_property
          LEFT JOIN Business__type t 
              ON pt.Id_Business__type = t.Id_Business__type
          WHERE pp.Id_Business__project = :id_project
          ORDER BY pt.name ASC";

        $result = DatabaseConnection::executeQuery($sql, [
            ':id_project' => [$id_project, PDO::PARAM_INT]
        ], "fetchAll");
        return is_array($result) ? $result : [];
    }

    public static function RemoveLinkPoductTierProject($idProject, $id_produit)
    {
        $sql = "DELETE FROM `Business__project_product` 
                WHERE `Id_Business__project` = :Id_Business__project 
                AND `Id_Business__product_tier` = :Id_Business__product_tier";

        return DatabaseConnection::executeQuery($sql, [
            ':Id_Business__project'      => [$idProject, PDO::PARAM_INT],
            ':Id_Business__product_tier' => [$id_produit, PDO::PARAM_INT]
        ]);
    }

    public static function RemoveProductTier($id_produit)
    {
        return DatabaseConnection::executeQuery(
            "DELETE FROM `Business__product_tier` WHERE `Id_Business__product_tier` = :Id_Business__product_tier",
            [':Id_Business__product_tier' => [$id_produit, PDO::PARAM_INT]]
        );
    }

    public static function GetVATFullListForm()
    {
        return DatabaseConnection::executeQuery("SELECT Id_Business__vat, name FROM `Business__vat`");
    }

    public static function GetConstrutorList()
    {
        return DatabaseConnection::executeQuery("SELECT Id_Business__constructor, name, country FROM `Business__constructor`");
    }

    public static function GetTypeList()
    {
        return DatabaseConnection::executeQuery("SELECT Id_Business__type, name FROM `Business__type`");
    }

    public static function GetTypePropertyList()
    {
        return DatabaseConnection::executeQuery("SELECT Id_Business_type_property, name FROM `Business__type_property`");
    }

    public static function getDataInfoProjectDetail(int $idProject): array
    {
        $sql = "SELECT 
            p.Id_Business__project,
            p.name AS project_name,
            p.status,
            p.date_creation,
            p.Id_Business_project_final,
            parent.name AS parent_project_name,
            cp.name AS customer_name,
            cp.vat_number,
            cp.siret,
            cp.siren,
            COALESCE(SUM(bt.price * pp.quantity), 0) AS estimate_total
        FROM Business__project p
        LEFT JOIN Business__project_product pp 
            ON p.Id_Business__project = pp.Id_Business__project
        LEFT JOIN Business__product_tier bt 
            ON pp.Id_Business__product_tier = bt.Id_Business__product_tier
        LEFT JOIN Business__project parent 
            ON p.Id_Business_project_final = parent.Id_Business__project
        LEFT JOIN Business__customers_pro cp 
            ON p.Id_Business__customers = cp.Id_Business__customers
        WHERE p.Id_Business__project = :idProject
        GROUP BY 
            p.Id_Business__project,
            p.name,
            p.status,
            p.date_creation,
            p.Id_Business_project_final,
            parent.name,
            cp.name,
            cp.vat_number,
            cp.siret,
            cp.siren";

        return DatabaseConnection::executeQuery($sql, [
            ':idProject' => [$idProject, PDO::PARAM_INT],
        ], 'fetch') ?: [];
    }

    public static function getProjectFolderList(int $idProject, int $idParentFolder = 0): array
    {
        $sql = "SELECT 
              Id_Business__project_folder,
              name,
              description
          FROM Business__project_folder
          WHERE Id_Business__project = :idProject";

        $params = [
            ':idProject' => [$idProject, PDO::PARAM_INT]
        ];

        if ($idParentFolder != 0) {
            $sql .= " AND Id_Business__project_folder_parent = :idParent";
            $params[':idParent'] = [$idParentFolder, PDO::PARAM_INT];
        } else {
            $sql .= " AND (Id_Business__project_folder_parent IS NULL OR Id_Business__project_folder_parent = 0)";
        }

        $sql .= " ORDER BY name ASC";

        $result = DatabaseConnection::executeQuery($sql, $params, 'fetchAll');
        return is_array($result) ? $result : [];
    }

    public static function createProjectFolder(
        string $name,
        string $description,
        int $Id_Business__project,
        ?int $Id_Business__project_folder_parent = null
    ): array {
        $sql = "INSERT INTO Business__project_folder 
                (name, description, Id_Business__project, Id_Business__project_folder_parent)
                VALUES (:name, :description, :projectId, :Id_Business__project_folder_parent)";

        $hasParent = ($Id_Business__project_folder_parent !== null && $Id_Business__project_folder_parent > 0);
        $params = [
            ':name'                               => [$name, PDO::PARAM_STR],
            ':description'                        => [$description, PDO::PARAM_STR],
            ':projectId'                          => [$Id_Business__project, PDO::PARAM_INT],
            ':Id_Business__project_folder_parent' => [
                $hasParent ? $Id_Business__project_folder_parent : null,
                $hasParent ? PDO::PARAM_INT : PDO::PARAM_NULL
            ],
        ];

        $success = DatabaseConnection::executeQuery($sql, $params);
        return ['success' => (bool)$success];
    }

    public static function getProjectFilesByFolder(int $id_project, int $id_folder): array
    {
        $sql = "SELECT 
            f.Id_Business__project_file,
            f.name,
            f.private_name,
            f.file_key,
            f.protect_level,
            DATE_FORMAT(f.date_creation, '%d/%m/%Y %H:%i') AS date_creation,
            DATE_FORMAT(f.date_validate, '%d/%m/%Y') AS date_validate,
            f.Id_Business__project_folder
        FROM Business__project_file AS f
        INNER JOIN Business__project_file_link AS l
            ON l.Id_Business__project_file = f.Id_Business__project_file
        WHERE l.Id_Business__project = :idProject
          AND (
              (:idFolder = 0 AND f.Id_Business__project_folder IS NULL)
              OR (:idFolder1 > 0 AND f.Id_Business__project_folder = :idFolder2)
          )
        ORDER BY f.date_creation DESC";

        $params = [
            ':idProject' => [$id_project, PDO::PARAM_INT],
            ':idFolder'  => [$id_folder, PDO::PARAM_INT],
            ':idFolder1' => [$id_folder, PDO::PARAM_INT],
            ':idFolder2' => [$id_folder, PDO::PARAM_INT]
        ];

        $result = DatabaseConnection::executeQuery($sql, $params);
        return is_array($result) ? $result : [];
    }

    public static function insertProjectFile(
        string $name,
        string $privateName,
        string $fileKey,
        ?int $idFolder = null
    ): int {
        $sql = "INSERT INTO Business__project_file
                (name, private_name, file_key, protect_level, Id_Business__project_folder, date_creation)
                VALUES (:name, :private_name, :file_key, 0, :folder, NOW())";

        $hasFolder = ($idFolder !== null && $idFolder > 0);
        $params = [
            ':name'         => [$name, PDO::PARAM_STR],
            ':private_name' => [$privateName, PDO::PARAM_STR],
            ':file_key'     => [$fileKey, PDO::PARAM_STR],
            ':folder'       => [
                $hasFolder ? $idFolder : null,
                $hasFolder ? PDO::PARAM_INT : PDO::PARAM_NULL
            ]
        ];

        $success = DatabaseConnection::executeQuery($sql, $params);
        if (!$success) {
            return 0;
        }

        return (int)DatabaseConnection::getLastInsertId();
    }

    public static function linkProjectFileToProject(int $idProject, int $idFile): bool
    {
        $sql = "INSERT INTO Business__project_file_link 
                (Id_Business__project, Id_Business__project_file)
                VALUES (:idProject, :idFile)";

        return (bool)DatabaseConnection::executeQuery($sql, [
            ':idProject' => [$idProject, PDO::PARAM_INT],
            ':idFile'    => [$idFile, PDO::PARAM_INT]
        ]);
    }

    public static function insertProjectFileFull(
        string $name,
        string $privateName,
        string $fileKey,
        int $idProject,
        ?int $idFolder = null
    ): int {
        $fileId = self::insertProjectFile($name, $privateName, $fileKey, $idFolder);
        if ($fileId > 0) {
            self::linkProjectFileToProject($idProject, $fileId);
        }

        return $fileId;
    }

    public static function getProjectFileById(int $idFile): ?array
    {
        $res = DatabaseConnection::executeQuery(
            "SELECT * FROM Business__project_file WHERE Id_Business__project_file = :id",
            [':id' => [$idFile, PDO::PARAM_INT]]
        );
        return !empty($res[0]) ? $res[0] : null;
    }

    public static function getFilesDirectInFolder(int $folderId): array
    {
        $result = DatabaseConnection::executeQuery(
            "SELECT Id_Business__project_file, name, private_name FROM Business__project_file WHERE Id_Business__project_folder = :folderId",
            [':folderId' => [$folderId, PDO::PARAM_INT]],
            'fetchAll'
        );
        return is_array($result) ? $result : [];
    }

    public static function deleteProjectFile(int $idFile): void
    {
        $params = [':id' => [$idFile, PDO::PARAM_INT]];
        DatabaseConnection::executeQuery("DELETE FROM Business__project_file_link WHERE Id_Business__project_file = :id", $params);
        DatabaseConnection::executeQuery("DELETE FROM Business__project_file WHERE Id_Business__project_file = :id", $params);
    }

    public static function getSubFolders(int $folderId): array
    {
        $result = DatabaseConnection::executeQuery(
            "SELECT Id_Business__project_folder FROM Business__project_folder WHERE Id_Business__project_folder_parent = :folderId",
            [':folderId' => [$folderId, PDO::PARAM_INT]],
            'fetchAll'
        );
        return is_array($result) ? $result : [];
    }

    public static function deleteProjectFolder(int $folderId): void
    {
        DatabaseConnection::executeQuery(
            "DELETE FROM Business__project_folder WHERE Id_Business__project_folder = :folderId",
            [':folderId' => [$folderId, PDO::PARAM_INT]]
        );
    }

    public static function upsertCustomerProDataAddon(int $id_customer_pro, string $name, string $dataValue, ?int $typeId = null): void
    {
        $sqlCheck = "SELECT Id_Business__customers_pro_data__addon
                     FROM Business__customers_pro_data_addon
                     WHERE Id_Business__customers_pro = :id_pro AND name = :name
                     LIMIT 1";
        $existing = DatabaseConnection::executeQuery($sqlCheck, [
            ':id_pro' => [$id_customer_pro, PDO::PARAM_INT],
            ':name'   => [$name, PDO::PARAM_STR],
        ], 'fetch');

        if (is_array($existing) && !empty($existing['Id_Business__customers_pro_data__addon'])) {
            $sqlUpdate = "UPDATE Business__customers_pro_data_addon
                          SET data_value = :data_value, date_creation = CURDATE()
                          WHERE Id_Business__customers_pro_data__addon = :id_addon";
            DatabaseConnection::executeQuery($sqlUpdate, [
                ':data_value' => [$dataValue, PDO::PARAM_STR],
                ':id_addon'   => [(int)$existing['Id_Business__customers_pro_data__addon'], PDO::PARAM_INT],
            ]);
        } else {
            $sqlInsert = "INSERT INTO Business__customers_pro_data_addon
                          (name, data_value, date_creation, Id_Business__type_data_addon, Id_Business__customers_pro)
                          VALUES (:name, :data_value, CURDATE(), :type_id, :id_pro)";
            DatabaseConnection::executeQuery($sqlInsert, [
                ':name'       => [$name, PDO::PARAM_STR],
                ':data_value' => [$dataValue, PDO::PARAM_STR],
                ':type_id'    => [$typeId, $typeId !== null ? PDO::PARAM_INT : PDO::PARAM_NULL],
                ':id_pro'     => [$id_customer_pro, PDO::PARAM_INT],
            ]);
        }
    }

    public static function getInfoCustomerDetail_private(int $id_customers, int $id_user): array
    {
        $sql = "SELECT
                    bc.Id_Business__customers,
                    bc.creation_date,
                    bcp.Id_Business__customers_private,
                    bcp.firstname,
                    bcp.lastname,
                    bcp.birthday,
                    bcp.mail,
                    bcp.phone,
                    ba.Id_Business__address AS default_address_id,
                    ba.country AS default_country,
                    ba.city AS default_city,
                    ba.address AS default_address,
                    ba.additional_address AS default_additional_address,
                    ba.cp AS default_cp
                FROM Business__customers bc
                INNER JOIN Business__customers_private bcp
                    ON bc.Id_Business__customers = bcp.Id_Business__customers
                LEFT JOIN Business__address_customers bac
                    ON bc.Id_Business__customers = bac.Id_Business__customers
                   AND bac.default_address = 1
                LEFT JOIN Business__address ba
                    ON bac.Id_Business__address = ba.Id_Business__address
                WHERE (bc.Id_Business__customers = :id_customer
                   OR bcp.Id_Business__customers_private = :id_customer_priv)
                LIMIT 1";

        $params = [
            ':id_customer'      => [$id_customers, PDO::PARAM_INT],
            ':id_customer_priv' => [$id_customers, PDO::PARAM_INT],
        ];

        $result = DatabaseConnection::executeQuery($sql, $params, 'fetch');
        return is_array($result) ? $result : [];
    }

    public static function ensurePrivateCustomer(
        string $firstname,
        string $lastname,
        int $compagnyChoice = 0,
        string $birthday = '',
        string $mail = '',
        string $phone = ''
    ): int {
        $firstname = trim($firstname);
        $lastname  = trim($lastname);
        if ($firstname === '' && $lastname === '') {
            return 0;
        }

        $sqlFind = "SELECT bcp.Id_Business__customers, bcp.Id_Business__customers_private
                    FROM Business__customers_private bcp
                    WHERE LOWER(TRIM(bcp.firstname)) = LOWER(:firstname)
                      AND LOWER(TRIM(bcp.lastname)) = LOWER(:lastname)
                    LIMIT 1";
        $existing = DatabaseConnection::executeQuery($sqlFind, [
            ':firstname' => [$firstname, PDO::PARAM_STR],
            ':lastname'  => [$lastname, PDO::PARAM_STR],
        ], 'fetch');

        if (is_array($existing) && !empty($existing['Id_Business__customers'])) {
            $customerId = (int)$existing['Id_Business__customers'];
            if ($birthday !== '' && $birthday !== '0000-00-00') {
                $sqlUpd = "UPDATE Business__customers_private
                           SET birthday = COALESCE(NULLIF(birthday, '0000-00-00'), :birthday)
                           WHERE Id_Business__customers = :id_cust";
                DatabaseConnection::executeQuery($sqlUpd, [
                    ':birthday' => [$birthday, PDO::PARAM_STR],
                    ':id_cust'  => [$customerId, PDO::PARAM_INT],
                ]);
            }
        } else {
            $customerId = self::CustomerSavePrivate($firstname, $lastname, $birthday, $mail, $phone, $compagnyChoice);
        }

        if ($customerId > 0 && $compagnyChoice !== 0) {
            $sqlCheckComp = "SELECT COUNT(*) AS cnt
                             FROM Business__cutomers_link_compagny
                             WHERE Id_Business__customers = :id_cust AND Id_compagny = :id_comp";
            $hasLink = DatabaseConnection::executeQuery($sqlCheckComp, [
                ':id_cust' => [$customerId, PDO::PARAM_INT],
                ':id_comp' => [$compagnyChoice, PDO::PARAM_INT],
            ], 'fetch');

            if (empty($hasLink['cnt'])) {
                DatabaseConnection::executeQuery(
                    "INSERT INTO Business__cutomers_link_compagny (Id_Business__customers, Id_compagny) VALUES (:id_cust, :id_comp)",
                    [
                        ':id_cust' => [$customerId, PDO::PARAM_INT],
                        ':id_comp' => [$compagnyChoice, PDO::PARAM_INT],
                    ]
                );
            }
        }

        return $customerId;
    }

    public static function ensureProContactLinked(
        int $id_customer_pro,
        string $firstname,
        string $lastname,
        int $compagnyChoice = 0,
        string $birthday = ''
    ): int {
        $sqlFind = "SELECT Id_Business__customers_pro_contact
                    FROM Business__customers_pro_contact
                    WHERE LOWER(firstname) = LOWER(:firstname) AND LOWER(lastname) = LOWER(:lastname)
                    LIMIT 1";
        $existing = DatabaseConnection::executeQuery($sqlFind, [
            ':firstname' => [$firstname, PDO::PARAM_STR],
            ':lastname'  => [$lastname, PDO::PARAM_STR]
        ], 'fetch');

        if (is_array($existing) && !empty($existing['Id_Business__customers_pro_contact'])) {
            $contactId = (int)$existing['Id_Business__customers_pro_contact'];
        } else {
            DatabaseConnection::executeQuery(
                "INSERT INTO Business__customers_pro_contact (firstname, lastname, mail, phone) VALUES (:firstname, :lastname, '', '')",
                [
                    ':firstname' => [$firstname, PDO::PARAM_STR],
                    ':lastname'  => [$lastname, PDO::PARAM_STR]
                ]
            );
            $contactId = (int)DatabaseConnection::getLastInsertId();
        }

        if ($contactId > 0) {
            $sqlCheckLink = "SELECT COUNT(*) AS cnt
                             FROM Business__customers_pro_contact_info
                             WHERE Id_Business__customers_pro = :id_pro AND Id_Business__customers_pro_contact = :id_contact";
            $link = DatabaseConnection::executeQuery($sqlCheckLink, [
                ':id_pro'     => [$id_customer_pro, PDO::PARAM_INT],
                ':id_contact' => [$contactId, PDO::PARAM_INT]
            ], 'fetch');

            if (empty($link['cnt'])) {
                DatabaseConnection::executeQuery(
                    "INSERT INTO Business__customers_pro_contact_info (Id_Business__customers_pro, Id_Business__customers_pro_contact) VALUES (:id_pro, :id_contact)",
                    [
                        ':id_pro'     => [$id_customer_pro, PDO::PARAM_INT],
                        ':id_contact' => [$contactId, PDO::PARAM_INT]
                    ]
                );
            }
        }

        self::ensurePrivateCustomer($firstname, $lastname, $compagnyChoice, $birthday);

        return $contactId;
    }

    public static function deleteProjectCascade(int $projectId): array
    {
        $deletedPhysicalFiles = [];

        DatabaseConnection::executeQuery(
            "UPDATE Business__project SET Id_Business_project_final = NULL WHERE Id_Business_project_final = :project_id",
            [':project_id' => [$projectId, PDO::PARAM_INT]]
        );

        $offers = DatabaseConnection::executeQuery(
            "SELECT Id_Business__offer FROM Business__offer WHERE Id_Business__project = :project_id",
            [':project_id' => [$projectId, PDO::PARAM_INT]],
            'fetchAll'
        ) ?: [];

        foreach ($offers as $offer) {
            $offerId = (int)$offer['Id_Business__offer'];
            DatabaseConnection::executeQuery(
                "DELETE FROM Business__product_offer WHERE Id_Business__offer = :offer_id",
                [':offer_id' => [$offerId, PDO::PARAM_INT]]
            );
        }
        self::deleteOffersByProject($projectId);

        $productTiers = self::getProductTiersByProject($projectId);
        self::deleteProjectProducts($projectId);
        foreach ($productTiers as $tier) {
            $tierId = (int)$tier['Id_Business__product_tier'];
            if (!self::isProductTierStillUsed($tierId)) {
                self::deleteProductTier($tierId);
            }
        }

        $files = DatabaseConnection::executeQuery(
            "SELECT DISTINCT f.Id_Business__project_file, f.private_name
             FROM Business__project_file f
             LEFT JOIN Business__project_file_link l ON l.Id_Business__project_file = f.Id_Business__project_file
             LEFT JOIN Business__project_folder fld ON fld.Id_Business__project_folder = f.Id_Business__project_folder
             WHERE l.Id_Business__project = :project_id1
                OR fld.Id_Business__project = :project_id2",
            [
                ':project_id1' => [$projectId, PDO::PARAM_INT],
                ':project_id2' => [$projectId, PDO::PARAM_INT],
            ],
            'fetchAll'
        ) ?: [];

        DatabaseConnection::executeQuery(
            "DELETE FROM Business__project_file_link WHERE Id_Business__project = :project_id",
            [':project_id' => [$projectId, PDO::PARAM_INT]]
        );

        foreach ($files as $file) {
            $fileId = (int)$file['Id_Business__project_file'];
            $stillLinked = DatabaseConnection::executeQuery(
                "SELECT COUNT(*) AS cnt FROM Business__project_file_link WHERE Id_Business__project_file = :file_id",
                [':file_id' => [$fileId, PDO::PARAM_INT]],
                'fetch'
            );
            if (empty($stillLinked['cnt'])) {
                if (!empty($file['private_name'])) {
                    $deletedPhysicalFiles[] = $file['private_name'];
                }
                DatabaseConnection::executeQuery(
                    "DELETE FROM Business__project_file WHERE Id_Business__project_file = :file_id",
                    [':file_id' => [$fileId, PDO::PARAM_INT]]
                );
            }
        }

        DatabaseConnection::executeQuery(
            "UPDATE Business__project_folder SET Id_Business__project_folder_parent = NULL WHERE Id_Business__project = :project_id",
            [':project_id' => [$projectId, PDO::PARAM_INT]]
        );
        DatabaseConnection::executeQuery(
            "DELETE FROM Business__project_folder WHERE Id_Business__project = :project_id",
            [':project_id' => [$projectId, PDO::PARAM_INT]]
        );


        DatabaseConnection::executeQuery(
            "DELETE FROM business__project_solution WHERE Id_Business__project = :project_id",
            [':project_id' => [$projectId, PDO::PARAM_INT]]
        );

        $deletedProject = self::deleteProject($projectId);

        return [
            'success'        => (bool)$deletedProject,
            'physical_files' => $deletedPhysicalFiles,
        ];
    }

    public static function deleteCustomerCascade(int $idCustomer): array
    {
        $deletedPhysicalFiles = [];

        $projects = DatabaseConnection::executeQuery(
            "SELECT Id_Business__project FROM Business__project WHERE Id_Business__customers = :id_customer",
            [':id_customer' => [$idCustomer, PDO::PARAM_INT]],
            'fetchAll'
        ) ?: [];

        foreach ($projects as $proj) {
            $projRes = self::deleteProjectCascade((int)$proj['Id_Business__project']);
            if (!empty($projRes['physical_files'])) {
                $deletedPhysicalFiles = array_merge($deletedPhysicalFiles, $projRes['physical_files']);
            }
        }

        $estimates = DatabaseConnection::executeQuery(
            "SELECT Id_Business__estimate FROM Business__estimate WHERE Id_Business__customers = :id_customer",
            [':id_customer' => [$idCustomer, PDO::PARAM_INT]],
            'fetchAll'
        ) ?: [];

        foreach ($estimates as $est) {
            $estId = (int)$est['Id_Business__estimate'];
            DatabaseConnection::executeQuery(
                "DELETE FROM Business__estimate_contain_product WHERE Id_Business__estimate = :est_id",
                [':est_id' => [$estId, PDO::PARAM_INT]]
            );
            DatabaseConnection::executeQuery(
                "DELETE FROM Business__estimate_link_compagny WHERE Id_Business__estimate = :est_id",
                [':est_id' => [$estId, PDO::PARAM_INT]]
            );
        }
        DatabaseConnection::executeQuery(
            "DELETE FROM Business__estimate WHERE Id_Business__customers = :id_customer",
            [':id_customer' => [$idCustomer, PDO::PARAM_INT]]
        );

        $invoices = DatabaseConnection::executeQuery(
            "SELECT Id_Business__Invoice FROM Business__invoice WHERE Id_Business__customers = :id_customer",
            [':id_customer' => [$idCustomer, PDO::PARAM_INT]],
            'fetchAll'
        ) ?: [];

        foreach ($invoices as $inv) {
            $invId = (int)$inv['Id_Business__Invoice'];
            DatabaseConnection::executeQuery(
                "UPDATE Business__estimate SET Id_Business__Invoice = NULL WHERE Id_Business__Invoice = :inv_id",
                [':inv_id' => [$invId, PDO::PARAM_INT]]
            );
            DatabaseConnection::executeQuery(
                "DELETE FROM Business__invoice_link_compagny WHERE Id_Business__Invoice = :inv_id",
                [':inv_id' => [$invId, PDO::PARAM_INT]]
            );
        }
        DatabaseConnection::executeQuery(
            "DELETE FROM Business__invoice WHERE Id_Business__customers = :id_customer",
            [':id_customer' => [$idCustomer, PDO::PARAM_INT]]
        );

        $customerFiles = DatabaseConnection::executeQuery(
            "SELECT Id_Business__customers_pro_file, private_name FROM Business__customers_file WHERE Id_Business__customers = :id_customer",
            [':id_customer' => [$idCustomer, PDO::PARAM_INT]],
            'fetchAll'
        ) ?: [];

        foreach ($customerFiles as $cf) {
            $cfId = (int)$cf['Id_Business__customers_pro_file'];
            if (!empty($cf['private_name'])) {
                $deletedPhysicalFiles[] = $cf['private_name'];
            }
            DatabaseConnection::executeQuery(
                "DELETE FROM Business__customer_file_folder_link WHERE Id_Business__customers_pro_file = :cf_id",
                [':cf_id' => [$cfId, PDO::PARAM_INT]]
            );
        }
        DatabaseConnection::executeQuery(
            "DELETE l FROM Business__customer_file_folder_link l
             INNER JOIN Business__customer_folder f ON f.Id_Business__customer_folder = l.Id_Business__customer_folder
             WHERE f.Id_Business__customers = :id_customer",
            [':id_customer' => [$idCustomer, PDO::PARAM_INT]]
        );
        DatabaseConnection::executeQuery(
            "DELETE FROM Business__customers_file WHERE Id_Business__customers = :id_customer",
            [':id_customer' => [$idCustomer, PDO::PARAM_INT]]
        );
        DatabaseConnection::executeQuery(
            "UPDATE Business__customer_folder SET Id_Business__customer_folder_parent = NULL WHERE Id_Business__customers = :id_customer",
            [':id_customer' => [$idCustomer, PDO::PARAM_INT]]
        );
        DatabaseConnection::executeQuery(
            "DELETE FROM Business__customer_folder WHERE Id_Business__customers = :id_customer",
            [':id_customer' => [$idCustomer, PDO::PARAM_INT]]
        );

        $addresses = DatabaseConnection::executeQuery(
            "SELECT Id_Business__address FROM Business__address_customers WHERE Id_Business__customers = :id_customer",
            [':id_customer' => [$idCustomer, PDO::PARAM_INT]],
            'fetchAll'
        ) ?: [];

        DatabaseConnection::executeQuery(
            "DELETE FROM Business__address_customers WHERE Id_Business__customers = :id_customer",
            [':id_customer' => [$idCustomer, PDO::PARAM_INT]]
        );

        foreach ($addresses as $addr) {
            $addrId = (int)$addr['Id_Business__address'];
            $countAddr = self::countLinksForAddress($addrId);
            if (($countAddr['link_count'] ?? 0) == 0) {
                self::deleteCustomerProAddress($addrId);
            }
        }

        $proRow = DatabaseConnection::executeQuery(
            "SELECT Id_Business__customers_pro FROM Business__customers_pro WHERE Id_Business__customers = :id_customer",
            [':id_customer' => [$idCustomer, PDO::PARAM_INT]],
            'fetch'
        );

        if (is_array($proRow) && !empty($proRow['Id_Business__customers_pro'])) {
            $idPro = (int)$proRow['Id_Business__customers_pro'];

            DatabaseConnection::executeQuery(
                "DELETE FROM Business__customers_property WHERE Id_Business__customers_pro = :id_pro",
                [':id_pro' => [$idPro, PDO::PARAM_INT]]
            );

            DatabaseConnection::executeQuery(
                "DELETE FROM Business__customers_pro_data_addon WHERE Id_Business__customers_pro = :id_pro",
                [':id_pro' => [$idPro, PDO::PARAM_INT]]
            );

            $services = DatabaseConnection::executeQuery(
                "SELECT Id_service_pro FROM Business__service_pro WHERE Id_Business__customers_pro = :id_pro",
                [':id_pro' => [$idPro, PDO::PARAM_INT]],
                'fetchAll'
            ) ?: [];

            foreach ($services as $srv) {
                $srvId = (int)$srv['Id_service_pro'];
                DatabaseConnection::executeQuery(
                    "DELETE FROM Business__service_customers_pro WHERE Id_service_pro = :srv_id",
                    [':srv_id' => [$srvId, PDO::PARAM_INT]]
                );
            }
            DatabaseConnection::executeQuery(
                "DELETE FROM Business__service_pro WHERE Id_Business__customers_pro = :id_pro",
                [':id_pro' => [$idPro, PDO::PARAM_INT]]
            );

            $contacts = DatabaseConnection::executeQuery(
                "SELECT Id_Business__customers_pro_contact FROM Business__customers_pro_contact_info WHERE Id_Business__customers_pro = :id_pro",
                [':id_pro' => [$idPro, PDO::PARAM_INT]],
                'fetchAll'
            ) ?: [];

            DatabaseConnection::executeQuery(
                "DELETE FROM Business__customers_pro_contact_info WHERE Id_Business__customers_pro = :id_pro",
                [':id_pro' => [$idPro, PDO::PARAM_INT]]
            );

            foreach ($contacts as $c) {
                $contactId = (int)$c['Id_Business__customers_pro_contact'];
                $linkCount = self::countLinksForContact($contactId);
                if (!empty($linkCount) && ($linkCount[0]['link_count'] ?? 0) == 0) {
                    DatabaseConnection::executeQuery(
                        "DELETE FROM Business__customers_property WHERE Id_Business__customers_pro_contact = :cid",
                        [':cid' => [$contactId, PDO::PARAM_INT]]
                    );
                    self::removeAllServicesForContact($contactId);
                    self::deleteCustomerProContact($contactId);
                }
            }

            DatabaseConnection::executeQuery(
                "DELETE FROM Business__customers_pro WHERE Id_Business__customers_pro = :id_pro",
                [':id_pro' => [$idPro, PDO::PARAM_INT]]
            );
        }

        $privateRow = DatabaseConnection::executeQuery(
            "SELECT firstname, lastname FROM Business__customers_private WHERE Id_Business__customers = :id_customer",
            [':id_customer' => [$idCustomer, PDO::PARAM_INT]],
            'fetch'
        );

        if (is_array($privateRow) && (!empty($privateRow['firstname']) || !empty($privateRow['lastname']))) {
            $matchingContacts = DatabaseConnection::executeQuery(
                "SELECT Id_Business__customers_pro_contact
                 FROM Business__customers_pro_contact
                 WHERE LOWER(TRIM(firstname)) = LOWER(:firstname)
                   AND LOWER(TRIM(lastname)) = LOWER(:lastname)",
                [
                    ':firstname' => [trim((string)$privateRow['firstname']), PDO::PARAM_STR],
                    ':lastname'  => [trim((string)$privateRow['lastname']), PDO::PARAM_STR]
                ],
                'fetchAll'
            ) ?: [];

            foreach ($matchingContacts as $mc) {
                $mcId = (int)$mc['Id_Business__customers_pro_contact'];
                DatabaseConnection::executeQuery(
                    "DELETE FROM Business__customers_property WHERE Id_Business__customers_pro_contact = :cid",
                    [':cid' => [$mcId, PDO::PARAM_INT]]
                );
                DatabaseConnection::executeQuery(
                    "DELETE FROM Business__customers_pro_contact_info WHERE Id_Business__customers_pro_contact = :cid",
                    [':cid' => [$mcId, PDO::PARAM_INT]]
                );
                self::removeAllServicesForContact($mcId);
                self::deleteCustomerProContact($mcId);
            }
        }

        DatabaseConnection::executeQuery(
            "DELETE FROM Business__customers_private WHERE Id_Business__customers = :id_customer",
            [':id_customer' => [$idCustomer, PDO::PARAM_INT]]
        );

        DatabaseConnection::executeQuery(
            "DELETE FROM Business__cutomers_link_compagny WHERE Id_Business__customers = :id_customer",
            [':id_customer' => [$idCustomer, PDO::PARAM_INT]]
        );

        $deletedMain = DatabaseConnection::executeQuery(
            "DELETE FROM Business__customers WHERE Id_Business__customers = :id_customer",
            [':id_customer' => [$idCustomer, PDO::PARAM_INT]]
        );

        return [
            'success'        => (bool)$deletedMain,
            'physical_files' => array_values(array_unique($deletedPhysicalFiles))
        ];
    }

    public static function getProjectSolutionList(int $id_project): array
    {
        $sql = "SELECT
                    Id_Business__project_solution,
                    name,
                    description,
                    status,
                    cost,
                    DATE_FORMAT(date_creation, '%d/%m/%Y %H:%i') AS date_creation,
                    Id_Business__project
                FROM business__project_solution
                WHERE Id_Business__project = :id_project
                ORDER BY Id_Business__project_solution DESC";

        $result = DatabaseConnection::executeQuery($sql, [
            ':id_project' => [$id_project, PDO::PARAM_INT],
        ], 'fetchAll');

        return is_array($result) ? $result : [];
    }

    public static function addProjectSolution(
        int $id_project,
        string $name,
        string $status,
        ?float $cost,
        string $description
    ): int {
        $sql = "INSERT INTO business__project_solution
                    (Id_Business__project, name, status, cost, description, date_creation)
                VALUES
                    (:id_project, :name, :status, :cost, :description, NOW())";

        $success = DatabaseConnection::executeQuery($sql, [
            ':id_project'  => [$id_project, PDO::PARAM_INT],
            ':name'        => [$name, PDO::PARAM_STR],
            ':status'      => [$status, PDO::PARAM_STR],
            ':cost'        => [$cost !== null ? (string)$cost : null, $cost !== null ? PDO::PARAM_STR : PDO::PARAM_NULL],
            ':description' => [$description, PDO::PARAM_STR],
        ]);

        return $success ? (int)DatabaseConnection::getLastInsertId() : 0;
    }

    public static function deleteProjectSolution(int $id_solution): bool
    {
        return (bool)DatabaseConnection::executeQuery(
            "DELETE FROM business__project_solution WHERE Id_Business__project_solution = :id_solution",
            [':id_solution' => [$id_solution, PDO::PARAM_INT]]
        );
    }
}