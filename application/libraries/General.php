<?php

class General
{

    private $CI;

    public function __construct()
    {
        $this->CI = &get_instance();
    }

    /* to send the email using email template */
    public function sendMail($data = array(), $code = '', $params = array())
    {
        if (is_array($data) && count($data) > 0) {
            if (!empty($data['email'])) {
                $to = $data['email'];
            } else {
                $to = $this->CI->config->item('EMAIL_ADMIN');
            }
            $mailarr = $this->getSystemEmailData($code);

            $mailarr[0]['vFromEmail'] = $this->CI->config->item('EMAIL_ADMIN');
            $email_var = $this->getVariablesByTemplate($mailarr[0]['iEmailTemplateId']);
            $emailDataArr = $this->replaceEmailTemplate($mailarr[0], $email_var, $data);
            $from_name = $emailDataArr['vFromName'];
            $from = $emailDataArr['vFromEmail'];
            $subject = $emailDataArr['vEmailSubject'];
            $body = $this->setEmailHeaderFooter($emailDataArr['vEmailContent']);

            if (!empty($data['vCcEmail'])) {
                $cc = $data['vCcEmail'];
            } elseif (!empty($data['vCCEmail'])) {
                $cc = $data['vCCEmail'];
            } else {
                $cc = $mailarr[0]['vCcEmail'];
            }
            if (!empty($data['vBccEmail'])) {
                $bcc = $data['vBccEmail'];
            } elseif (!empty($data['vBCCEmail'])) {
                $bcc = $data['vBCCEmail'];
            } else {
                $bcc = $mailarr[0]['vBccEmail'];
            }

            $attach = isset($data['attachments']) ? $data['attachments'] : null;

            $params['email_data'] = $emailDataArr;
            $params['email_code'] = $emailDataArr['vEmailCode'];
            $params['email_params'] = $emailDataArr['_email_params'];

            $success = $this->CISendMail($to, $subject, $body, $from, $from_name, $cc, $bcc, $attach, $params);

            $logData = array(
                'vEmail' => $to,
                'vSubject' => $subject,
                'tContent' => $body,
                'tResponse' => $success,
                'iReceiverId' => $data['iReceiverId'],
                'iEntityId' => $data['iEntityId'],
                'vEntityType' => $data['vEntityType'],
                'eStatus' => $success ? 'sent' : 'failed'
            );
            $mail = $this->CI->db->insert('email_log', $logData);
            return $success;
        } else {
            return FALSE;
        }
    }

    /* to get the email template related data */
    public function getSystemEmailData($code = '')
    {
        $this->CI->db->select('iEmailTemplateId, vEmailCode, vEmailTitle, vFromName, vFromEmail, vCcEmail, vBccEmail, vEmailSubject, tEmailMessage, eStatus');
        $this->CI->db->where("vEmailCode", $code);
        $mail_data_obj = $this->CI->db->get('email_template');
        $mail_data_arr = is_object($mail_data_obj) ? $mail_data_obj->result_array() : array();
        return $mail_data_arr;
    }

    /* to get the email template related variable data */
    public function getVariablesByTemplate($id = '')
    {
        $this->CI->db->select('vVarName, vVarDesc');
        $this->CI->db->where("iEmailTemplateId", $id);
        $mail_var_data_obj = $this->CI->db->get('email_template_vars');
        $mail_var_data_arr = is_object($mail_var_data_obj) ? $mail_var_data_obj->result_array() : array();
        return $mail_var_data_arr;
    }

    /* to assign value to variables used in email template */
    public function getSearchReplaceArrays($config_arr = array())
    {
        $find_arr = $replace_arr = array();
        $return_arr['find'] = array();
        $return_arr['replace'] = array();
        if (!is_array($config_arr) || count($config_arr) == 0) {
            return $return_arr;
        }
        foreach ($config_arr as $key => $val) {
            $find_val = trim($key);
            if (substr($find_val, 0, 8) == "#SYSTEM.") {
                $temp_find_val = trim($find_val, "#");
                $temp_find_val = trim(substr_replace($temp_find_val, "", 0, 7));
                $replace_val = $this->CI->config->item($temp_find_val);
            } else {
                $replace_val = $val;
            }
            $find_arr[] = $find_val;
            $replace_arr[] = $replace_val;
        }
        $return_arr['find'] = $find_arr;
        $return_arr['replace'] = $replace_arr;
        return $return_arr;
    }

