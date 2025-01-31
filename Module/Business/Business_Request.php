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
}



