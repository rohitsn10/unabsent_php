<?php
defined('BASEPATH') or exit('No direct script access allowed');

/* Sends a push notification to Android devices using Firebase Cloud Messaging (FCM). */
function android_pushnotification($registrationIds = '', $title = '', $msg_body = '', $suppkey = '', $details = '')
{
    $registrationIds = array($registrationIds);
    $message = array('message' => $msg_body, 'title' => $title, 'detail' => $details);

    $fields = array('registration_ids' => $registrationIds, 'data' => $message, 'notification' => $message, 'priority' => "high", 'content_available' => false);
    $headers = array('Authorization: key=' . $suppkey, 'Content-Type: application/json');

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://fcm.googleapis.com/fcm/send');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($fields));
    $result = curl_exec($ch);
    curl_close($ch);
    return $result;
}

/* Sends a push notification to iOS devices using Firebase Cloud Messaging (FCM). */
function iphonePushNotification($registrationIds = '', $title = '', $msg_body = '', $suppkey = '', $details = '')
{
    $url = 'https://fcm.googleapis.com/fcm/send';

    $fields = array(
        'to' => $registrationIds,
        'notification' => array('body' => $msg_body, "title" => $title, "sound" => "default", "badge" => '1', 'detail' => $details),
        'data' => array("message" => $msg_body),
        "sound" => "default",
        "badge" => '0',
        'priority' => "high",
        'content_available' => false
    );

    $headers = array(
        'Authorization:key = ' . $suppkey,
        'Content-Type: application/json'
    );

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($fields));

    $result = curl_exec($ch);
    curl_close($ch);
    return $result;
}