    /* to replace the used variables in email template */
    public function replaceEmailTemplate($template_arr = array(), $variable_arr = array(), $data = array())
    {
        $vFromEmail = (isset($data['vFromEmail']) and !empty($data['vFromEmail'])) ? $data['vFromEmail'] : '';
        $vSubject = (isset($data['vSubject']) and !empty($data['vSubject'])) ? $data['vSubject'] : '';
        $vFromName = (isset($data['vFromName']) and !empty($data['vFromName'])) ? $data['vFromName'] : '';

        $vEmailCode = $template_arr['vEmailCode'];
        $vEmailTitle = $template_arr['vEmailTitle'];
        $tEmailMessage = stripslashes($template_arr['tEmailMessage']);
        $subject = ($vSubject == "") ? $template_arr['vEmailSubject'] : $vSubject;
        $vFromEmail = ($vFromEmail == "") ? $template_arr['vFromEmail'] : $vFromEmail;
        if ($vFromEmail == "") {
            $vFromEmail = $this->CI->config->item('EMAIL_ADMIN');
        }

        $vFromName = ($vFromName == "") ? $template_arr['vFromName'] : $vFromName;
        if ($vFromName == '') {
            $vFromName = $this->CI->config->item('COMPANY_NAME');
        }

        $config_arr = array();
        if (is_array($variable_arr) && count($variable_arr) > 0) {
            foreach ((array) $variable_arr as $key => $val) {
                $varName = $val['vVarName'];
                $config_arr[$varName] = isset($data[trim($varName, "#")]) ? $data[trim($varName, "#")] : '';
            }
        }

        $list_array = $this->getSearchReplaceArrays($config_arr);
        $find_arr = $list_array['find'];
        $replace_arr = $list_array['replace'];

        $body = str_replace($find_arr, $replace_arr, $tEmailMessage);
        $subject = str_replace($find_arr, $replace_arr, $subject);
        $from_email = str_replace($find_arr, $replace_arr, $vFromEmail);
        $from_name = str_replace($find_arr, $replace_arr, $vFromName);

        $returnArr['vEmailCode'] = $vEmailCode;
        $returnArr['vEmailTitle'] = $vEmailTitle;
        $returnArr['vEmailSubject'] = $subject;
        $returnArr['vEmailContent'] = $body;
        $returnArr['vFromEmail'] = $from_email;
        $returnArr['vFromName'] = $from_name;
        $returnArr['_email_params'] = array(
            'find' => $find_arr,
            'replace' => $replace_arr
        );
        return $returnArr;
    }

    public function setEmailHeaderFooter($body = '')
    {
        $header = $footer = '';
        $content = str_replace(array("#MAIL_HEADER#", "#MAIL_FOOTER#"), array($header, $footer), $body);
        return $content;
    }

    /* to set the header and footer of the email */
    public function CISendMail($to = '', $subject = '', $body = '', $from_email = '', $from_name = '', $cc = '', $bcc = '', $attach = array(), $params = array())
    {
        $success = FALSE;
        try {
            if (empty($to)) {
                throw new Exception("Receiver email address is missing..!");
            }
            if (empty($body) || trim($body) == "") {
                throw new Exception("Email body content is missing..!");
            }

            // $email_subject = $subject;
            // $email_content = $body;
            $email_params = array(
                'from_name' => $from_name,
                'from_email' => $from_email,
            );

            $config = array(
                'protocol' => $this->CI->config->item('MAIL_PROTOCOL'),
                'smtp_host' => $this->CI->config->item('SMTP_HOST'),
                'smtp_port' => $this->CI->config->item('SMTP_PORT'),
                'smtp_user' => $this->CI->config->item('SMTP_USER'),
                'smtp_pass' => $this->CI->config->item('SMTP_PASSWORD'),
                'smtp_crypto' => $this->CI->config->item('SMTP_CRYPTO'),
                'charset' => $this->CI->config->item('MAIL_CHARSET'),
                'mailtype' => $this->CI->config->item('MAIL_TYPE'),
                'newline' => $this->CI->config->item('MAIL_NEWLINE')
            );

            $this->CI->load->library('email');
            $this->CI->email->initialize($config);
            $this->CI->email->from($from_email, $from_name);
            $this->CI->email->reply_to($from_email, $from_name);
            $this->CI->email->to($to);
            if (!empty($cc)) {
                $this->CI->email->cc($cc);
                $email_params['cc'] = $cc;
            }
            if (!empty($bcc)) {
                $this->CI->email->bcc($bcc);
                $email_params['bcc'] = $bcc;
            }
            $this->CI->email->subject($subject);
            $this->CI->email->message($body);
            if (is_array($attach) && count($attach) > 0) {
                foreach ($attach as $ak => $av) {
                    $this->CI->email->attach($av['filename'], $av['position'], $av['newname']);
                }
            }

            $success = $this->CI->email->send();
            if (is_array($attach) && count($attach) > 0) {
                $this->CI->email->clear(TRUE);
            }
            if (!$success) {
                throw new Exception($this->CI->email->print_debugger(array("subject")));
            }
            $message = "Email send successfully..!";
        } catch (Exception $e) {
            return $e->getMessage();
        }
        return $success;
    }

