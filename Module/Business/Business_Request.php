<?php

namespace Module_Business;

use PDO;
use PDOException;
use Core\ConfigUser;
use Core\DatabaseConnection;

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
);
';

        $params = [
            ':id_compagny1' => [$idCompagny, PDO::PARAM_INT],
            ':id_compagny2' => [$idCompagny, PDO::PARAM_INT],
            ':userId1' => [$userId, PDO::PARAM_INT],
            ':userId2' => [$userId, PDO::PARAM_INT]
        ];

        $result = DatabaseConnection::executeQuery($sql, $params, 'fetchAll');
        return $result;
    }


    public static function CustomerProTypeList(): array
    {
        $sql = 'SELECT Id_Business__customers_pro_type as id,name, fullname FROM Business__customers_legal_status';

        $params = [];

        $result = DatabaseConnection::executeQuery($sql, $params, 'fetchAll');


        return $result;
    }

    public static function CustomerSavePro(string $name, string $vat_number, string $siret, string $siren, int $Id_Business__customers_pro_type, int $compagnyChoice = 0): array
    {
        $sql = "INSERT INTO `Business__customers` (`creation_date`) VALUES (NOW());";
        $result = DatabaseConnection::executeQuery($sql);

        $id = (int)DatabaseConnection::getLastInsertId();
        $sql = "INSERT INTO `Business__customers_pro` (`name`, `vat_number`, `siret`, `siren`, `Id_Business__customers_pro_type`, `Id_Business__customers`) VALUES (:name, :vat_number, :siret, :siren, :Id_Business__customers_pro_type, :Id_Business__customers)";
        $params = [
            ':name' => [$name, PDO::PARAM_STR],
            ':vat_number' => [$vat_number, PDO::PARAM_STR],
            ':siret' => [$siret, PDO::PARAM_STR],
            ':siren' => [$siren, PDO::PARAM_STR],
            ':Id_Business__customers_pro_type' => [$Id_Business__customers_pro_type, PDO::PARAM_INT],
            ':Id_Business__customers' => [$id, PDO::PARAM_INT]
        ];

        $result = DatabaseConnection::executeQuery($sql, $params);
        $idPro = (int)DatabaseConnection::getLastInsertId();

        if ($compagnyChoice != 0) {
            $sql = "INSERT INTO Business__cutomers_link_compagny (Id_Business__customers, Id_compagny) VALUES (:Id_Business__customers, :Id_compagny)";
            $params = [
                ':Id_Business__customers' => [$id, PDO::PARAM_INT],
                ':Id_compagny' => [$compagnyChoice, PDO::PARAM_INT]
            ];

            $result = DatabaseConnection::executeQuery($sql, $params);
        } else {
            $compagnyList = ConfigUser::getUserCompanies();

            foreach ($compagnyList['list'] as $compagny) {
                $sql = "INSERT INTO Business__cutomers_link_compagny (Id_Business__customers, Id_compagny) VALUES (:Id_Business__customers, :Id_compagny)";
                $params = [
                    ':Id_Business__customers' => [$id, PDO::PARAM_INT],
                    ':Id_compagny' => [$compagny['Id_compagny'], PDO::PARAM_INT]
                ];

                $result = DatabaseConnection::executeQuery($sql, $params);
            }
        }

        return [
            'id_customer'     => $id,
            'id_customer_pro' => $idPro,
        ];
    }

    public static function CustomerSavePrivate(string $firstname, string $lastname, string $birthday, string $mail, string $phone, int $compagnyChoice = 0): void
    {
        // Étape 1 : Insérer dans la table `Business__customers`
        $sql = "INSERT INTO `Business__customers` (`creation_date`) VALUES (NOW());";
        $result = DatabaseConnection::executeQuery($sql);

        // Récupérer l'ID inséré
        $id = DatabaseConnection::getLastInsertId();
        // Étape 2 : Insérer dans la table `Business__customers_private`
        $sql = "INSERT INTO `Business__customers_private` 
                (`firstname`, `lastname`, `birthday`, `mail`, `phone`, `Id_Business__customers`) 
            VALUES 
                (:firstname, :lastname, :birthday, :mail, :phone, :Id_Business__customers)";

        $params = [
            ':firstname' => [$firstname, PDO::PARAM_STR],
            ':lastname' => [$lastname, PDO::PARAM_STR],
            ':birthday' => [$birthday, PDO::PARAM_STR],
            ':mail' => [$mail, PDO::PARAM_STR],
            ':phone' => [$phone, PDO::PARAM_STR],
            ':Id_Business__customers' => [$id, PDO::PARAM_INT]
        ];

        $result = DatabaseConnection::executeQuery($sql, $params);

        // Étape 3 : Gérer les relations avec les compagnies
        if ($compagnyChoice != 0) {
            // Si une compagnie spécifique est choisie
            $sql = "INSERT INTO Business__cutomers_link_compagny 
                    (Id_Business__customers, Id_compagny) 
                VALUES 
                    (:Id_Business__customers, :Id_compagny)";

            $params = [
                ':Id_Business__customers' => [$id, PDO::PARAM_INT],
                ':Id_compagny' => [$compagnyChoice, PDO::PARAM_INT]
            ];

            $result = DatabaseConnection::executeQuery($sql, $params);
        } else {
            // Si aucune compagnie spécifique n'est choisie, lier à toutes les compagnies de l'utilisateur
            $compagnyList = ConfigUser::getUserCompanies();

            foreach ($compagnyList['list'] as $compagny) {
                $sql = "INSERT INTO Business__cutomers_link_compagny 
                        (Id_Business__customers, Id_compagny) 
                    VALUES 
                        (:Id_Business__customers, :Id_compagny)";
                $params = [
                    ':Id_Business__customers' => [$id, PDO::PARAM_INT],
                    ':Id_compagny' => [$compagny['Id_compagny'], PDO::PARAM_INT]
                ];

                $result = DatabaseConnection::executeQuery($sql, $params);
            }
        }
    }



    public static function CustomerEditPro(int $id, string $name, string $vat_number, string $siret, string $siren, int $Id_Business__customers_pro_type): void
    {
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
            ':name' => [$name, PDO::PARAM_STR],
            ':vat_number' => [$vat_number, PDO::PARAM_STR],
            ':siret' => [$siret, PDO::PARAM_STR],
            ':siren' => [$siren, PDO::PARAM_STR],
            ':Id_Business__customers_pro_type' => [$Id_Business__customers_pro_type, PDO::PARAM_INT],
            ':Id_Business__customers_pro' => [$id, PDO::PARAM_INT]
        ];


        $result = DatabaseConnection::executeQuery($sql, $params);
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


    public static function CustomerEditPrivate(int $id, string $firstname, string $lastname, string $birthday, string $mail, string $phone): void
    {
        // Étape 2 : Insérer dans la table `Business__customers_private`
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
            ':firstname' => [$firstname, PDO::PARAM_STR],
            ':lastname' => [$lastname, PDO::PARAM_STR],
            ':birthday' => [$birthday, PDO::PARAM_STR],
            ':mail' => [$mail, PDO::PARAM_STR],
            ':phone' => [$phone, PDO::PARAM_STR],
            ':Id_Business__customers_private' => [$id, PDO::PARAM_INT]
        ];

        $result = DatabaseConnection::executeQuery($sql, $params);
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

    -- Ajout des champs de l'adresse par défaut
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
    AND bac.default_address = 1  -- Filtrer uniquement l'adresse par défaut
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
  )

 ";

        $params = [
            ':Id_Business__customers' => [$id_customers, PDO::PARAM_INT],
            ':userId1' => [$id_user, PDO::PARAM_INT],
            ':userId' => [$id_user, PDO::PARAM_INT]
        ];
        $result = DatabaseConnection::executeQuery($sql, $params, 'fetch');
        return $result ?: [];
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
        ORDER BY is_default DESC, ba.city ASC;

    ";

        $params = [
            ':Id_Business__customers' => [$id_customers, PDO::PARAM_INT],
            ':userId1' => [$id_user, PDO::PARAM_INT],
            ':userId' => [$id_user, PDO::PARAM_INT]
        ];
        $result = DatabaseConnection::executeQuery($sql, $params, 'fetchAll');
        return $result;
    }

    public static function checkExistingCustomerAddress(string $country, string $city, int $cp, string $address, string $additional_address, int $id_customers)
    {
        $sql = "SELECT 
          CASE 
              -- Vérifie si l'adresse est déjà liée au client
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
              
              -- Vérifie si l'adresse existe mais n'est pas liée à un client
              WHEN EXISTS (
                  SELECT 1 
                  FROM Business__address ba
                  LEFT JOIN Business__address_customers bac 
                      ON ba.Id_Business__address = bac.Id_Business__address
                  WHERE ba.country = :country
                    AND ba.city = :city
                    AND ba.address = :address
                    AND ((ba.additional_address IS NULL OR ba.additional_address = '') AND (:additional_address3 IS NULL OR :additional_address4 = '') OR ba.additional_address = :additional_address5)
                    AND ba.cp = :cp
              ) THEN 1
  
              -- Si l'adresse n'existe pas du tout
              ELSE 0
          END AS address_status;
      ";

        $params = [
            ':country' => [$country, PDO::PARAM_STR],
            ':city' => [$city, PDO::PARAM_STR],
            ':address' => [$address, PDO::PARAM_STR],
            ':additional_address' => [$additional_address, PDO::PARAM_STR],
            ':additional_address1' => [$additional_address, PDO::PARAM_STR],
            ':additional_address2' => [$additional_address, PDO::PARAM_STR],
            ':additional_address3' => [$additional_address, PDO::PARAM_STR],
            ':additional_address4' => [$additional_address, PDO::PARAM_STR],
            ':additional_address5' => [$additional_address, PDO::PARAM_STR],
            ':cp' => [$cp, PDO::PARAM_INT],


            ':country1' => [$country, PDO::PARAM_STR],
            ':city1' => [$city, PDO::PARAM_STR],
            ':address1' => [$address, PDO::PARAM_STR],
            ':cp1' => [$cp, PDO::PARAM_INT],
            ':Id_Business__customers' => [$id_customers, PDO::PARAM_INT]
        ];

        // Exécution de la requête et récupération du résultat
        $result = DatabaseConnection::executeQuery($sql, $params, 'fetch');

        // Si la requête a retourné un résultat, renvoyer le statut de l'adresse
        if ($result && isset($result['address_status'])) {
            return (int) $result['address_status'];  // Retourner un entier (0, 1 ou 2)
        }

        return 0; // Retourner 0 si l'adresse n'existe pas
    }



    public static function createAddress(string $country, string $city, int $cp, string $address, string $additional_address = "")
    {
        // SQL pour insérer une nouvelle adresse
        $sql = "INSERT INTO Business__address (country, city, cp, address, additional_address)
    VALUES (:country, :city, :cp, :address, :additional_address);
    ";

        // Paramètres pour l'insertion
        $params = [
            ':country' => [$country, PDO::PARAM_STR],
            ':city' => [$city, PDO::PARAM_STR],
            ':cp' => [$cp, PDO::PARAM_INT],
            ':address' => [$address, PDO::PARAM_STR],
            ':additional_address' => [$additional_address, PDO::PARAM_STR]
        ];

        // Exécution de la requête d'insertion
        $result = DatabaseConnection::executeQuery($sql, $params);

        // Retourner l'ID de l'adresse insérée si l'insertion a réussi
        if ($result) {
            return DatabaseConnection::getLastInsertId();
        }

        // Retourner false si l'insertion échoue
        return false;
    }

    public static function linkAddressToCustomer(int $addressId, int $customerId, bool $is_default = false)
    {
        // Si l'adresse doit être par défaut, d'abord mettre à jour toutes les autres adresses pour ce client
        if ($is_default == true) {
            // SQL pour réinitialiser toutes les autres adresses du client à non par défaut
            $sqlUpdateDefault = "UPDATE Business__address_customers
        SET default_address = 0
        WHERE Id_Business__customers = :customerId;
        ";

            // Paramètres pour mettre à jour le champ default_address
            $paramsUpdateDefault = [
                ':customerId' => [$customerId, PDO::PARAM_INT]
            ];

            // Exécution de la mise à jour
            $resultUpdate = DatabaseConnection::executeQuery($sqlUpdateDefault, $paramsUpdateDefault);
            $is_default = 1;
        } else {
            $is_default = 0;
        }


        $slqRemoveOldLink = "DELETE FROM `Business__address_customers` WHERE `Id_Business__customers`= :customerId AND `Id_Business__address` = :addressId";
        $paramsRemoveOldLink = [
            ':addressId' => [$addressId, PDO::PARAM_INT],
            ':customerId' => [$customerId, PDO::PARAM_INT]
        ];
        DatabaseConnection::executeQuery($slqRemoveOldLink, $paramsRemoveOldLink);
        // SQL pour lier l'adresse au client dans la table de liaison avec le champ default_address
        $sqlInsertLink = "INSERT INTO Business__address_customers (Id_Business__address, Id_Business__customers, default_address)
    VALUES (:addressId, :customerId, :defaultAddress);
    ";


        // Paramètres pour l'insertion
        $paramsInsertLink = [
            ':addressId' => [$addressId, PDO::PARAM_INT],
            ':customerId' => [$customerId, PDO::PARAM_INT],
            ':defaultAddress' => [$is_default, PDO::PARAM_INT]
        ];

        // Exécution de la requête d'insertion
        $resultInsert = DatabaseConnection::executeQuery($sqlInsertLink, $paramsInsertLink);

        // Retourner true si la liaison a réussi, sinon false
        return $resultInsert ? true : false;
    }
    public static function getAddressId(string $country, string $city, int $cp, string $address, string $additional_address): ?int
    {
        $sql = "SELECT Id_Business__address
    FROM Business__address
    WHERE country = :country
      AND city = :city
      AND cp = :cp
      AND address = :address
      AND (((additional_address IS NULL OR additional_address = '') AND (:additional_address IS NULL OR :additional_address1 = '')) OR additional_address = :additional_address2);
    ";

        $params = [
            ':country' => [$country, PDO::PARAM_STR],
            ':city' => [$city, PDO::PARAM_STR],
            ':cp' => [$cp, PDO::PARAM_INT],
            ':address' => [$address, PDO::PARAM_STR],
            ':additional_address' => [$additional_address, PDO::PARAM_STR],
            ':additional_address1' => [$additional_address, PDO::PARAM_STR],
            ':additional_address2' => [$additional_address, PDO::PARAM_STR]
        ];

        $result = DatabaseConnection::executeQuery($sql, $params, 'fetch');

        if ($result === false) {
            // Aucun résultat trouvé, retourner null
            return null;
        }
        // Vérifie si le champ Id_Business__address existe dans le résultat et le retourne
        if (isset($result['Id_Business__address'])) {
            return $result['Id_Business__address'];
        }

        // Si aucun résultat valide, retourne null
        return null;
    }



    public static function checkAddressLinkedClients(int $addressId, int $id_customer)
    {
        // SQL pour compter le nombre de clients liés à cette adresse
        $sql = "SELECT COUNT(*) AS client_count FROM Business__address_customers WHERE Id_Business__address = :address_id AND Id_Business__customers != :id_customer ";

        $params = [
            ':address_id' => [$addressId, PDO::PARAM_INT],
            ':id_customer' => [$id_customer, PDO::PARAM_INT],
        ];

        // Exécution de la requête
        $result = DatabaseConnection::executeQuery($sql, $params, 'fetch');

        // Vérification du résultat
        if ($result && isset($result['client_count'])) {
            return $result['client_count'];
        }

        // En cas d'erreur, on retourne 0 par défaut
        return 0;
    }


    public static function unlinkCustomerAddress(int $id_customer, int $id_address)
    {
        // SQL pour compter le nombre de clients liés à cette adresse
        $sql = "DELETE FROM Business__address_customers WHERE Id_Business__address = :address_id AND Id_Business__customers = :id_customer ";

        $params = [
            ':address_id' => [$id_address, PDO::PARAM_INT],
            ':id_customer' => [$id_customer, PDO::PARAM_INT],
        ];
        // Exécution de la requête
        $result = DatabaseConnection::executeQuery($sql, $params,);
    }

    public static function removeAddress(int $id_address)
    {
        // SQL pour compter le nombre de clients liés à cette adresse
        $sql = "DELETE FROM Business__address WHERE Id_Business__address = :address_id ";

        $params = [
            ':address_id' => [$id_address, PDO::PARAM_INT],
        ];
        // Exécution de la requête
        $result = DatabaseConnection::executeQuery($sql, $params,);
    }

    public static function getMemberListCustomerDetail_pro(int $id_customer)
    {
        $sql = "SELECT 
              bcc.Id_Business__customers_pro_contact AS id_contact,
              bcc.firstname AS prenom,
              bcc.lastname AS nom,
              bcc.mail AS email,
              bcc.phone AS telephone,
              bprop.percent_action AS percent_action
            FROM Business__customers_pro_contact AS bcc
            INNER JOIN Business__customers_pro_contact_info AS bcpc 
              ON bcc.Id_Business__customers_pro_contact = bcpc.Id_Business__customers_pro_contact
            INNER JOIN Business__customers_pro AS bcp 
              ON bcpc.Id_Business__customers_pro = bcp.Id_Business__customers_pro
            LEFT JOIN Business__customers_property AS bprop
              ON bprop.Id_Business__customers_pro = bcp.Id_Business__customers_pro
             AND bprop.Id_Business__customers_pro_contact = bcc.Id_Business__customers_pro_contact
            WHERE bcp.Id_Business__customers = :Id_Business__customers;";

        $params = [
            ':Id_Business__customers' => [$id_customer, PDO::PARAM_INT]
        ];
        $result = DatabaseConnection::executeQuery($sql, $params);
        return $result;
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


    public static function searchMemberCustomer(String $dataSearch, Int $id_customer)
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
  ( bcc.firstname like :dataSearch or  bcc.lastname like :dataSearch1 or bcc.mail like :dataSearch2 or bcc.phone = :dataSearch3)
  ;";

        $params = [
            ':dataSearch' => ["%$dataSearch%", PDO::PARAM_STR],
            ':dataSearch1' => ["%$dataSearch%", PDO::PARAM_STR],
            ':dataSearch2' => ["%$dataSearch%", PDO::PARAM_STR],
            ':dataSearch3' => [$intDataSearch, PDO::PARAM_INT],
            ':Id_Business__customers' => [$id_customer, PDO::PARAM_INT]
        ];
        $result = DatabaseConnection::executeQuery($sql, $params);

        return $result;
    }

    public static function createMember(array $memberData)
    {
        // SQL pour insérer un nouveau membre
        $sql = "INSERT INTO Business__customers_pro_contact (firstname, lastname, mail, phone) 
            VALUES (:firstname, :lastname, :mail, :phone)";

        $params = [
            ':firstname' => [$memberData['firstname'], PDO::PARAM_STR],
            ':lastname' => [$memberData['lastname'], PDO::PARAM_STR],
            ':mail' => [$memberData['mail'], PDO::PARAM_STR],
            ':phone' => [$memberData['phone'], PDO::PARAM_STR],
        ];

        // Exécution de la requête
        $result = DatabaseConnection::executeQuery($sql, $params);
        return $result;
    }
    public static function isMemberLinkedToService(int $memberId)
    {
        // SQL pour vérifier si un membre est lié à un customer pro et un service
        $sql = "SELECT COUNT(*) FROM Business__service_customers_pro 
            WHERE Id_Business__customers_pro_contact = :member_id";

        $params = [
            ':member_id' => [$memberId, PDO::PARAM_INT],
        ];

        // Exécution de la requête
        $result = DatabaseConnection::executeQuery($sql, $params);
        return $result[0]['COUNT(*)'] > 0;
    }

    public static function unlinkMemberFromService(int $memberId, int $serviceId)
    {
        // SQL pour supprimer la relation entre un membre et un service
        $sql = "DELETE FROM Business__service_customers_pro 
            WHERE Id_Business__customers_pro_contact = :member_id 
            AND Id_service_pro = :service_id";

        $params = [
            ':member_id' => [$memberId, PDO::PARAM_INT],
            ':service_id' => [$serviceId, PDO::PARAM_INT],
        ];

        // Exécution de la requête
        $result = DatabaseConnection::executeQuery($sql, $params);
        return $result;
    }

    public static function linkServiceToMember(int $memberId, int $serviceId)
    {
        // SQL pour lier un service à un membre
        $sql = "INSERT INTO Business__service_customers_pro (Id_Business__customers_pro_contact, Id_service_pro) 
            VALUES (:member_id, :service_id)";

        $params = [
            ':member_id' => [$memberId, PDO::PARAM_INT],
            ':service_id' => [$serviceId, PDO::PARAM_INT],
        ];

        // Exécution de la requête
        $result = DatabaseConnection::executeQuery($sql, $params);
        return $result;
    }

    public static function addServiceToCompany(int $companyId, array $serviceData)
    {
        // SQL pour ajouter un service à une entreprise
        $sql = "INSERT INTO Business__service_pro (name, phone, mail, Id_Business__customers_pro) 
            VALUES (:name, :phone, :mail, :company_id)";

        $params = [
            ':name' => [$serviceData['name'], PDO::PARAM_STR],
            ':phone' => [$serviceData['phone'], PDO::PARAM_STR],
            ':mail' => [$serviceData['mail'], PDO::PARAM_STR],
            ':company_id' => [$companyId, PDO::PARAM_INT],
        ];

        // Exécution de la requête
        $result = DatabaseConnection::executeQuery($sql, $params);
        return $result;
    }

    public static function updateServiceInfo(int $serviceId, array $serviceData)
    {
        // SQL pour mettre à jour les informations d'un service
        $sql = "UPDATE Business__service_pro 
            SET name = :name, phone = :phone, mail = :mail 
            WHERE Id_service_pro = :service_id";

        $params = [
            ':name' => [$serviceData['name'], PDO::PARAM_STR],
            ':phone' => [$serviceData['phone'], PDO::PARAM_STR],
            ':mail' => [$serviceData['mail'], PDO::PARAM_STR],
            ':service_id' => [$serviceId, PDO::PARAM_INT],
        ];

        // Exécution de la requête
        $result = DatabaseConnection::executeQuery($sql, $params);
        return $result;
    }

    public static function removeMember(int $memberId)
    {
        // SQL pour supprimer un membre
        $sql = "DELETE FROM Business__customers_pro_contact 
            WHERE Id_Business__customers_pro_contact = :member_id";

        $params = [
            ':member_id' => [$memberId, PDO::PARAM_INT],
        ];

        // Exécution de la requête
        $result = DatabaseConnection::executeQuery($sql, $params);
        return $result;
    }
    public static function addContactToCustomerPro(int $customerProId, array $contactData)
    {
        // SQL pour ajouter un contact à un Business__customers_pro
        $sql = "INSERT INTO Business__customers_pro_contact (firstname, lastname, mail, phone) 
            VALUES (:firstname, :lastname, :mail, :phone)";

        $params = [
            ':firstname' => [$contactData['firstname'], PDO::PARAM_STR],
            ':lastname' => [$contactData['lastname'], PDO::PARAM_STR],
            ':mail' => [$contactData['mail'], PDO::PARAM_STR],
            ':phone' => [$contactData['phone'], PDO::PARAM_STR],
        ];

        // Exécution de la requête
        $result = DatabaseConnection::executeQuery($sql, $params);

        // Récupérer l'ID du contact inséré
        $contactId = DatabaseConnection::getLastInsertId();

        // Lier le contact à l'entreprise
        $sqlLink = "INSERT INTO Business__customers_property (Id_Business__customers_pro, Id_Business__customers_pro_contact) 
                VALUES (:customer_pro_id, :contact_id)";
        $paramsLink = [
            ':customer_pro_id' => [$customerProId, PDO::PARAM_INT],
            ':contact_id' => [$contactId, PDO::PARAM_INT],
        ];

        // Exécution de la liaison
        $resultLink = DatabaseConnection::executeQuery($sqlLink, $paramsLink);

        return $result && $resultLink;
    }


    public static function removeContactFromCustomerPro(int $customerProId, int $contactId)
    {
        // SQL pour supprimer le lien entre le contact et Business__customers_pro
        $sql = "DELETE FROM Business__customers_property 
            WHERE Id_Business__customers_pro = :customer_pro_id 
            AND Id_Business__customers_pro_contact = :contact_id";

        $params = [
            ':customer_pro_id' => [$customerProId, PDO::PARAM_INT],
            ':contact_id' => [$contactId, PDO::PARAM_INT],
        ];

        // Exécution de la requête
        $result = DatabaseConnection::executeQuery($sql, $params);

        // Supprimer le contact de la table Business__customers_pro_contact
        $sqlDelete = "DELETE FROM Business__customers_pro_contact 
                  WHERE Id_Business__customers_pro_contact = :contact_id";
        $resultDelete = DatabaseConnection::executeQuery($sqlDelete, $params);

        return $result && $resultDelete;
    }
    public static function isContactLinkedToCustomerPro(int $customerProId, int $contactId)
    {
        // SQL pour vérifier si un contact est lié à un Business__customers_pro
        $sql = "SELECT COUNT(*) FROM Business__customers_property 
            WHERE Id_Business__customers_pro = :customer_pro_id 
            AND Id_Business__customers_pro_contact = :contact_id";

        $params = [
            ':customer_pro_id' => [$customerProId, PDO::PARAM_INT],
            ':contact_id' => [$contactId, PDO::PARAM_INT],
        ];

        // Exécution de la requête
        $result = DatabaseConnection::executeQuery($sql, $params);
        return $result[0]['COUNT(*)'] > 0;
    }
    public static function linkServiceToContact(int $contactId, int $serviceId)
    {
        // SQL pour associer un service à un contact
        $sql = "INSERT INTO Business__service_customers_pro (Id_Business__customers_pro_contact, Id_service_pro) 
            VALUES (:contact_id, :service_id)";

        $params = [
            ':contact_id' => [$contactId, PDO::PARAM_INT],
            ':service_id' => [$serviceId, PDO::PARAM_INT],
        ];

        // Exécution de la requête
        $result = DatabaseConnection::executeQuery($sql, $params);
        return $result;
    }

    public static function unlinkServiceFromContact(int $contactId, int $serviceId)
    {
        // SQL pour retirer le lien entre le service et le contact
        $sql = "DELETE FROM Business__service_customers_pro 
            WHERE Id_Business__customers_pro_contact = :contact_id 
            AND Id_service_pro = :service_id";

        $params = [
            ':contact_id' => [$contactId, PDO::PARAM_INT],
            ':service_id' => [$serviceId, PDO::PARAM_INT],
        ];

        // Exécution de la requête
        $result = DatabaseConnection::executeQuery($sql, $params);
        return $result;
    }

    public static function updateServiceForContact(int $contactId, int $serviceId, array $serviceData)
    {
        // SQL pour mettre à jour les informations du service
        $sql = "UPDATE Business__service_pro 
            SET name = :name, phone = :phone, mail = :mail 
            WHERE Id_service_pro = :service_id AND Id_service_pro IN 
            (SELECT Id_service_pro FROM Business__service_customers_pro 
            WHERE Id_Business__customers_pro_contact = :contact_id)";

        $params = [
            ':name' => [$serviceData['name'], PDO::PARAM_STR],
            ':phone' => [$serviceData['phone'], PDO::PARAM_STR],
            ':mail' => [$serviceData['mail'], PDO::PARAM_STR],
            ':service_id' => [$serviceId, PDO::PARAM_INT],
            ':contact_id' => [$contactId, PDO::PARAM_INT],
        ];

        // Exécution de la requête
        $result = DatabaseConnection::executeQuery($sql, $params);
        return $result;
    }
    public static function getServicesForContact(int $contactId)
    {
        // SQL pour lister tous les services associés à un contact
        $sql = "SELECT s.name, s.phone, s.mail 
            FROM Business__service_pro s 
            JOIN Business__service_customers_pro sc ON s.Id_service_pro = sc.Id_service_pro 
            WHERE sc.Id_Business__customers_pro_contact = :contact_id";

        $params = [
            ':contact_id' => [$contactId, PDO::PARAM_INT],
        ];

        // Exécution de la requête
        $result = DatabaseConnection::executeQuery($sql, $params);
        return $result;
    }

    public static function getContactsForCustomerPro(int $customerProId)
    {
        // SQL pour lister tous les contacts associés à un Business__customers_pro
        $sql = "SELECT c.firstname, c.lastname, c.mail, c.phone 
            FROM Business__customers_pro_contact c 
            JOIN Business__customers_property cp ON c.Id_Business__customers_pro_contact = cp.Id_Business__customers_pro_contact 
            WHERE cp.Id_Business__customers_pro = :customer_pro_id";

        $params = [
            ':customer_pro_id' => [$customerProId, PDO::PARAM_INT],
        ];

        // Exécution de la requête
        $result = DatabaseConnection::executeQuery($sql, $params);
        return $result;
    }
    public static function removeAllServicesForContact(int $contactId)
    {
        // SQL pour supprimer tous les services associés à un contact
        $sql = "DELETE FROM Business__service_customers_pro 
            WHERE Id_Business__customers_pro_contact = :contact_id";

        $params = [
            ':contact_id' => [$contactId, PDO::PARAM_INT],
        ];

        // Exécution de la requête
        $result = DatabaseConnection::executeQuery($sql, $params);
        return $result;
    }


    public static function getProjectListCustomerDetail_pro(Int $id_customer): array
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
  WHERE p.Id_Business__customers =  :id_customer 
    GROUP BY 
    p.Id_Business__project,
    p.date_creation,
    p.status,
    p.Id_Business__customers;
