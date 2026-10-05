<?php
namespace Standard;


use Exception;

class Standard_Format
{
    

    static private   $language = [
        'en' => 'en_US',
        'fr' => 'fr_FR',
        'es' => 'es_ES',
        'de' => 'de_DE',
        'it' => 'it_IT',
        'pt' => 'pt_PT',
        'ru' => 'ru_RU',
        'zh' => 'zh_CN',
        'ja' => 'ja_JP',
        'ar' => 'ar_SA',
        ];
    public static function formatNumber(Int $number, Int $decimals=2, String $languageCode="fr")
    {
        // Vérifier si le code de langue est supporté
        if (!isset(self::$language[$languageCode])) {
            throw new Exception('Langue non supportée.');
        }

        if (class_exists('\NumberFormatter')) {
            $locale = self::$language[$languageCode];
            $formatter = new \NumberFormatter($locale, \NumberFormatter::DECIMAL);
            $formatter->setAttribute(\NumberFormatter::FRACTION_DIGITS, $decimals);
            return $formatter->format($number);
        }

        return number_format($number, $decimals, ',', ' ');
    }

    public static function formatPhoneNumber(string $phone): string
    {
        $cleaned = preg_replace('/[^0-9]/', '', $phone);
        if (strlen($cleaned) === 10) {
            return wordwrap($cleaned, 2, ' ', true);
        }
        return $phone;
    }

    public static function formatPostalCode(string $code): string
    {
        return str_pad(preg_replace('/[^0-9]/', '', $code), 5, '0', STR_PAD_LEFT);
    }

    public static function formatDateFr(string $dateStr): string
    {
        $ts = strtotime($dateStr);
        if (!$ts) return $dateStr;
        return date('d/m/Y H:i', $ts);
    }
}