<?php
namespace Global;


class Global_ConvertNumber{

     public static function decimalToBinary($decimal) {
        return decbin($decimal);
    }
    public static function binaryToDecimal($binary) {
        return bindec($binary);
    }
    public static function decimalToOctal($decimal) {
        return decoct($decimal);
    }
    public static function octalToDecimal($octal) {
        return octdec($octal);
    }
     public static function decimalToHexadecimal($decimal) {
        return dechex($decimal);
    }
    public static function hexadecimalToDecimal($hexadecimal) {
        return hexdec($hexadecimal);
    }
    public static function binaryToOctal($binary) {
        $decimal = bindec($binary);
        return decoct($decimal);
    }
     public static function octalToBinary($octal) {
        $decimal = octdec($octal);
        return decbin($decimal);
    }
    public static function hexadecimalToBinary($hexadecimal) {
        $decimal = hexdec($hexadecimal);
        return decbin($decimal);
    }
    public static function binaryToHexadecimal($binary) {
        $decimal = bindec($binary);
        return dechex($decimal);
    }
}