";
        $params = [
            ':id_customer' => [$id_customer, PDO::PARAM_INT],
        ];
        $result = DatabaseConnection::executeQuery($sql, $params, "fetchAll");
        return $result;
    }

    public static function getListServiceProCustomers_pro(Int $id_customer)
    {
        $sql = "SELECT 
  Id_service_pro,
  name
  FROM Business__service_pro
  WHERE
  Id_Business__customers_pro = :id_customer
  ";
        $params = [
            ':id_customer' => [$id_customer, PDO::PARAM_INT],
        ];
        $result = DatabaseConnection::executeQuery($sql, $params);

        return $result;
    }
    public static function AddMemberCustomerDetail_pro($dataJson)
    {
        $contactId = 0;
        // 1. Vérifier si un contact existe déjà par l'email
        $sqlCheck = "SELECT Id_Business__customers_pro_contact 
                 FROM Business__customers_pro_contact 
                 WHERE mail = :mail
                 LIMIT 1";

        $paramsCheck = [
            ':mail' => [$dataJson['email'], PDO::PARAM_STR],
        ];

        $existingContact = DatabaseConnection::executeQuery($sqlCheck, $paramsCheck);
        if ($existingContact[0]['Id_Business__customers_pro_contact']) {
            // Le contact existe déjà, on récupère son ID
            $contactId = $existingContact[0]['Id_Business__customers_pro_contact'];
        } else {
            // 2. Insérer le nouveau contact
            $sqlInsertContact = "INSERT INTO Business__customers_pro_contact (
                                firstname,
                                lastname,
                                mail,
                                phone
                             ) VALUES (
                                :firstname,
                                :lastname,
                                :mail,
                                :phone
                             )";

            $paramsInsert = [
                ':firstname' => [$dataJson['first_name'], PDO::PARAM_STR],
                ':lastname'  => [$dataJson['last_name'], PDO::PARAM_STR],
                ':mail'      => [$dataJson['email'], PDO::PARAM_STR],
                ':phone'     => [$dataJson['phone'], PDO::PARAM_INT],
            ];

            $insertResult = DatabaseConnection::executeQuery($sqlInsertContact, $paramsInsert);
            // Récupérer l'ID du dernier insert
            $contactId = DatabaseConnection::getLastInsertId();
        }
        // 3. Lier le contact au service pro
        $sqlLinkService = "INSERT INTO Business__service_customers_pro (
                          Id_Business__customers_pro_contact,
                          Id_service_pro
                       ) VALUES (
                          :contact_id,
                          :service_pro_id
                       )";

        $paramsService = [
            ':contact_id'     => [$contactId, PDO::PARAM_INT],
            ':service_pro_id' => [$dataJson['service'], PDO::PARAM_INT],
        ];

        $linkServiceResult = DatabaseConnection::executeQuery($sqlLinkService, $paramsService);

        // 4. Lier le contact au customer pro
        $sqlLinkCustomerPro = "INSERT INTO Business__customers_pro_contact_info (
                              Id_Business__customers_pro,
                              Id_Business__customers_pro_contact
                           ) VALUES (
                              :customer_pro_id,
                              :contact_id
                           )";

        $paramsCustomerPro = [
            ':customer_pro_id' => [$dataJson['id_customer_pro'], PDO::PARAM_INT],
            ':contact_id'      => [$contactId, PDO::PARAM_INT],
        ];

        $linkCustomerProResult = DatabaseConnection::executeQuery($sqlLinkCustomerPro, $paramsCustomerPro);

        // Retourner le succès global
        return $linkServiceResult && $linkCustomerProResult;
    }
    /**
     * Supprimer le lien entre un customer pro et un contact
     */
    public static function unlinkCustomerProContact(int $customerProId, int $contactId)
    {
        $sql = "DELETE FROM Business__customers_pro_contact_info
                WHERE Id_Business__customers_pro = :customer_pro_id
                AND Id_Business__customers_pro_contact = :contact_id";

        $params = [
            ':customer_pro_id' => [$customerProId, PDO::PARAM_INT],
            ':contact_id'      => [$contactId, PDO::PARAM_INT]
        ];
        $result = DatabaseConnection::executeQuery($sql, $params);
        return $result;
    }

    /**
     * Compter le nombre de liens restants pour un contact
     */
    public static function countLinksForContact(int $contactId)
    {
        $sql = "SELECT COUNT(*) as link_count
                FROM Business__customers_pro_contact_info
                WHERE Id_Business__customers_pro_contact = :contact_id";

        $params = [
            ':contact_id' => [$contactId, PDO::PARAM_INT],
        ];

        return DatabaseConnection::executeQuery($sql, $params);
    }

    /**
     * Supprimer un contact s'il n'est plus lié à aucun customer pro
     */
    public static function deleteCustomerProContact(int $contactId)
    {
        $sql = "DELETE FROM Business__customers_pro_contact
                WHERE Id_Business__customers_pro_contact = :contact_id";

        $params = [
            ':contact_id' => [$contactId, PDO::PARAM_INT],
        ];

        return DatabaseConnection::executeQuery($sql, $params);
    }


    public static function unlinkCustomerProAddress(int $customerProId, int $addressId)
    {
        $sql = "DELETE FROM Business__address_customers 
              WHERE Id_Business__customers = :customer_pro_id 
              AND Id_Business__address = :address_id";

        $params = [
            ':customer_pro_id' => [$customerProId, PDO::PARAM_INT],
            ':address_id' => [$addressId, PDO::PARAM_INT],
        ];

        return DatabaseConnection::executeQuery($sql, $params);
    }


    public static function countLinksForAddress(int $addressId)
    {
        $sql = "SELECT COUNT(*) AS link_count
            FROM Business__address_customers
            WHERE Id_Business__address = :address_id";

        $params = [
            ':address_id' => [$addressId, PDO::PARAM_INT],
        ];

        return DatabaseConnection::executeQuery($sql, $params, 'fetch');
    }
    public static function deleteCustomerProAddress(int $addressId)
    {
        $sql = "DELETE FROM Business__address 
            WHERE Id_Business__address = :address_id";

        $params = [
            ':address_id' => [$addressId, PDO::PARAM_INT],
        ];

        return DatabaseConnection::executeQuery($sql, $params);
    }

    public static function unlinkProjectFromCustomer(int $projectId)
    {
        $sql = "UPDATE Business__project 
            SET Id_Business__customers = NULL 
            WHERE Id_Business__project = :project_id";

        $params = [
            ':project_id' => [$projectId, PDO::PARAM_INT],
        ];

        $result = DatabaseConnection::executeQuery($sql, $params);
        return true;
    }


    public static function countProjectsForCustomerByProjectId(int $projectId): int
    {
        $sql = "SELECT Id_Business__customers FROM Business__project 
            WHERE Id_Business__project = :project_id";

        $params = [
            ':project_id' => [$projectId, PDO::PARAM_INT],
        ];

        $project = DatabaseConnection::executeQuery($sql, $params, 'fetch');
        if (!$project || empty($project['Id_Business__customers'])) {
            return 0;
        }

        $sqlCount = "SELECT COUNT(*) AS project_count 
                 FROM Business__project 
                 WHERE Id_Business__customers = :customer_id";

        $paramsCount = [
            ':customer_id' => [$project['Id_Business__customers'], PDO::PARAM_INT],
        ];

        $result = DatabaseConnection::executeQuery($sqlCount, $paramsCount, 'fetch');
        return (int)($result['project_count'] ?? 0);
    }


    public static function deleteOffersByProject(int $projectId)
    {
        $sql = "DELETE FROM Business__offer 
            WHERE Id_Business__project = :project_id";

        $params = [
            ':project_id' => [$projectId, PDO::PARAM_INT],
        ];

        return DatabaseConnection::executeQuery($sql, $params);
    }



    public static function getProductTiersByProject(int $projectId): array
    {
        $sql = "SELECT Id_Business__product_tier 
            FROM Business__project_product 
            WHERE Id_Business__project = :project_id";

        $params = [
            ':project_id' => [$projectId, PDO::PARAM_INT],
        ];

        return DatabaseConnection::executeQuery($sql, $params, 'fetchAll') ?? [];
    }


    public static function deleteProjectProducts(int $projectId)
    {
        $sql = "DELETE FROM Business__project_product 
            WHERE Id_Business__project = :project_id";

        $params = [
            ':project_id' => [$projectId, PDO::PARAM_INT],
        ];

        return DatabaseConnection::executeQuery($sql, $params);
    }


    public static function isProductTierStillUsed(int $productTierId): bool
    {
        // Vérification dans Business__project_product
        $sql1 = "SELECT COUNT(*) AS count_project 
             FROM Business__project_product 
             WHERE Id_Business__product_tier = :tier_id";

        $params = [
            ':tier_id' => [$productTierId, PDO::PARAM_INT],
        ];

        $count1 = DatabaseConnection::executeQuery($sql1, $params, 'fetch');

        // Vérification dans Business__product_offer
        $sql2 = "SELECT COUNT(*) AS count_offer 
             FROM Business__product_offer 
             WHERE Id_Business__product_tier = :tier_id";

        $count2 = DatabaseConnection::executeQuery($sql2, $params, 'fetch');

        return ($count1['count_project'] ?? 0) > 0 || ($count2['count_offer'] ?? 0) > 0;
    }


    public static function deleteProductTier(int $productTierId)
    {
        $sql = "DELETE FROM Business__product_tier 
            WHERE Id_Business__product_tier = :tier_id";

        $params = [
            ':tier_id' => [$productTierId, PDO::PARAM_INT],
        ];

        return DatabaseConnection::executeQuery($sql, $params);
    }




    public static function deleteProject(int $projectId)
    {
        $sql = "DELETE FROM Business__project 
            WHERE Id_Business__project = :project_id";

        $params = [
            ':project_id' => [$projectId, PDO::PARAM_INT],
        ];

        return DatabaseConnection::executeQuery($sql, $params);
    }

    /**
     * Met à jour le nom et/ou le statut d'un projet.
     */
    public static function updateProject(int $projectId, ?string $name, ?string $status): void
    {
        $sets   = [];
        $params = [':project_id' => [$projectId, PDO::PARAM_INT]];

        if ($name !== null) {
            $sets[]             = 'name = :name';
            $params[':name']    = [$name, PDO::PARAM_STR];
        }
        if ($status !== null) {
            $sets[]             = 'status = :status';
            $params[':status']  = [$status, PDO::PARAM_STR];
        }

        if (empty($sets)) return;

        $sql = "UPDATE Business__project SET " . implode(', ', $sets)
            . " WHERE Id_Business__project = :project_id";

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

        $params = [
            ':customer_id'    => [$customerId, PDO::PARAM_INT],
            ':date_creation'  => [$dateCreation, PDO::PARAM_STR],
            ':name'         => [$name, PDO::PARAM_STR],
        ];

        $result = DatabaseConnection::executeQuery($sql, $params, 'fetch');

        return $result['Id_Business__project'] ?? null;
    }

    public static function createProject($customerId, $dateCreation, $name)
    {
        $sql = "INSERT INTO Business__project (Id_Business__customers, date_creation, name, status)
            VALUES (:customer_id, :date_creation, :name, 1)";

        $params = [
            ':customer_id'    => [$customerId, PDO::PARAM_INT],
            ':date_creation'  => [$dateCreation, PDO::PARAM_STR],
            ':name'         => [$name, PDO::PARAM_STR],
        ];

        $success = DatabaseConnection::executeQuery($sql, $params);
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
        ls.fullname;
    ";
        $params = [
            ':id_project' => [$id_project, PDO::PARAM_INT]
        ];

        return DatabaseConnection::executeQuery($sql, $params, "fetch");
    }





    public static function createProduct($name, $reference, $price_ht, $description, $vatId, $typeQtyId)
    {
        $sql = "INSERT INTO Business__product (
                name, reference, price_ht, descritption, Id_Business__vat, Id_Business__product_type_quantity
            ) VALUES (
                :name, :reference, :price_ht, :description, :vatId, :typeQtyId
            )";

        $params = [
            ':name' => [$name, PDO::PARAM_STR],
            ':reference' => [$reference, PDO::PARAM_STR],
            ':price_ht' => [$price_ht, PDO::PARAM_STR],
            ':description' => [$description, PDO::PARAM_STR],
            ':vatId' => [$vatId, PDO::PARAM_INT],
            ':typeQtyId' => [$typeQtyId, PDO::PARAM_INT],
        ];

        $success = DatabaseConnection::executeQuery($sql, $params);
        return $success ? DatabaseConnection::getLastInsertId() : null;
    }



    public static function createProductTier($productName, $price, $dateConstruction, $vatId, $constructorId, $typePropertyId, $typeId)
    {
        $sql = "INSERT INTO Business__product_tier (
                name, price, date_construction, Id_Business__vat, Id_Business__constructor, Id_Business_type_property , Id_Business__type 
            ) VALUES (
                :name, :price, :date_construction, :vat, :constructor, :type_property, :type
            )";

        $params = [
            ':name' => [$productName, PDO::PARAM_STR],
            ':price' => [$price, PDO::PARAM_STR],
            ':date_construction' => [$dateConstruction, PDO::PARAM_STR],
            ':vat' => [$vatId, PDO::PARAM_INT],
            ':constructor' => [$constructorId, PDO::PARAM_INT],
            ':type_property' => [$typePropertyId, PDO::PARAM_INT],
            ':type' => [$typeId, PDO::PARAM_INT],
        ];

        $success = DatabaseConnection::executeQuery($sql, $params);
        return $success ? DatabaseConnection::getLastInsertId() : null;
    }

    public static function linkProductTierToProject($projectId, $productTierId, $quantity)
    {
        $sql = "INSERT INTO Business__project_product (
                Id_Business__project, Id_Business__product_tier, quantity
            ) VALUES (
                :project, :tier, :quantity
            )";

        $params = [
            ':project' => [$projectId, PDO::PARAM_INT],
            ':tier' => [$productTierId, PDO::PARAM_INT],
            ':quantity' => [$quantity, PDO::PARAM_INT],
        ];

        return DatabaseConnection::executeQuery($sql, $params);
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
          ORDER BY pt.name ASC

    ";

        $params = [
            ':id_project' => [$id_project, \PDO::PARAM_INT]
        ];
        $result = DatabaseConnection::executeQuery($sql, $params, "fetchAll");
        return $result;
    }

    public static function RemoveLinkPoductTierProject($idProject, $id_produit)
    {
        $sql = "DELETE 
              FROM `Business__project_product` 
              WHERE `Id_Business__project` = :Id_Business__project 
              AND `Id_Business__product_tier` = :Id_Business__product_tier";

        $params = [
            ':Id_Business__project' => [$idProject, \PDO::PARAM_INT],
            ':Id_Business__product_tier' => [$id_produit, \PDO::PARAM_INT]
        ];

        $result = DatabaseConnection::executeQuery($sql, $params);
        return $result;
    }


    public static function RemoveProductTier($id_produit)
    {
        $sql = "DELETE 
                FROM `Business__product_tier` 
                WHERE `Id_Business__product_tier` = :Id_Business__product_tier 
      ";
        $params = [
            ':Id_Business__product_tier' => [$id_produit, \PDO::PARAM_INT]
        ];

        $result = DatabaseConnection::executeQuery($sql, $params);
        return $result;
    }

    public static function GetVATFullListForm()
    {
        $sql = "SELECT Id_Business__vat, name FROM `Business__vat`;";
        $result = DatabaseConnection::executeQuery($sql);
        return $result;
    }
    public static function GetConstrutorList()
    {
        $sql = "SELECT Id_Business__constructor, name,country FROM `Business__constructor`;";
        $result = DatabaseConnection::executeQuery($sql);
        return $result;
    }
    public static function GetTypeList()
    {
        $sql = "SELECT Id_Business__type,name FROM `Business__type`";
        $result = DatabaseConnection::executeQuery($sql);
        return $result;
    }

    public static function GetTypePropertyList()
    {
        $sql = "SELECT Id_Business_type_property,name FROM `Business__type_property` ";
        $result = DatabaseConnection::executeQuery($sql);
        return $result;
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
            cp.siren
    ";

        $params = [
            ':idProject' => [$idProject, \PDO::PARAM_INT],
        ];

        return DatabaseConnection::executeQuery($sql, $params, 'fetch');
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
            ':idProject' => [$idProject, \PDO::PARAM_INT]
        ];

        if ($idParentFolder != 0) {
            $sql .= " AND Id_Business__project_folder_parent = :idParent";
            $params[':idParent'] = [$idParentFolder, \PDO::PARAM_INT];
        } else {
            $sql .= " AND (Id_Business__project_folder_parent IS NULL or Id_Business__project_folder_parent = 0)";
        }

        $sql .= " ORDER BY name ASC";

        return DatabaseConnection::executeQuery($sql, $params, 'fetchAll');
    }



    public static function createProjectFolder(
        string $name,
        string $description,
        int $Id_Business__project,
        ?int $Id_Business__project_folder_parent = null // autoriser null
    ): array {
        $sql = "INSERT INTO Business__project_folder 
            (name, description, Id_Business__project, Id_Business__project_folder_parent)
            VALUES (:name, :description, :projectId, :Id_Business__project_folder_parent);
            ";

        $params = [
            ':name' => [$name, PDO::PARAM_STR],
            ':description' => [$description ?? null, PDO::PARAM_STR],
            ':projectId' => [$Id_Business__project, PDO::PARAM_INT],
            ':Id_Business__project_folder_parent' => [$Id_Business__project_folder_parent, PDO::PARAM_INT],
        ];
        echo $Id_Business__project_folder_parent;
        $success = DatabaseConnection::executeQuery($sql, $params);
        return ['success' => $success];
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
        ORDER BY f.date_creation DESC
    ";

        $params = [
            ':idProject' => [$id_project, PDO::PARAM_INT],
            ':idFolder'  => [$id_folder, PDO::PARAM_INT],
            ':idFolder1'  => [$id_folder, PDO::PARAM_INT],
            ':idFolder2'  => [$id_folder, PDO::PARAM_INT]
        ];

        $result = DatabaseConnection::executeQuery($sql, $params);
        return $result;
    }






    /**
     * Insère un fichier dans la table Business_project_file
     */
    public static function insertProjectFile(
        string $name,
        string $privateName,
        string $fileKey,
        ?int $idFolder = null
    ): int {
        $sql = "INSERT INTO Business__project_file
        (name, private_name, file_key, protect_level, Id_Business__project_folder, date_creation)
        VALUES (:name, :private_name, :file_key, 0, :folder, NOW())
    ";

        // Si pas de dossier, on insère NULL proprement
        $params = [
            ':name'         => [$name, \PDO::PARAM_STR],
            ':private_name' => [$privateName, \PDO::PARAM_STR],
            ':file_key'     => [$fileKey, \PDO::PARAM_STR],
            ':folder'       => [
                ($idFolder && $idFolder > 0) ? $idFolder : null,
                ($idFolder && $idFolder > 0) ? \PDO::PARAM_INT : \PDO::PARAM_NULL
            ]
        ];

        $success = DatabaseConnection::executeQuery($sql, $params);
        if (!$success) {
            return 0;
        }

        return (int) DatabaseConnection::getLastInsertId();
    }





    /*
     * Crée un lien entre un projet et un fichier dans Business_project_file_link
     */
    public static function linkProjectFileToProject(
        int $idProject,
        int $idFile
    ): bool {
        $sql = "INSERT INTO Business__project_file_link 
            (Id_Business__project, Id_Business__project_file)
            VALUES (:idProject, :idFile)";

        $params = [
            ':idProject' => [$idProject, \PDO::PARAM_INT],
            ':idFile'    => [$idFile, \PDO::PARAM_INT]
        ];

        return DatabaseConnection::executeQuery($sql, $params);
    }

    /**
     * Insère un fichier et le lie à un projet (fonction orchestratrice)
     */
    public static function insertProjectFileFull(
        string $name,
        string $privateName,
        string $fileKey,
        int $idProject,
        ?int $idFolder = null
    ): int {
        // Insère dans la table Business_project_file
        $fileId = self::insertProjectFile($name, $privateName, $fileKey, $idFolder);
        if ($fileId > 0) {
            // Lie le fichier au projet
            self::linkProjectFileToProject($idProject, $fileId);
        }

        return $fileId;
    }





    public static function getProjectFileById(int $idFile): ?array
    {
        $sql = "SELECT * FROM Business__project_file WHERE Id_Business__project_file = :id";
        $params = [':id' => [$idFile, PDO::PARAM_INT]];
        $res = DatabaseConnection::executeQuery($sql, $params);
        return $res ? $res[0] : null;
    }

    public static function getFilesDirectInFolder(int $folderId): array
    {
        $sql = "SELECT Id_Business__project_file, name, private_name
                FROM Business__project_file
                WHERE Id_Business__project_folder = :folderId";
        $result = DatabaseConnection::executeQuery($sql, [
            ':folderId' => [$folderId, PDO::PARAM_INT]
        ], 'fetchAll');
        return is_array($result) ? $result : [];
    }

    public static function deleteProjectFile(int $idFile): void
    {
        $sql1 = "DELETE FROM Business__project_file_link WHERE Id_Business__project_file = :id";
        $sql2 = "DELETE FROM Business__project_file WHERE Id_Business__project_file = :id";
        $params = [':id' => [$idFile, PDO::PARAM_INT]];
        DatabaseConnection::executeQuery($sql1, $params);
        DatabaseConnection::executeQuery($sql2, $params);
    }

    // Récupère les sous-dossiers d'un dossier
    public static function getSubFolders(int $folderId): array
    {
        $sql = "SELECT Id_Business__project_folder 
            FROM Business__project_folder 
            WHERE Id_Business__project_folder_parent = :folderId";
        $params = [':folderId' => [$folderId, \PDO::PARAM_INT]];

        $result = DatabaseConnection::executeQuery($sql, $params, 'fetchAll');

        // S'assurer que le retour est toujours un tableau
        if (!$result || !is_array($result)) {
            return [];
        }

        return $result;
    }


    // Supprime un dossier
    public static function deleteProjectFolder(int $folderId): void
    {
        $sql = "DELETE FROM Business__project_folder WHERE Id_Business__project_folder = :folderId";
        $params = [':folderId' => [$folderId, \PDO::PARAM_INT]];
        DatabaseConnection::executeQuery($sql, $params);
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

    public static function getCustomerProDataAddons(int $id_customer_pro): array
    {
        $sql = "SELECT Id_Business__customers_pro_data__addon, name, data_value, date_creation
            FROM Business__customers_pro_data_addon
            WHERE Id_Business__customers_pro = :id_pro
            ORDER BY name ASC";
        return DatabaseConnection::executeQuery($sql, [
            ':id_pro' => [$id_customer_pro, PDO::PARAM_INT],
        ], 'fetchAll') ?: [];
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
                    bclc.Id_compagny AS linked_company,
                    ba.Id_Business__address AS default_address_id,
                    ba.country AS default_country,
                    ba.city AS default_city,
                    ba.address AS default_address,
                    ba.additional_address AS default_additional_address,
                    ba.cp AS default_cp
                FROM Business__customers bc
                INNER JOIN Business__customers_private bcp
                    ON bc.Id_Business__customers = bcp.Id_Business__customers
                LEFT JOIN Business__cutomers_link_compagny bclc
                    ON bc.Id_Business__customers = bclc.Id_Business__customers
                LEFT JOIN Business__address_customers bac
                    ON bc.Id_Business__customers = bac.Id_Business__customers
                   AND bac.default_address = 1
                LEFT JOIN Business__address ba
                    ON bac.Id_Business__address = ba.Id_Business__address
                WHERE bc.Id_Business__customers = :id_customer
                  AND (
                      EXISTS (
                          SELECT 1 FROM Users__work uw
                          WHERE uw.Id_compagny = bclc.Id_compagny AND uw.Id_users = :userId1
                      )
                      OR EXISTS (
                          SELECT 1 FROM Users__compagnyUserGroup cug
                          INNER JOIN Users__userMember um ON um.Id_user_groupe = cug.Id_user_groupe
                          WHERE cug.Id_compagny = bclc.Id_compagny AND um.Id_users = :userId2
                      )
                  )
                LIMIT 1";

        $result = DatabaseConnection::executeQuery($sql, [
            ':id_customer' => [$id_customers, PDO::PARAM_INT],
            ':userId1'     => [$id_user, PDO::PARAM_INT],
            ':userId2'     => [$id_user, PDO::PARAM_INT],
        ], 'fetch');

        return is_array($result) ? $result : [];
    }

    public static function getCustomerIdentityForRelatedSearch(int $id_customer): array
    {
        $sql = "SELECT
                    bc.Id_Business__customers,
                    bcp.Id_Business__customers_private,
                    bcp.firstname,
                    bcp.lastname,
                    bcp.mail,
                    bccp.Id_Business__customers_pro,
                    bccp.name AS pro_name,
                    bccp.siren,
                    bccp.siret
                FROM Business__customers bc
                LEFT JOIN Business__customers_private bcp
                    ON bc.Id_Business__customers = bcp.Id_Business__customers
                LEFT JOIN Business__customers_pro bccp
                    ON bc.Id_Business__customers = bccp.Id_Business__customers
                WHERE bc.Id_Business__customers = :id_customer
                LIMIT 1";

        $result = DatabaseConnection::executeQuery($sql, [
            ':id_customer' => [$id_customer, PDO::PARAM_INT]
        ], 'fetch');

        return is_array($result) ? $result : [];
    }

    public static function getLocalCompaniesByPersonName(string $firstname, string $lastname): array
    {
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
                  AND LOWER(TRIM(cpc.lastname)) = LOWER(:lastname)";

        $firstToken = trim(explode(' ', $firstname)[0]);
        $result = DatabaseConnection::executeQuery($sql, [
            ':firstname' => [$firstToken . '%', PDO::PARAM_STR],
            ':lastname'  => [trim($lastname), PDO::PARAM_STR]
        ], 'fetchAll');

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

        // 1. Vérifier si un client particulier avec le même prénom + nom existe déjà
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
            // Mettre à jour l'année de naissance si elle était vide et qu'on la récupère de l'API
            if ($birthday !== '') {
                $sqlUpd = "UPDATE Business__customers_private
                   SET birthday = COALESCE(NULLIF(birthday, ''), :birthday)
                   WHERE Id_Business__customers = :id_cust";
                DatabaseConnection::executeQuery($sqlUpd, [
                    ':birthday' => [$birthday, PDO::PARAM_STR],
                    ':id_cust'  => [$customerId, PDO::PARAM_INT],
                ]);
            }
        } else {
            // 2. Créer le client particulier via la méthode existante
            self::CustomerSavePrivate($firstname, $lastname, $birthday, $mail, $phone, $compagnyChoice);
            $created = DatabaseConnection::executeQuery($sqlFind, [
                ':firstname' => [$firstname, PDO::PARAM_STR],
                ':lastname'  => [$lastname, PDO::PARAM_STR],
            ], 'fetch');
            $customerId = (int)($created['Id_Business__customers'] ?? 0);
        }

        // 3. S'assurer que le client particulier est bien lié à la compagnie active
        if ($customerId > 0 && $compagnyChoice !== 0) {
            $sqlCheckComp = "SELECT COUNT(*) AS cnt
                       FROM Business__cutomers_link_compagny
                       WHERE Id_Business__customers = :id_cust AND Id_compagny = :id_comp";
            $hasLink = DatabaseConnection::executeQuery($sqlCheckComp, [
                ':id_cust' => [$customerId, PDO::PARAM_INT],
                ':id_comp' => [$compagnyChoice, PDO::PARAM_INT],
            ], 'fetch');

            if (empty($hasLink['cnt'])) {
                $sqlLinkComp = "INSERT INTO Business__cutomers_link_compagny (Id_Business__customers, Id_compagny)
                        VALUES (:id_cust, :id_comp)";
                DatabaseConnection::executeQuery($sqlLinkComp, [
                    ':id_cust' => [$customerId, PDO::PARAM_INT],
                    ':id_comp' => [$compagnyChoice, PDO::PARAM_INT],
                ]);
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
            $sqlInsert = "INSERT INTO Business__customers_pro_contact (firstname, lastname, mail, phone)
                    VALUES (:firstname, :lastname, '', '')";
            DatabaseConnection::executeQuery($sqlInsert, [
                ':firstname' => [$firstname, PDO::PARAM_STR],
                ':lastname'  => [$lastname, PDO::PARAM_STR]
            ]);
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
                $sqlLink = "INSERT INTO Business__customers_pro_contact_info (Id_Business__customers_pro, Id_Business__customers_pro_contact)
                    VALUES (:id_pro, :id_contact)";
                DatabaseConnection::executeQuery($sqlLink, [
                    ':id_pro'     => [$id_customer_pro, PDO::PARAM_INT],
                    ':id_contact' => [$contactId, PDO::PARAM_INT]
                ]);
            }
        }

        // Créer / synchroniser également la fiche client particulier correspondante
        self::ensurePrivateCustomer($firstname, $lastname, $compagnyChoice, $birthday);

        return $contactId;
    }



    /**
     * Supprime en cascade un projet et toutes ses dépendances BDD (offres, produits,
     * liens fichiers, fichiers orphelins, dossiers), et retourne la liste des fichiers
     * physiques à supprimer du disque.
     */
    public static function deleteProjectCascade(int $projectId): array
    {
        $deletedPhysicalFiles = [];

        // 1. Détacher les éventuels sous-projets finaux référençant ce projet
        DatabaseConnection::executeQuery(
            "UPDATE Business__project SET Id_Business_project_final = NULL WHERE Id_Business_project_final = :project_id",
            [':project_id' => [$projectId, PDO::PARAM_INT]]
        );

        // 2. Supprimer les offres et leurs liaisons produits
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

        // 3. Nettoyer les liaisons produits du projet et supprimer les product_tier devenus orphelins
        $productTiers = self::getProductTiersByProject($projectId);
        self::deleteProjectProducts($projectId);
        foreach ($productTiers as $tier) {
            $tierId = (int)$tier['Id_Business__product_tier'];
            if (!self::isProductTierStillUsed($tierId)) {
                self::deleteProductTier($tierId);
            }
        }

        // 4. Récupérer les fichiers liés au projet (via link OU via les dossiers du projet)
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

        // 5. Détacher les relations parent-enfant des dossiers puis supprimer tous les dossiers du projet
        DatabaseConnection::executeQuery(
            "UPDATE Business__project_folder SET Id_Business__project_folder_parent = NULL WHERE Id_Business__project = :project_id",
            [':project_id' => [$projectId, PDO::PARAM_INT]]
        );
        DatabaseConnection::executeQuery(
            "DELETE FROM Business__project_folder WHERE Id_Business__project = :project_id",
            [':project_id' => [$projectId, PDO::PARAM_INT]]
        );

        // 6. Supprimer le projet lui-même
        $deletedProject = self::deleteProject($projectId);

        return [
            'success'        => (bool)$deletedProject,
            'physical_files' => $deletedPhysicalFiles,
        ];
    }

    public static function deleteCustomerCascade(int $idCustomer): array
    {
        $deletedPhysicalFiles = [];

        // 1. Récupérer et supprimer en cascade tous les projets liés au client
        $sqlProjects = "SELECT Id_Business__project FROM Business__project WHERE Id_Business__customers = :id_customer";
        $projects = DatabaseConnection::executeQuery($sqlProjects, [
            ':id_customer' => [$idCustomer, PDO::PARAM_INT]
        ], 'fetchAll') ?: [];

        foreach ($projects as $proj) {
            $projRes = self::deleteProjectCascade((int)$proj['Id_Business__project']);
            if (!empty($projRes['physical_files'])) {
                $deletedPhysicalFiles = array_merge($deletedPhysicalFiles, $projRes['physical_files']);
            }
        }

        // 2. Nettoyer les devis et factures liés au client (avant les adresses car invoice référence address)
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

        // 3. Nettoyer les fichiers et dossiers directement liés au client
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

        // 4. Nettoyer les adresses liées au client (et supprimer celles devenues orphelines)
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

        // 5. Si client professionnel : nettoyer propriété, addons, services, contacts et la fiche pro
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

            // Supprimer les addons de données (profil financier, etc.)
            DatabaseConnection::executeQuery(
                "DELETE FROM Business__customers_pro_data_addon WHERE Id_Business__customers_pro = :id_pro",
                [':id_pro' => [$idPro, PDO::PARAM_INT]]
            );

            // Supprimer les services pro et leurs liaisons contacts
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

            // Récupérer les contacts liés à ce client pro
            $contacts = DatabaseConnection::executeQuery(
                "SELECT Id_Business__customers_pro_contact FROM Business__customers_pro_contact_info WHERE Id_Business__customers_pro = :id_pro",
                [':id_pro' => [$idPro, PDO::PARAM_INT]],
                'fetchAll'
            ) ?: [];

            DatabaseConnection::executeQuery(
                "DELETE FROM Business__customers_pro_contact_info WHERE Id_Business__customers_pro = :id_pro",
                [':id_pro' => [$idPro, PDO::PARAM_INT]]
            );

            // Supprimer les contacts devenus orphelins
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

            // Supprimer l'entrée Business__customers_pro
            DatabaseConnection::executeQuery(
                "DELETE FROM Business__customers_pro WHERE Id_Business__customers_pro = :id_pro",
                [':id_pro' => [$idPro, PDO::PARAM_INT]]
            );
        }

        // 6. Si client particulier : supprimer l'entrée Business__customers_private (et ses liaisons contact éventuelles)
        $privateRow = DatabaseConnection::executeQuery(
            "SELECT firstname, lastname FROM Business__customers_private WHERE Id_Business__customers = :id_customer",
            [':id_customer' => [$idCustomer, PDO::PARAM_INT]],
            'fetch'
        );

        if (is_array($privateRow) && (!empty($privateRow['firstname']) || !empty($privateRow['lastname']))) {
            // Détacher les éventuels contacts pro homonymes liés aux entreprises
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

        // 7. Supprimer les liaisons avec les compagnies de l'utilisateur
        DatabaseConnection::executeQuery(
            "DELETE FROM Business__cutomers_link_compagny WHERE Id_Business__customers = :id_customer",
            [':id_customer' => [$idCustomer, PDO::PARAM_INT]]
        );

        // 8. Supprimer enfin l'enregistrement principal dans Business__customers
        $deletedMain = DatabaseConnection::executeQuery(
            "DELETE FROM Business__customers WHERE Id_Business__customers = :id_customer",
            [':id_customer' => [$idCustomer, PDO::PARAM_INT]]
        );

        return [
            'success'        => (bool)$deletedMain,
            'physical_files' => array_values(array_unique($deletedPhysicalFiles))
        ];
    }
}