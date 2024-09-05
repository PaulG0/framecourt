<?php
namespace Standard;


use Exception; // Assurez-vous d'inclure Exception si vous l'utilisez

class Standard_time
{

    

    
     public static function dateToTimestamp($dateString) {
        $timestamp = strtotime($dateString);
        if ($timestamp === false) {
            throw new Exception('Invalid date format');
        }
        return $timestamp;
    }

    public static function secondsToHoursMinutesSeconds($seconds) {
        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        $seconds = $seconds % 60;
        return [
            'hours' => $hours,
            'minutes' => $minutes,
            'seconds' => $seconds
        ];
    }
     public static function daysToHours($days) {
        return $days * 24;
    }
      public static function hoursToMinutes($hours) {
        return $hours * 60;
    }
     public static function minutesToSeconds($minutes) {
        return $minutes * 60;
    }
    public static function hoursToSeconds($hours) {
        return $hours * 3600;
    }
     public static function daysToSeconds($days) {
        return $days * 86400;
    }
    public static function weeksToDays($weeks) {
        return $weeks * 7;
    }
     public static function yearsToDays($years) {
        return $years * 365.25;
    }
    public static function yearsToSeconds($years) {
        return $years * 365.25 * 86400;
    }
    public static function millisecondsToSeconds($milliseconds) {
        return $milliseconds / 1000;
    }
     public static function microsecondsToSeconds($microseconds) {
        return $microseconds / 1000000;
    }
    public static function nanosecondsToSeconds($nanoseconds) {
        return $nanoseconds / 1000000000;
    }
    public static function hoursToDays($hours) {
        return $hours / 24;
    }
      public static function minutesToHours($minutes) {
        return $minutes / 60;
    }
     public static function secondsToDays($seconds) {
        return $seconds / 86400;
    }
    public static function secondsToWeeks($seconds) {
        return $seconds / (86400 * 7);
    } 
    public static function secondsToYears($seconds) {
        return $seconds / (86400 * 365.25);
    }
    public static function millisecondsToMinutes($milliseconds) {
        return $milliseconds / (1000 * 60);
    }
    public static function microsecondsToMilliseconds($microseconds) {
        return $microseconds / 1000;
    }
     public static function nanosecondsToMicroseconds($nanoseconds) {
        return $nanoseconds / 1000;
    }
    public static function yearsToMonths($years) {
        return $years * 12;
    }
     public static function monthsToDays($months) {
        return $months * 30;
    }
      public static function monthsToHours($months) {
        return $months * 720;
    }
     public static function weeksToMonths($weeks) {
        return $weeks / 4;
    }
     public static function minutesToMilliseconds($minutes) {
        return $minutes * 60 * 1000;
    }
     public static function monthsToYears($months) {
        return $months / 12;
    }
     public static function daysToWeeks($days) {
        return $days / 7;
    }
    public static function yearsToHours($years) {
        return $years * 8760;
    }
    public static function yearsToMinutes($years) {
        return $years * 525600;
    }
    public static function daysToMinutes($days) {
        return $days * 24 * 60;
    }
    public static function hoursToWeeks($hours) {
        return $hours / (24 * 7);
    }
    public static function secondsToMilliseconds($seconds) {
        return $seconds * 1000;
    }
}