    /* to get auto logout if any changes are reflect in currently user's login */
    public function autologout()
    {
        $vEmailId = $this->CI->session->userdata('vEmailId');
        $iUserId = $this->CI->session->userdata('iUserId');
        $iRoleId = $this->CI->session->userdata('iRoleId');
        $tWebAccessToken = $this->CI->session->userdata('tWebAccessToken');

        try {
            $this->CI->db->select('*');
            $this->CI->db->where('iUserId', $iUserId);
            $this->CI->db->where('iRecDeleted <> 1');
            $query = $this->CI->db->get('user_master');
            $userLogin = $query->row_array();
            // pr($userLogin,1);
            if (!empty($userLogin)) {
                if ($userLogin['tWebAccessToken'] == '' && count($userLogin) > 0 && $userLogin['eStatus'] == 'deleted') {
                    throw new Exception("Your accound has been deleted to reactive your account contact us");
                }
                if ($tWebAccessToken != $userLogin['tWebAccessToken'] && count($userLogin) > 0) {
                    throw new Exception("You are already logged on another device, logging in on this device will log you out from the already logged in device.");
                }
                if ($userLogin['eStatus'] == 'inactive' && $userLogin['tWebAccessToken'] != '' && count($tWebAccessToken) > 0) {
                    throw new Exception("Your account has been inactivated");
                }
                if ($vEmailId != $userLogin['vEmailId']) {
                    throw new Exception("Your email has been updated");
                }
            } else {
                throw new Exception("User not found.");
            }
        } catch (Exception $e) {
            $this->CI->db->set('dtLastLogout', date('Y-m-d H:i:s'))->where('iUserId', $this->CI->session->userdata('iUserId'))->update('user_master');
            $this->CI->session->sess_destroy();
            setcookie('exception',  $e->getMessage(), time() + (86400 * 30), "/");
            $this->CI->session->set_flashdata('exception', $e->getMessage());
            // pr($e->getMessage(),1);
            redirect(base_url());
        }

        /* $this->CI->db->where('vEmailId', $vEmailId);
        $this->CI->db->where('iRoleId', $iRoleId);
        $this->CI->db->where('iUserId', $iUserId);
        // $this->CI->db->where('tWebAccessToken', $tWebAccessToken);
        $this->CI->db->where('eStatus', 'active');
        $this->CI->db->where('iRecDeleted <>', '1');
        $query = $this->CI->db->get('user_master');
        $userExists = $query->num_rows();

        if ($userExists <= 0) {
            $this->CI->db->set('dtLastLogout', date('Y-m-d H:i:s'))->where('iUserId', $this->CI->session->userdata('iUserId'))->update('user_master');
            $this->CI->session->sess_destroy();
            redirect(base_url());
        } */
    }

    /* to get a role id by role code */
    public function get_role_id($roleCode)
    {
        $this->CI->db->select('iRoleId');
        $this->CI->db->where('vRoleCode', $roleCode);
        $query = $this->CI->db->from('role_master')->get();
        $result = $query->row_array();
        return !empty($result) ? $result['iRoleId'] : 0;
    }

    /* to get a role code by role id */
    public function get_role_code($roleId)
    {
        $this->CI->db->select('vRoleCode');
        $this->CI->db->where('iRoleId', $roleId);
        $query = $this->CI->db->from('role_master')->get();
        $result = $query->row_array();
        return !empty($result) ? $result['vRoleCode'] : '';
    }

