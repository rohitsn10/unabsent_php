<?php
defined('BASEPATH') or exit('No direct script access allowed');


/* To print the value */
if (!function_exists('pr')) {
    function pr($var, $ex = 0)
    {
        echo "<pre>";
        print_r($var);
        echo "</pre>";
        echo get_caller_method();
        if ($ex == 1) {
            exit;
        }
    }
}

/* To print last query */
if (!function_exists('pr_query')) {
    function pr_query()
    {
        $CI = &get_instance();
        $query = $CI->db->last_query();
        pr($query, 1);
    }
}

/* To print the name of function where from it is called */
if (!function_exists('get_caller_method')) {
    function get_caller_method()
    {
        $traces = debug_backtrace();
        if (isset($traces[2])) {
            return $traces[2]['function'];
        }

        return null;
    }
}

/* To check the valid array */
if (!function_exists('is_valid_array')) {
    function is_valid_array($array = array())
    {
        if (is_array($array) && count($array) > 0) {
            return TRUE;
        } else {
            return FALSE;
        }
    }
}

/*  Get length menu for DataTables */
if (!function_exists('get_length_menu')) {
    function get_length_menu()
    {
        $length = [[10, 25, 50, -1], [10, 25, 50, "All"]];
        return json_encode($length);
    }
}

/*  Get page length for DataTables */
if (!function_exists('get_page_length')) {
    function get_page_length()
    {
        $length = 10;
        return $length;
    }
}

/* Fill empty value with '---' if value is empty */
if (!function_exists('fill_empty')) {
    function fill_empty($val)
    {
        if (!empty($val)) {
            return $val;
        }
        return '---';
    }
}

/* Format a number with commas and decimal places */
if (!function_exists('generateOTP')) {
    function generateOTP()
    {
        $otp = rand(1111, 9999);
        return $otp;
    }
}

/* to get the age from dob */
if (!function_exists('get_age')) {
    function get_age($dateString)
    {
        // Check if the date string is empty
        if (empty($dateString)) {
            return 'Invalid date provided';
        }

        // Array of possible date formats to try
        $formats = [
            'Y-m-d',
            'm/d/Y',
            'd/m/Y',
            'd-m-Y',
            'Y/m/d',
            // Add more formats as needed
        ];

        try {
            // Try parsing the date using different formats
            foreach ($formats as $format) {
                $birthdate = DateTime::createFromFormat($format, $dateString);
                if ($birthdate !== false) {
                    break; // Stop trying formats if parsing is successful
                }
            }

            // Check if no valid format was found
            if ($birthdate === false) {
                return 'Unable to parse date';
            }

            // Get the current date
            $currentDate = new DateTime();

            // Check if the birthdate is in the future (current date is before birthdate)
            if ($birthdate > $currentDate) {
                // If so, adjust the birthdate to the previous year
                $birthdate->modify('-1 year');
            }

            // Calculate the difference between the birthdate and the current date
            $ageInterval = $birthdate->diff($currentDate);

            // Return the years from the interval
            return $ageInterval->y;
        } catch (Exception $e) {
            // Return error message if an exception occurs
            return 'Error: ' . $e->getMessage();
        }
    }
}

/* to replace the null value with blank string */
if (!function_exists('replaceNullWithEmptyString')) {
    function replaceNullWithEmptyString($data)
    {
        if (is_array($data)) {
            foreach ($data as $key => &$value) {
                if (is_array($value)) {
                    // Recursively process nested arrays or objects
                    $data[$key] = replaceNullWithEmptyString($value);
                } else {
                    // Replace null values with empty strings
                    $data[$key] = ($value === null) ? '' : $value;
                }
            }
        }
        return $data;
    }
}

/* Helper function to check if an option should be selected in HTML select tag */
if (!function_exists('is_selected')) {
    function is_selected($selected_value, $option_value)
    {
        if (strtolower($selected_value) == strtolower($option_value)) {
            return "selected";
        }
    }
}

/* Encodes data to a Base64 URL-safe format by replacing '+' and '/' with '-' and '_', and removing '=' padding.? */
if (!function_exists('base64url_encode')) {
    function base64url_encode($data)
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}

/* Decodes Base64 URL-safe data by replacing '-' and '_' with '+' and '/', then decoding the result. */
if (!function_exists('base64url_decode')) {
    function base64url_decode($data)
    {
        return base64_decode(strtr($data, '-_', '+/'));
    }
}