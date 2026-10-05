<?php

namespace Test\Core;

use Test\TestCase;
use Core\ConfigDownload;

class ConfigDownloadTest extends TestCase
{
    public function testEncodeAndDecodeSecureKey(): void
    {
        $fileKey = 'test_file_hash_9876543210abcdef';
        $encoded = ConfigDownload::encodeSecureKey($fileKey);

        $this->assertNotNull($encoded);
        $this->assertTrue(is_string($encoded));

        $decoded = ConfigDownload::decodeSecureKey($encoded);
        $this->assertEquals($fileKey, $decoded, 'La clé décodée doit correspondre à la clé originale');
    }

    public function testDecodeRejectsTamperedKey(): void
    {
        $fileKey = 'valid_key_123';
        $encoded = ConfigDownload::encodeSecureKey($fileKey);

        $tampered = substr_replace($encoded, 'A', 5, 1);
        $decoded = ConfigDownload::decodeSecureKey($tampered);

        $this->assertNull($decoded, 'Une clé altérée doit être rejetée');
    }

    public function testGenerateSecureDownloadLink(): void
    {
        $fileKey = 'doc_report_2026';
        $link = ConfigDownload::generateSecureDownloadLink($fileKey, 'Business');

        $this->assertNotNull($link);
        $this->assertStringContains('Business', $link);
    }
}