    /* to get a role code by role id */
    public function get_role_name($roleId)
    {
        $this->CI->db->select('vRoleName');
        $this->CI->db->where('iRoleId', $roleId);
        $query = $this->CI->db->from('role_master')->get();
        $result = $query->row_array();
        return !empty($result) ? $result['vRoleName'] : '';
    }

    /* to generate a password */
    public function generatePassword()
    {
        $chars = 'abcdefghijklmnopqrstuvwxyz';
        $capital_chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $special_chars = '!@#$%^&*()-_=+';
        $numbers = '0123456789';

        $password = '';

        // Ensure at least one of each required type
        $password .= $chars[rand(0, strlen($chars) - 1)];
        $password .= $capital_chars[rand(0, strlen($capital_chars) - 1)];
        $password .= $special_chars[rand(0, strlen($special_chars) - 1)];
        $password .= $numbers[rand(0, strlen($numbers) - 1)];

        // Fill the rest of the password to reach at least 12 characters
        $all_chars = $chars . $capital_chars . $special_chars . $numbers;
        for ($i = 0; $i < 8; $i++) {
            $password .= $all_chars[rand(0, strlen($all_chars) - 1)];
        }

        // Shuffle the password to ensure randomness
        $password = str_shuffle($password);

        return $password;
    }


    /* to generate a device code */
    public function generate_device_code()
    {
        $otp = rand(1, 99999);
        $otp = str_pad($otp, 5, '0', STR_PAD_LEFT);

        $deviceCode = $this->CI->config->item('DEVICE_CODE_PREFIX') . $otp;

        $this->CI->db->select('iDeviceId');
        $this->CI->db->where('vDeviceCode', $deviceCode);
        $query = $this->CI->db->get('device_master');

        if ($query->num_rows() > 0) {
            return $this->generate_device_code();
        }

        return $deviceCode;
    }

    /* to get a date according to range filter in admin */
    public function get_start_and_end_dates_of_month($range)
    {
        // Handle different scenarios based on the input month
        switch ($range) {
            case 'current_month':
                // Get the start date of the current month
                $start_date = date('Y-m-01');
                // Get the end date of the current month
                $end_date = date('Y-m-t');
                break;
            case 'previous_month':
                // Get the start date of the previous month
                $start_date = date('Y-m-01', strtotime('first day of previous month'));
                // Get the end date of the previous month
                $end_date = date('Y-m-t', strtotime('last day of previous month'));
                break;
            case 'quarterly':
                // Calculate the start date of the current quarter
                $quarter = ceil(date('n') / 3);
                $start_month = ($quarter - 1) * 3 + 1;
                $start_date = date('Y-m-01', mktime(0, 0, 0, $start_month, 1));
                // Calculate the end date of the current quarter
                $end_month = $start_month + 2;
                $end_date = date('Y-m-t', mktime(0, 0, 0, $end_month, 1));
                break;
            case 'half_yearly':
                // Calculate the start date of the current half year
                $month = date('n');
                $start_date = ($month <= 6) ? date('Y-01-01') : date('Y-07-01');
                // Calculate the end date of the current half year
                $end_date = ($month <= 6) ? date('Y-06-t') : date('Y-12-31');
                break;
            case 'yearly':
                // Get the start date of the current year
                $start_date = date('Y-01-01');
                // Get the end date of the current year
                $end_date = date('Y-12-31');
                break;
        }

        return array(
            'start_date' => $start_date,
            'end_date' => $end_date
        );
    }

    public function get_start_and_end_dates_of_month_by_attendence($range)
    {
        // Handle different scenarios based on the input range
        switch ($range) {
            case 'daily':
                // Get the start date of today
                $start_date = date('Y-m-d');
                // Get the end date of today (same as start date)
                $end_date = date('Y-m-d');
                break;
            case 'weekly':
                // Get the start date of the current week (Monday)
                $start_date = date('Y-m-d', strtotime('monday this week'));
                // Get the end date of the current week (Sunday)
                $end_date = date('Y-m-d', strtotime('sunday this week'));
                break;
            case 'current_month':
                // Get the start date of the current month
                $start_date = date('Y-m-01');
                // Get the end date of the current month
                $end_date = date('Y-m-t');
                break;
            case 'yearly':
                // Get the start date of the current year
                $start_date = date('Y-01-01');
                // Get the end date of the current year
                $end_date = date('Y-12-31');
                break;
            default:
                // Default case to handle unknown ranges
                $start_date = null;
                $end_date = null;
                break;
        }

        return array(
            'start_date' => $start_date,
            'end_date' => $end_date
        );
    }


