<?php

namespace Test\Core;

use Test\TestCase;
use Core\ConfigProtect;

class ConfigProtectTest extends TestCase
{
    public function testEncryptionAndDecryptionSucceeds(): void
    {
        $data = ['user_id' => 123, 'email' => 'admin@framecourt.local', 'role' => 'SUPER_ADMIN'];
        $encrypted = ConfigProtect::encryptData($data);

        $this->assertNotNull($encrypted, 'Le token chiffré ne doit pas être null');
        $this->assertTrue(is_string($encrypted), 'Le token chiffré doit être une chaîne');

        $decrypted = ConfigProtect::decryptData($encrypted);
        $this->assertEquals($data, $decrypted, 'Les données déchiffrées doivent correspondre exactement aux données initiales');
    }

    public function testDecryptionFailsWithTamperedData(): void
    {
        $data = ['secret' => 'confidential_value'];
        $encrypted = ConfigProtect::encryptData($data);

        // Altérer le ciphertext en base64
        $tampered = substr_replace($encrypted, 'A', 5, 1);
        $threw = false;
        try {
            ConfigProtect::decryptData($tampered);
        } catch (\Throwable $e) {
            $threw = true;
        }

        $this->assertTrue($threw, 'Le déchiffrement de données corrompues doit lever une exception');
    }

    public function testDifferentInitsProduceDifferentCiphertexts(): void
    {
        $data = ['timestamp' => 1700000000];
        $cipher1 = ConfigProtect::encryptData($data);
        $cipher2 = ConfigProtect::encryptData($data);

        // Comme l'IV est aléatoire (random_bytes), deux chiffrements du même contenu doivent être différents
        $this->assertNotEquals($cipher1, $cipher2, 'Deux chiffrements successifs doivent avoir un IV distinct');
    }

    public function testPasswordHashAndVerify(): void
    {
        $pwd = 'SecurePassword2026!';
        $hash = ConfigProtect::hashData($pwd);

        $this->assertNotNull($hash);
        $this->assertTrue(ConfigProtect::verifyHash($pwd, $hash));
        $this->assertFalse(ConfigProtect::verifyHash('WrongPassword', $hash));
    }
}
