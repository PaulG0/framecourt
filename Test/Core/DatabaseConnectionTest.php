<?php

namespace Test\Core;

use Test\TestCase;
use Core\DatabaseConnection;
use PDO;

class DatabaseConnectionTest extends TestCase
{
    public function testGetPdoInstance(): void
    {
        $pdo = DatabaseConnection::getPdo();
        $this->assertNotNull($pdo, "L'instance PDO ne doit pas être null");
        $this->assertInstanceOf(PDO::class, $pdo, "L'instance doit être un objet PDO valide");
    }

    public function testExecuteSimpleSelectQuery(): void
    {
        $result = DatabaseConnection::executeQuery("SELECT 1 AS test_val", [], 'fetch');
        $this->assertNotNull($result);
        $this->assertArrayHasKey('test_val', $result);
        $this->assertEquals(1, $result['test_val']);
    }

    public function testExecuteQueryWithNamedParameters(): void
    {
        $sql = "SELECT :number AS val_num, :string AS val_str";
        $params = [
            ':number' => [42, PDO::PARAM_INT],
            ':string' => ['framecourt_test', PDO::PARAM_STR]
        ];

        $result = DatabaseConnection::executeQuery($sql, $params, 'fetch');
        $this->assertNotNull($result);
        $this->assertEquals(42, $result['val_num']);
        $this->assertEquals('framecourt_test', $result['val_str']);
    }

    public function testExecuteQueryFetchAll(): void
    {
        $sql = "SELECT 1 AS col UNION ALL SELECT 2 AS col";
        $result = DatabaseConnection::executeQuery($sql, [], 'fetchAll');

        $this->assertTrue(is_array($result));
        $this->assertCount(2, $result);
        $this->assertEquals(1, $result[0]['col']);
        $this->assertEquals(2, $result[1]['col']);
    }
}
