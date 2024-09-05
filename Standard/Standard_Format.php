<?php
namespace Standard;


use Exception; // Assurez-vous d'inclure Exception si vous l'utilisez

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

        // Créer un formateur de nombre avec la locale appropriée
        $locale = self::$language[$languageCode];
        $formatter = new \NumberFormatter($locale, \NumberFormatter::DECIMAL);

        // Définir le nombre de décimales
        $formatter->setAttribute(\NumberFormatter::FRACTION_DIGITS, $decimals);

        // Formater le nombre
        return $formatter->format($number);
    }

}