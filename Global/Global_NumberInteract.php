<?php

namespace Global;

class Global_NumberInteract
{
    /**
     * Vérifie si un nombre est pair.
     *
     * @param int $number Le nombre à vérifier.
     * @return bool `true` si le nombre est pair, sinon `false`.
     */
    public static function isEven(int $number): bool
    {
        return $number % 2 === 0;
    }

    /**
     * Vérifie si un nombre est impair.
     *
     * @param int $number Le nombre à vérifier.
     * @return bool `true` si le nombre est impair, sinon `false`.
     */
    public static function isOdd(int $number): bool
    {
        return $number % 2 !== 0;
    }

    /**
     * Vérifie si un nombre est un entier.
     *
     * @param mixed $value La valeur à vérifier.
     * @return bool `true` si c'est un entier, sinon `false`.
     */
    public static function isInteger(mixed $value): bool
    {
        return is_int($value);
    }

    /**
     * Vérifie si un nombre est positif.
     *
     * @param float|int $number Le nombre à vérifier.
     * @return bool `true` si le nombre est positif, sinon `false`.
     */
    public static function isPositive(float|int $number): bool
    {
        return $number > 0;
    }

    /**
     * Vérifie si un nombre est négatif.
     *
     * @param float|int $number Le nombre à vérifier.
     * @return bool `true` si le nombre est négatif, sinon `false`.
     */
    public static function isNegative(float|int $number): bool
    {
        return $number < 0;
    }

    /**
     * Génère un nombre aléatoire entre deux bornes.
     *
     * @param int $min La borne minimale.
     * @param int $max La borne maximale.
     * @return int Le nombre aléatoire généré.
     */
    public static function randomNumber(int $min, int $max): int
    {
        return rand($min, $max);
    }

    /**
     * Calcule la factorielle d'un nombre.
     *
     * @param int $number Le nombre pour lequel calculer la factorielle.
     * @return int La factorielle du nombre.
     */
    public static function factorial(int $number): int
    {
        if ($number < 0) {
            throw new \InvalidArgumentException("La factorielle n'est pas définie pour les nombres négatifs.");
        }
        return array_product(range(1, $number)) ?: 1;
    }
}
