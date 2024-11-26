<?php
defined('BASEPATH') or exit('No direct script access allowed');

function android_pushnotification($registrationIds = '', $title = '', $msg_body = '', $details = '')
{

    $serviceAccountPath = base_url('/assets/google-services.json');

    // Step 1: Read the Service Account JSON
    $serviceAccount = json_decode(file_get_contents($serviceAccountPath), true);

    // Step 2: Prepare the JWT token request data
    $url = 'https://oauth2.googleapis.com/token';

    $jwt_claim = array(
        "iss" => 'firebase-adminsdk-pv9ms@time-poc-b9919.iam.gserviceaccount.com',  // Client email from service account
        "scope" => "https://www.googleapis.com/auth/firebase.messaging",
        "aud" => "https://oauth2.googleapis.com/token",
        "exp" => time() + 3600,  // 1 hour expiry time
        "iat" => time(),
    );

    // JWT header
    $header = json_encode(array('alg' => 'RS256', 'typ' => 'JWT'));
    $claim = json_encode($jwt_claim);

    // Encode the header and claim as base64
    $encoded_header = rtrim(strtr(base64_encode($header), '+/', '-_'), '=');
    $encoded_claim = rtrim(strtr(base64_encode($claim), '+/', '-_'), '=');

    // Step 3: Sign the JWT using the private key from the service account
    $private_key = "-----BEGIN PRIVATE KEY-----\nMIIEvgIBADANBgkqhkiG9w0BAQEFAASCBKgwggSkAgEAAoIBAQC1ODChmNJLeop2\nuIFJC0ksT5aTf7/c6wk7/0M/miKRA4cQgC8rj1sN6iVMs9JHkHa4kvVjQA3h/qw0\n39cVZQ8i7ggGjQPXsjUwiURmWVohwWDrVCgfo5DvGQ5BYc6KZDT+C3ZAkVW/2AeO\nMpNzVJsi3r3zFH1g+CdsW1txKQAXDE6ZATHvMHqGQmDrgQVE3kNz87B92RhDoQzC\nhKS+nypbm5y6aEfRql4n0QpbPK4HSMLrrVb7KtpNRzYAiZpj7dS0fLdZyyBZUbOr\n2c98qFBFyGB5UzzYAggBUGYiXJekEO26iT2Ium/sPo3ISNgn6ozGovI9Imwn6Pv1\nv0nMNMNnAgMBAAECggEAKSGu0A7atG0E3nt0RLr+CcOqvqHBT4g9WVPP1LDMZbOy\nRUmC61UnapoZizZJZRriB3S7o6JXRFNEjN+9dsqwS9JRGgOJurxlHDYbw0tGjODS\nebdpP/0lGU/Lj4V+lqS17m91kKQsHVYQKPNLymKKr7h0zqZ46riIYiy+LYoLzi8H\nMGkF17Ez/8zrjbd/OYxJGJWpeMmIJ1Fbb5hB6FaBo39Ioqwg8RcpyZKcKZJtROFX\nQNCzOhVlaCfhg3hjDzbzvrmu3nIOc2EXLs+ihlrj2Xkg2nNeKj/nmBdFb9Wzj4aW\ngh1uAVeKG+6OODSE55MkXVPDfjcKkuFcNvU8+T2D8QKBgQD3tTYYLLZrTd3JQXrR\njQ1zraOFA1wJOjBulsjfyBNIEDiD6zeNF0rTA5OG3mS2v69C4I726AI+wILuyB4U\n9/Zswa0fOSaUvpsCcfo6StI7JBC+X8QotoDIttu019EiMiAZrfQ4wljtg/h1W/lw\nJLm0XuuN2NWLlkzF0O+lcqnV/wKBgQC7STEIFv6muHjGFgRCH0G3RQ1pNAwtxtP+\nPQSGZOhWQYbtD+MZ8pjE5zTci/YNST3Eo+BMPD7eeGtgaO/bjECZ6jc5ICmDISZF\n1jrpMoAUilISJQ0qlFRQe9ng9heuAr5rXYWusar0S6jCGfbkmDq1L2uEF9gKphdh\n50/KGbgimQKBgQDXxQqkzjXsjHxX9ejFJkgEbslUcRO3me9cNY4umDpreG2yQ681\nAIgV/TSBs7EpGxnQeIkv+/MQtGKZGspRW5lVLPPfkcnQoaOm4p+kLU6pY4YOPp9B\nE5BkxhvlkGTEk8Mwez2UP351DpLbr8086VC2FES9X5bMK5UebxyBErtsAwKBgAls\nu3zuu03khp9hSEGTlRkF7pDWv64mDVED/RBOT6rXjVSssf8CSFHQWMaofG9aujMF\nFCqB9Z/4a17kqP1hZ3bXZIQJbE1fA7AMAdbuZaei9lJXbvwvjramJOa/O53UIYUB\npdKOuk2k6Q8rg1Mpnfq0MjLpiEOw7AhPPaKr/KoxAoGBAL3bGlA0aaBt9ZJBl48+\nekYiZYJWvH5eG9l+OFkGItRbe42fv6gzuEEj7rwPIpxGdyXzCwvzDLODSMKuE+6d\n/b9iFdY/OFB2AQ7xysTYemQQFUGNhkaRSmPpFJRr2QKfg7/Yy6vI3YSqKrcFuBv4\nY8g6qPSCD4onX3KlAhh4J9Ft\n-----END PRIVATE KEY-----\n";
    $private_key = str_replace("\\n", "\n", $private_key);  // Fix any line breaks in the private key

    $signing_input = $encoded_header . '.' . $encoded_claim;
    $signature = '';

    // Sign the JWT claim
    if (openssl_sign($signing_input, $signature, $private_key, OPENSSL_ALGO_SHA256)) {
        $encoded_signature = rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');
    } else {
        return 'Error signing the JWT.';
    }

    // Final JWT token
    $jwt = $encoded_header . '.' . $encoded_claim . '.' . $encoded_signature;

    // Step 5: Request access token from Google OAuth 2.0 endpoint
    $data = [
        'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
        'assertion' => $jwt
    ];

    // Send the POST request to Google OAuth endpoint
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);  // Enable SSL verification
    $response = curl_exec($ch);
    curl_close($ch);

    // Decode the OAuth response to get the access token
    $response_data = json_decode($response, true);
    if (isset($response_data['access_token'])) {
        $accessToken = $response_data['access_token'];
    } else {
        return 'Error: Unable to fetch access token.';
    }

    $message = [
        'message' => [
            'token' => $registrationIds,  // Use a single registration token or an array of tokens for multiple devices
            'notification' => [
                'title' => $title,
                'body' => $msg_body
            ],
            'data' => [
                'detail' => $details  // Include any additional custom data here
            ]
        ]
    ];
    
    // Set the URL for FCM v1
    $url = 'https://fcm.googleapis.com/v1/projects/time-poc-b9919/messages:send';
    
    // Set the headers
    $headers = [
        'Authorization: Bearer ' . $accessToken,  // Use the valid access token
        'Content-Type: application/json'
    ];
    
    // Initialize cURL
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($message));  // Send the message in the correct format
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);  // Enable SSL verification
    
    // Execute the request
    $result = curl_exec($ch);
    // pr($result,1);
    
    // Handle any errors
    if ($result === false) {
        $error = curl_error($ch);
        curl_close($ch);
        return "Curl error: " . $error;
    }
    
    // Check the response
    curl_close($ch);
    $response = json_decode($result, true);
    if (isset($response['name'])) {
        return "Notification sent successfully.";
    } else {
        return "Error sending notification: " . $result;
    }
}

