<?php

namespace Global;

class Global_ArrayInteract
{
    /**
     * Trie un tableau en ordre croissant.
     *
     * @param array $data Le tableau à trier.
     * @return array Le tableau trié.
     */
    public static function sortAscending(array $data): array
    {
        sort($data);
        return $data;
    }

    /**
     * Trie un tableau en ordre décroissant.
     *
     * @param array $data Le tableau à trier.
     * @return array Le tableau trié.
     */
    public static function sortDescending(array $data): array
    {
        rsort($data);
        return $data;
    }

    /**
     * Supprime les doublons d'un tableau.
     *
     * @param array $data Le tableau initial.
     * @return array Le tableau sans doublons.
     */
    public static function removeDuplicates(array $data): array
    {
        return array_unique($data);
    }

    /**
     * Vérifie si un tableau est associatif.
     *
     * @param array $data Le tableau à vérifier.
     * @return bool `true` si le tableau est associatif, sinon `false`.
     */
    public static function isAssociative(array $data): bool
    {
        return array_keys($data) !== range(0, count($data) - 1);
    }

    /**
     * Mélange les éléments d'un tableau.
     *
     * @param array $data Le tableau à mélanger.
     * @return array Le tableau mélangé.
     */
    public static function shuffleArray(array $data): array
    {
        shuffle($data);
        return $data;
    }

    /**
     * Vérifie si une valeur est dans un tableau.
     *
     * @param mixed $needle La valeur à rechercher.
     * @param array $haystack Le tableau dans lequel chercher.
     * @return bool `true` si la valeur est trouvée, sinon `false`.
     */
    public static function contains(mixed $needle, array $haystack): bool
    {
        return in_array($needle, $haystack, true);
    }

    /**
     * Fusionne plusieurs tableaux en un seul.
     *
     * @param array ...$arrays Les tableaux à fusionner.
     * @return array Le tableau fusionné.
     */
    public static function mergeArrays(array ...$arrays): array
    {
        return array_merge(...$arrays);
    }

    /**
     * Renverse l'ordre des éléments d'un tableau.
     *
     * @param array $data Le tableau à inverser.
     * @return array Le tableau inversé.
     */
    public static function reverseArray(array $data): array
    {
        return array_reverse($data);
    }
}