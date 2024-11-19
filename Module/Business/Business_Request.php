<?php

namespace Module_Business;

use PDO;
use PDOException;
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
    bccp.name AS pro_name,
    bccp.vat_number,
    bccp.siret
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
}