function iphonePushNotification($registrationIds, $title, $msg_body, $details = '') {
    $serviceAccountPath = base_url('/assets/google-services.json');

    // Step 1: Read the Service Account JSON
    $serviceAccount = json_decode(file_get_contents($serviceAccountPath), true);

    // Step 2: Prepare the JWT token request data
    $url = 'https://oauth2.googleapis.com/token';

    $jwt_claim = array(
        "iss" => 'firebase-adminsdk-pv9ms@time-poc-b9919.iam.gserviceaccount.com',  // Client email from service account
        "scope" => "https://www.googleapis.com/auth/firebase.messaging",
        "aud" => "https://oauth2.googleapis.com/token",
        "exp" => time() + 3600,  // 1 hour expiry time
        "iat" => time(),
    );

    // JWT header
    $header = json_encode(array('alg' => 'RS256', 'typ' => 'JWT'));
    $claim = json_encode($jwt_claim);

    // Encode the header and claim as base64
    $encoded_header = rtrim(strtr(base64_encode($header), '+/', '-_'), '=');
    $encoded_claim = rtrim(strtr(base64_encode($claim), '+/', '-_'), '=');

    // Step 3: Sign the JWT using the private key from the service account
    $private_key = "-----BEGIN PRIVATE KEY-----\nMIIEvgIBADANBgkqhkiG9w0BAQEFAASCBKgwggSkAgEAAoIBAQC1ODChmNJLeop2\nuIFJC0ksT5aTf7/c6wk7/0M/miKRA4cQgC8rj1sN6iVMs9JHkHa4kvVjQA3h/qw0\n39cVZQ8i7ggGjQPXsjUwiURmWVohwWDrVCgfo5DvGQ5BYc6KZDT+C3ZAkVW/2AeO\nMpNzVJsi3r3zFH1g+CdsW1txKQAXDE6ZATHvMHqGQmDrgQVE3kNz87B92RhDoQzC\nhKS+nypbm5y6aEfRql4n0QpbPK4HSMLrrVb7KtpNRzYAiZpj7dS0fLdZyyBZUbOr\n2c98qFBFyGB5UzzYAggBUGYiXJekEO26iT2Ium/sPo3ISNgn6ozGovI9Imwn6Pv1\nv0nMNMNnAgMBAAECggEAKSGu0A7atG0E3nt0RLr+CcOqvqHBT4g9WVPP1LDMZbOy\nRUmC61UnapoZizZJZRriB3S7o6JXRFNEjN+9dsqwS9JRGgOJurxlHDYbw0tGjODS\nebdpP/0lGU/Lj4V+lqS17m91kKQsHVYQKPNLymKKr7h0zqZ46riIYiy+LYoLzi8H\nMGkF17Ez/8zrjbd/OYxJGJWpeMmIJ1Fbb5hB6FaBo39Ioqwg8RcpyZKcKZJtROFX\nQNCzOhVlaCfhg3hjDzbzvrmu3nIOc2EXLs+ihlrj2Xkg2nNeKj/nmBdFb9Wzj4aW\ngh1uAVeKG+6OODSE55MkXVPDfjcKkuFcNvU8+T2D8QKBgQD3tTYYLLZrTd3JQXrR\njQ1zraOFA1wJOjBulsjfyBNIEDiD6zeNF0rTA5OG3mS2v69C4I726AI+wILuyB4U\n9/Zswa0fOSaUvpsCcfo6StI7JBC+X8QotoDIttu019EiMiAZrfQ4wljtg/h1W/lw\nJLm0XuuN2NWLlkzF0O+lcqnV/wKBgQC7STEIFv6muHjGFgRCH0G3RQ1pNAwtxtP+\nPQSGZOhWQYbtD+MZ8pjE5zTci/YNST3Eo+BMPD7eeGtgaO/bjECZ6jc5ICmDISZF\n1jrpMoAUilISJQ0qlFRQe9ng9heuAr5rXYWusar0S6jCGfbkmDq1L2uEF9gKphdh\n50/KGbgimQKBgQDXxQqkzjXsjHxX9ejFJkgEbslUcRO3me9cNY4umDpreG2yQ681\nAIgV/TSBs7EpGxnQeIkv+/MQtGKZGspRW5lVLPPfkcnQoaOm4p+kLU6pY4YOPp9B\nE5BkxhvlkGTEk8Mwez2UP351DpLbr8086VC2FES9X5bMK5UebxyBErtsAwKBgAls\nu3zuu03khp9hSEGTlRkF7pDWv64mDVED/RBOT6rXjVSssf8CSFHQWMaofG9aujMF\nFCqB9Z/4a17kqP1hZ3bXZIQJbE1fA7AMAdbuZaei9lJXbvwvjramJOa/O53UIYUB\npdKOuk2k6Q8rg1Mpnfq0MjLpiEOw7AhPPaKr/KoxAoGBAL3bGlA0aaBt9ZJBl48+\nekYiZYJWvH5eG9l+OFkGItRbe42fv6gzuEEj7rwPIpxGdyXzCwvzDLODSMKuE+6d\n/b9iFdY/OFB2AQ7xysTYemQQFUGNhkaRSmPpFJRr2QKfg7/Yy6vI3YSqKrcFuBv4\nY8g6qPSCD4onX3KlAhh4J9Ft\n-----END PRIVATE KEY-----\n";
    $private_key = str_replace("\\n", "\n", $private_key);  // Fix any line breaks in the private key

    $signing_input = $encoded_header . '.' . $encoded_claim;
    $signature = '';

    // Sign the JWT claim
    if (openssl_sign($signing_input, $signature, $private_key, OPENSSL_ALGO_SHA256)) {
        $encoded_signature = rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');
    } else {
        return 'Error signing the JWT.';
    }

    // Final JWT token
    $jwt = $encoded_header . '.' . $encoded_claim . '.' . $encoded_signature;

    // Step 5: Request access token from Google OAuth 2.0 endpoint
    $data = [
        'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
        'assertion' => $jwt
    ];

    // Send the POST request to Google OAuth endpoint
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);  // Enable SSL verification
    $response = curl_exec($ch);
    curl_close($ch);

    // Decode the OAuth response to get the access token
    $response_data = json_decode($response, true);
    if (isset($response_data['access_token'])) {
        $accessToken = $response_data['access_token'];
    } else {
        return 'Error: Unable to fetch access token.';
    }

    // Prepare the payload for iOS (APNs)
    $message = [
        'message' => [
            'token' => $registrationIds,  // FCM token for iOS
            'notification' => [
                'title' => $title,
                'body' => $msg_body,  // Body message for the notification
            ],
            'apns' => [  // APNs-specific properties for iOS
                'payload' => [
                    'aps' => [
                        'alert' => [
                            'title' => $title,  // Notification title for iOS
                            'body' => $msg_body,  // Notification body for iOS
                        ],
                        'badge' => 1,  // Badge number for app icon (optional)
                        'sound' => 'default',  // Notification sound (optional)
                    ]
                ]
            ],
            'data' => [
                'detail' => $details  // Custom data for additional info
            ]
        ]
    ];

    // Send the notification to Firebase Cloud Messaging (FCM)
    $url = 'https://fcm.googleapis.com/v1/projects/time-poc-b9919/messages:send';
    $headers = [
        'Authorization: Bearer ' . $accessToken,
        'Content-Type: application/json'
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($message));
    $response = curl_exec($ch);
    curl_close($ch);

    return $response;  // Return the response from Firebase
}