    /* To check the lat long inside the polygon or not */
    public function pointInPolygon($point, $polygon)
    {
        $x = $point['latitude'];
        $y = $point['longitude'];

        $inside = false;
        $verticesCount = count($polygon);
        for ($i = 0, $j = $verticesCount - 1; $i < $verticesCount; $j = $i++) {
            // pr($polygon,1);
            $xi = $polygon[$i][1];
            $yi = $polygon[$i][0];
            $xj = $polygon[$j][1];
            $yj = $polygon[$j][0];

            $intersect = (($yi > $y) != ($yj > $y)) && ($x < ($xj - $xi) * ($y - $yi) / ($yj - $yi) + $xi);
            if ($intersect) {
                $inside = !$inside;
            }
        }

        return $inside;
    }

    /* to convert hexa to binary */
    public function generateByteStream($data)
    {
        $byteStream = "";

        // Start of Frame
        $byteStream .= hex2bin(substr($data["start_of_frame"], 2));

        // Payload Length
        $byteStream .= chr($data["payload_length"]);

        // Message Type
        $byteStream .= $data["message_type"];

        // Timestamp
        $timestampBytes = pack("N", $data["timestamp"]);
        $byteStream .= $timestampBytes;

        // Sound Feedback
        $byteStream .= chr($data["sound_feedback"]);

        // Sound Duration
        $byteStream .= chr($data["sound_duration"]);

        // Haptic Feedback
        $byteStream .= chr($data["haptic_feedback"]);

        // Haptic Duration
        $byteStream .= chr($data["haptic_duration"]);

        // Time Interval
        $byteStream .= pack("N", $data["time_interval"]);

        // End of Frame
        $byteStream .= hex2bin(substr($data["end_of_frame"], 2));

        return $byteStream;
    }

