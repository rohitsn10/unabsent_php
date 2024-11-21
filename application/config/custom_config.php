<?php

require_once(BASEPATH . 'core/Config.php');

// Load the database and model
$CI = &get_instance();
$CI->load->database();
$CI->load->model('config_model');

// Fetch configuration data from the database
$config_data_db = $CI->config_model->get_config_values();

// Load default configuration file
$CI->config->load('config', TRUE);

// Get default configuration items
$config = $CI->config->item('config');

$config['BASE_PATH'] = rtrim(FCPATH, DIRECTORY_SEPARATOR);
$config['SITE_PATH'] = $config['BASE_PATH'] . DIRECTORY_SEPARATOR;
$config['THIRD_PARTY'] = APPPATH . 'third_party' . DIRECTORY_SEPARATOR;

$site_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]";
$site_url .= str_replace(basename($_SERVER['SCRIPT_NAME']), '', $_SERVER['SCRIPT_NAME']);
$config['SITE_URL'] = $site_url;

$config['ASSETS_FOLDER'] = 'assets';
$config['IMAGE_FOLDER'] = 'images';
$config['CSS_FOLDER'] = 'css';
$config['JS_FOLDER'] = 'js';
$config['UPLOAD_FOLDER'] = 'upload';

$config['ASSETS_PATH'] = $config['SITE_PATH'] . $config['ASSETS_FOLDER'] . DIRECTORY_SEPARATOR;
$config['ASSETS_URL'] = $config['SITE_URL'] . $config['ASSETS_FOLDER'] . DIRECTORY_SEPARATOR;

$config['CSS_PATH'] = $config['ASSETS_PATH'] . $config['CSS_FOLDER'] . DIRECTORY_SEPARATOR;
$config['CSS_URL'] = $config['ASSETS_URL'] . $config['CSS_FOLDER'] . DIRECTORY_SEPARATOR;

$config['JS_PATH'] = $config['ASSETS_PATH'] . $config['JS_FOLDER'] . DIRECTORY_SEPARATOR;
$config['JS_URL'] = $config['ASSETS_URL'] . $config['JS_FOLDER'] . DIRECTORY_SEPARATOR;

$config['IMAGES_PATH'] = $config['ASSETS_PATH'] . $config['IMAGE_FOLDER'] . DIRECTORY_SEPARATOR;
$config['IMAGES_URL'] = $config['ASSETS_URL'] . $config['IMAGE_FOLDER'] . DIRECTORY_SEPARATOR;

$config['UPLOAD_PATH'] = $config['ASSETS_PATH'] . $config['UPLOAD_FOLDER'] . DIRECTORY_SEPARATOR;
$config['UPLOAD_URL'] = $config['ASSETS_URL'] . $config['UPLOAD_FOLDER'] . DIRECTORY_SEPARATOR;

/* Firebase push notification key */
$config['PUSH_NOTIFICATION_KEY'] = 'AAAAq1lYjlo:APA91bEcT5HhSXU_0HK6s5iNUTrhE5rwl9TPezklSKo3chEa-_vmvhOAjwWaGICt-HjJFfoQsaVq6PKqs2DWrCQcvKjAlNQzIpWcg40SgEjzy_lhgZzSmIF6y8T8qmTQtC41-KVDXB-v';


/* JWT Related Configurations */
$config['WS_AUTH_TOKEN_PUBLIC_KEY'] = "time_poc@2024";
$config['WS_AUTH_TOKEN_EXPIRE_TIME'] = 36000000;

/* SMTP Related Configs */
$config['MAIL_PROTOCOL'] = 'smtp';
$config['SMTP_HOST'] = 'smtp.gmail.com';
$config['SMTP_PORT'] = 587;
$config['SMTP_USER'] = 'support@n10tech.com';
$config['SMTP_PASSWORD'] = 'jzts eqmb iqiu xxwk';
$config['SMTP_CRYPTO'] = 'tls';
$config['MAIL_CHARSET'] = 'utf-8';
$config['MAIL_TYPE'] = 'html';
$config['MAIL_NEWLINE'] = "\r\n";

$config['SENDER_NAME'] = 'UnAbsent';
$config['SENDER_MAIL'] = 'support@n10tech.com';
$config['EMAIL_ADMIN'] = 'support@n10tech.com';

$config['MONTH_MASTER'] = ['january', 'february', 'march', 'april', 'may', 'june', 'july', 'august', 'september', 'october', 'november', 'december'];
$config['WEEK_MASTER'] = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];

$config['FILTER_ARR'] = [
    'current_month' => 'Current Month',
    'previous_month' => 'Previous Month',
    'quarterly' => 'Quarterly',
    'half_yearly' => 'Half Yearly',
    'yearly' => 'Yearly',
];
$config['FILTER_ARR_ATTENDENCE'] = [
    'daily' => 'Daily',
    'weekly' => 'Weekly',
    'current_month' => 'Current Month',
    'yearly' => 'Yearly',
    'custom' => 'Custom',
];
$config['FILTER_ARR_HOURS'] = [
    '>10_hours' => '> 10 hours',
    '10-8_hours' => '10-8 hours',
    '<8_hours' => '< 8 hours',
];
$config['DEVICE_CODE_PREFIX'] = 'DVN';
$config['BLOOD_GROUP'] = ['A+','A-','B+','B-','AB+','AB-','O+','O-'];
$config['RECORD_PER_PAGE'] = '25';

$config['TRANSACTION_ID_PREFIX'] = 'UA-';

$config['PAYMENT_MODE'] = 'test'; // live
$config['STRIPE_SECRET_KEY_LIVE'] = ''; // key for live data
$config['STRIPE_SECRET_KEY_TEST'] = 'test'; // key for test data

$config['EMERGENCY_ALERT_URL'] = 'http://unabsent.com:3000/send-message';

$config['BATTERYLOWALERT'] = 20;


// If configuration settings exist in the database, merge them
if (!empty($config_data_db)) {
    foreach ($config_data_db as $key => $value) {
        $config[strtoupper($key)] = $value;
    }
}


