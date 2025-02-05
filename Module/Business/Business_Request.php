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

  public static function CustomerSavePro(string $name, string $vat_number, string $siret, string $siren, int $Id_Business__customers_pro_type, int $compagnyChoice = 0): void
  {
    $sql = "INSERT INTO `Business__customers` (`creation_date`) VALUES (NOW());";
    $result = DatabaseConnection::executeQuery($sql);

    $id = DatabaseConnection::getLastInsertId();
    $sql = "INSERT INTO `Business__customers_pro` (`name`, `vat_number`, `siret`, `siren`, `Id_Business__customers_pro_type`, `Id_Business__customers`) VALUES (:name, :vat_number, :siret, :siren, :Id_Business__customers_pro_type, :Id_Business__customers)";
    $params = [
      ':name' => [$name, PDO::PARAM_INT],
      ':vat_number' => [$vat_number, PDO::PARAM_INT],
      ':siret' => [$siret, PDO::PARAM_INT],
      ':siren' => [$siren, PDO::PARAM_INT],
      ':Id_Business__customers_pro_type' => [$Id_Business__customers_pro_type, PDO::PARAM_INT],
      ':Id_Business__customers' => [$id, PDO::PARAM_INT]
    ];


    $result = DatabaseConnection::executeQuery($sql, $params);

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



  public static function CustomerEditPro(INT $id, String $name, string $vat_number, string $siret, string $siren, int $Id_Business__customers_pro_type): void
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
      ':name' => [$name, PDO::PARAM_INT],
      ':vat_number' => [$vat_number, PDO::PARAM_INT],
      ':siret' => [$siret, PDO::PARAM_INT],
      ':siren' => [$siren, PDO::PARAM_INT],
      ':Id_Business__customers_pro_type' => [$Id_Business__customers_pro_type, PDO::PARAM_INT],
      ':Id_Business__customers_pro' => [$id, PDO::PARAM_INT]
    ];


    $result = DatabaseConnection::executeQuery($sql, $params);
  }

  public static function CustomerEditPrivate(Int $id, string $firstname, string $lastname, string $birthday, string $mail, string $phone): void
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

  public static function getInfoCustomerDetail_pro(Int $id_customers, Int $id_user): array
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
    return $result;
  }

  public static function getAdresseListCustomerDetail_pro(Int $id_customers, Int $id_user): array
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

  public static function checkExistingCustomerAddress(String $country, String $city, Int $cp, String $address, String $additional_address, Int $id_customers)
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
  
  
  
  public static function createAddress(String $country, String $city, Int $cp, String $address, String $additional_address="") {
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

public static function linkAddressToCustomer(Int $addressId, Int $customerId, Bool $is_default = false)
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
    }else{
      $is_default = 0;
    }


    $slqRemoveOldLink ="DELETE FROM `Business__address_customers` WHERE `Id_Business__customers`= :customerId AND `Id_Business__address` = :addressId";
    $paramsRemoveOldLink= [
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
        ':defaultAddress' => [$is_default , PDO::PARAM_INT]
    ];

    // Exécution de la requête d'insertion
    $resultInsert = DatabaseConnection::executeQuery($sqlInsertLink, $paramsInsertLink);

    // Retourner true si la liaison a réussi, sinon false
    return $resultInsert ? true : false;
}
public static function getAddressId(String $country, String $city, Int $cp, String $address, String $additional_address): ?int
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



public static function checkAddressLinkedClients(Int $addressId, Int $id_customer) {
  // SQL pour compter le nombre de clients liés à cette adresse
  $sql = "SELECT COUNT(*) AS client_count FROM Business__address_customers WHERE Id_Business__address = :address_id AND Id_Business__customers != :id_customer ";

  $params = [
    ':address_id' => [$addressId, PDO::PARAM_INT],
    ':id_customer' => [$id_customer, PDO::PARAM_INT],
  ];

  // Exécution de la requête
  $result = DatabaseConnection::executeQuery($sql, $params,'fetch');

  // Vérification du résultat
  if ($result && isset($result['client_count'])) {
      return $result['client_count'] ;
  }

  // En cas d'erreur, on retourne 0 par défaut
  return 0;
}


public static function unlinkCustomerAddress(Int $id_customer,Int $id_address) {
  // SQL pour compter le nombre de clients liés à cette adresse
  $sql = "DELETE FROM Business__address_customers WHERE Id_Business__address = :address_id AND Id_Business__customers = :id_customer ";

  $params = [
    ':address_id' => [$id_address, PDO::PARAM_INT],
    ':id_customer' => [$id_customer, PDO::PARAM_INT],
  ];
    // Exécution de la requête
    $result = DatabaseConnection::executeQuery($sql, $params,);

}

public static function removeAddress(Int $id_address) {
  // SQL pour compter le nombre de clients liés à cette adresse
  $sql = "DELETE FROM Business__address WHERE Id_Business__address = :address_id ";

  $params = [
    ':address_id' => [$id_address, PDO::PARAM_INT],
  ];
    // Exécution de la requête
    $result = DatabaseConnection::executeQuery($sql, $params,);

}
}