    /* to send a curl request to sendmail api*/
    public function curlCall($data)
    {
        // Initialize multi-curl
        $mh = curl_multi_init();

        // Array to store cURL handles
        $handles = [];

        // Create a new cURL handle for the request
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, base_url('api/sendemail'));
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); // Set to true to not wait for response
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(['data' => $data]));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);

        // Add the cURL handle to the multi-curl handle
        curl_multi_add_handle($mh, $ch);

        // Add the cURL handle to the array
        $handles[] = $ch;

        // Execute requests asynchronously
        do {
            // Execute the multi-curl requests
            curl_multi_exec($mh, $running);

            // Wait for activity on any curl_multi connection
            curl_multi_select($mh);

            // Check for completed requests
            while ($info = curl_multi_info_read($mh)) {
                // Remove the handle from the multi-curl handle
                curl_multi_remove_handle($mh, $info['handle']);
                // Close the handle
                curl_close($info['handle']);
            }
        } while ($running > 0);

        // Close the multi-curl handle
        curl_multi_close($mh);

        return true;
    }

    /* to add a device log activity */
    public function device_log_activity($deviceId = '', $activity = '', $oldData = [], $newData = [])
    {
        $changes = [];
        if ($activity == 'update') {
            $keys = array_intersect(array_keys($oldData), array_keys($newData));
            $changes = array_reduce($keys, function ($acc, $key) use ($oldData, $newData) {
                if ($oldData[$key] !== $newData[$key]) {
                    if (!in_array($key, ['dtAddedDate', 'iAddedBy', 'dtModifiedDate', 'iModifiedBy'])) {
                        $acc[$key] = ['old' => $oldData[$key], 'new' => $newData[$key]];
                    }
                }
                return $acc;
            }, []);
        }
        if (!empty($changes)) {
            $data = [
                'iDeviceId' => $deviceId,
                'vActivityName' => $activity,
                'tJson' => !empty($changes) ? json_encode($changes) : '',
                'iAddedBy' => $this->CI->session->userdata('iUserId'),
                'dtAddedDate' => date('Y-m-d H:i:s'),
            ];
            if (!empty($data)) {
                $this->CI->db->insert('device_log', $data);
            }
        }
    }

    /* to add a cron log */
    public function add_cron_log_activity($cron_name = '', $res = [])
    {
        $data = [
            'vCronName' => $cron_name,
            'tResponse' => json_encode($res),
            'dtStartTime' => date('Y-m-d H:i:s'),
        ];

        $this->CI->db->insert('cron_log', $data);
        $last_insert_id = $this->CI->db->insert_id();

        return $last_insert_id;
    }

    /* to update a cron log */
    public function update_cron_log_activity($cron_log_id, $res = [])
    {
        $data = [
            'tResponse' => json_encode($res),
            'dtEndTime' => date('Y-m-d H:i:s'),
        ];

        $this->CI->db->where('iCronLogId', $cron_log_id);
        $this->CI->db->update('cron_log', $data);
    }

    /**
     * Logs changes in entity data to the activity log.
     * Records changes for UPDATE actions, excluding specific fields,
     * and inserts a log entry into the database.
     */
    public function activity_log($entity_action, $entity_type, $entity_id, $oldData = [], $newData = [])
    {
        $changes = $log_insert_arr = [];

        if ($entity_action == 'UPDATE') {
            $keys = array_intersect(array_keys($oldData), array_keys($newData));
            $changes = array_reduce($keys, function ($acc, $key) use ($oldData, $newData) {
                if ($oldData[$key] !== $newData[$key]) {
                    if (!in_array($key, ['dtAddedDate', 'iAddedBy', 'dtModifiedDate', 'iModifiedBy'])) {
                        $acc[$key] = ['old' => $oldData[$key], 'new' => $newData[$key]];
                    }
                }
                return $acc;
            }, []);

            if (empty($changes)) {
                return true;
            }
        }

        $log_insert_arr = [
            'vEntityType' => $entity_type,
            'iEntityId' => $entity_id,
            'vEntityAction' => $entity_action,
            'tEntityJson' => !empty($changes) ? json_encode($changes) : '',
            'iAddedBy' => !empty($newData['iModifiedBy']) ? $newData['iModifiedBy'] : $newData['iAddedBy'],
            'dtAddedDate' => date('Y-m-d H:i:s'),
        ];

        if (!empty($log_insert_arr)) {
            $this->CI->db->insert('activity_log', $log_insert_arr);
        }
    }

    /* Encrypts data using AES-256-CBC and encodes it in a Base64 URL-safe format. */
    public function encrypt($data)
    {
        $encryption_key = 'your-encryption-key-here'; // Use a securely generated key
        $iv_length = openssl_cipher_iv_length('aes-256-cbc');
        $iv = openssl_random_pseudo_bytes($iv_length);
        $encrypted = openssl_encrypt($data, 'aes-256-cbc', $encryption_key, 0, $iv);
        $encrypted = base64url_encode($encrypted . '::' . $iv);
        return $encrypted;
    }

    /* Decrypts data encoded in Base64 URL-safe format using AES-256-CBC. */
    public function decrypt($encrypted_data)
    {
        $encryption_key = 'your-encryption-key-here'; // Use the same key as in the encryption function
        list($encrypted, $iv) = array_pad(explode('::', base64url_decode($encrypted_data), 2), 2, null);
        $decrypted = openssl_decrypt($encrypted, 'aes-256-cbc', $encryption_key, 0, $iv);
        return $decrypted;
    }

    //to maintain password log
    public function password_log($user_id, $old_password, $new_password)
    {
        $password_data = [
            'iUserId' => $user_id,
            'vOldPassword' => $old_password,
            'vNewPassword' => $new_password
        ];

        $this->CI->db->insert('password_log', $password_data);
    }

    /* to generate a transaction id */
    public function generate_invoice_transaction_id()
    {
        // Generate a random ID between 000111 and 999999
        $id = rand(111, 999999);
        $id = str_pad($id, 6, '0', STR_PAD_LEFT);

        // Prefix the transaction ID
        $transaction_id = $this->CI->config->item('TRANSACTION_ID_PREFIX') . $id;

        // Check if the generated ID already exists in the database
        $this->CI->db->select('vTransactionId');
        $this->CI->db->from('billing_master');
        $this->CI->db->where('vTransactionId', $transaction_id);
        $query = $this->CI->db->get();

        // If the ID exists, recursively generate a new one
        if ($query->num_rows() > 0) {
            return $this->generate_invoice_transaction_id();
        }

        // Return the unique transaction ID
        return $transaction_id;
    }

    public function calculate_days_between_dates($startDate, $endDate)
    {
        // Create DateTime objects from the given dates
        $start = new DateTime($startDate);
        $end = new DateTime($endDate);

        // Calculate the difference between the two dates
        $interval = $start->diff($end);

        // Return the number of days
        return $interval->days;
    }
}
