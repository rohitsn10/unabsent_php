<?php
defined('BASEPATH') or exit('No direct script access allowed');

/* Display date in a specific format */
if (!function_exists('display_date')) {
    function display_date($date)
    {
        $CI = &get_instance();
        $data = $CI->db->select('date_format')->from('setting')->where('id', 1)->get()->row_array();
        $format = $data['date_format'];
        $timestamp = strtotime($date);
        return date($format, $timestamp);
    }
}

/* Display time in a specific format */
if (!function_exists('display_time')) {
    function display_time($time)
    {
        $CI = &get_instance();
        $data = $CI->db->select('time_format')->from('setting')->where('id', 1)->get()->row_array();
        $format = $data['time_format'];
        // $time = strtotime($time);
        $date = new \DateTime($time.' +00'); 
        $date->setTimezone(new \DateTimeZone('Asia/Kolkata')); 
        return $date->format($format);
    }
}

/* Display defult time in a specific format */
if (!function_exists('display_time_default')) {
    function display_time_default($time)
    {
        $CI = &get_instance();
        $data = $CI->db->select('time_format')->from('setting')->where('id', 1)->get()->row_array();
        $format = $data['time_format'];
        $time = strtotime($time);
        return date($format,$time);
    }
}

/*  Convert date to database format */
if (!function_exists('db_date')) {
    function db_date($date)
    {
        $format = 'Y-m-d';
        $timestamp = strtotime($date);
        return date($format, $timestamp);
    }
}

/* Display date and time in a specific format */
if (!function_exists('display_date_time')) {
    function display_date_time($date)
    {
        $CI = &get_instance();
        $data = $CI->db->select('date_time_format')->from('setting')->where('id', 1)->get()->row_array();
        $format = $data['date_time_format'];
        // $timestamp = strtotime($date);
        $dateIns = new \DateTime($date.' +00'); 
        $dateIns->setTimezone(new \DateTimeZone('Asia/Kolkata')); 
        return $dateIns->format($format);
    }
}

/* Formats a UNIX timestamp into a human-readable time format relative to the current time. */
if (!function_exists('formatTimeString')) {
    function formatTimeString($timeStamp)
    {
        $str_time = date("Y-m-d H:i:sP", $timeStamp);
        $time = strtotime($str_time);
        $d = new DateTime($str_time);

        $weekDays = ['Mon', 'Tue', 'Wed', 'Thur', 'Fri', 'Sat', 'Sun'];
        $months = ['Jan', 'Feb', 'Mar', 'Apr', ' May', 'Jun', 'Jul', 'Aug', 'Sept', 'Oct', 'Nov', 'Dec'];

        if ($time > strtotime('-2 minutes')) {
            return 'Just now';
        } elseif ($time > strtotime('-59 minutes')) {
            $min_diff = floor((strtotime('now') - $time) / 60);
            return $min_diff . ' min' . (($min_diff != 1) ? "s" : "") . ' ago';
        } elseif ($time > strtotime('-23 hours')) {
            $hour_diff = floor((strtotime('now') - $time) / (60 * 60));
            return $hour_diff . ' hour' . (($hour_diff != 1) ? "s" : "") . ' ago';
        } elseif ($time > strtotime('today')) {
            return $d->format('G:i');
        } elseif ($time > strtotime('yesterday')) {
            return 'Yesterday at ' . $d->format('G:i');
        } elseif ($time > strtotime('this week')) {
            return $weekDays[$d->format('N') - 1] . ' at ' . $d->format('G:i');
        } else {
            return $d->format('j') . ' ' . $months[$d->format('n') - 1] .
                (($d->format('Y') != date("Y")) ? $d->format(' Y') : "") .
                ' at ' . $d->format('G:i');
        }
    }
}

/* Format a number with commas and decimal places */
if (!function_exists('display_number')) {
    function display_number($number)
    {
        $CI = &get_instance();
        $data = $CI->db->select('decimal_places, decimal_separator, thousands_separator')->from('setting')->where('id', 1)->get()->row_array();
        $decimal_places = $data['decimal_places'];
        $decimal_separator = $data['decimal_separator'];
        $thousands_separator = $data['thousands_separator'];
        return number_format($number, $decimal_places, $decimal_separator, $thousands_separator);
    }
}

/* Format a number as a percentage */
if (!function_exists('display_percentage')) {
    function display_percentage($number)
    {
        $CI = &get_instance();
        $data = $CI->db->select('decimal_places, decimal_separator')->from('setting')->where('id', 1)->get()->row_array();
        $decimal_places = $data['decimal_places'];
        $decimal_separator = $data['decimal_separator'];
        return number_format($number, $decimal_places, $decimal_separator, '') . '%';
    }
}

/* Format a number with commas and decimal places */
if (!function_exists('formatPhoneNumber')) {
    function formatPhoneNumber($phoneNumber)
    {
        // Remove any non-numeric characters from the phone number
        $phoneNumber = preg_replace('/[^0-9]/', '', $phoneNumber);

        // Check if the phone number has 10 digits
        if (strlen($phoneNumber) == 10) {
            // Format the phone number as (xxx) xxx-xxxx
            $formattedPhoneNumber = substr($phoneNumber, 0, 3) . "-" . substr($phoneNumber, 3, 3) . "-" . substr($phoneNumber, 6);

            return "+91 " . $phoneNumber;
        } else {
            // If the phone number does not have 10 digits, return the original number
            return fill_empty($phoneNumber);
        }
    }
}