<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Emergency_alert extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('emergency_alert_model');

        $this->module = 'api';
    }

    /**
     * Method: _request_params
     * 
     * Retrieves and merges request parameters from both GET and POST methods.
     * Verifies JWT token for authentication.
     */
    public function _request_params()
    {
        $this->params_arr = array_merge($this->input->get(NULL, TRUE) ?? [], $this->input->post(NULL, TRUE) ?? []);
        $key = $this->jwt->getRequestJWTToken();
        $result = $this->jwt->verifyJWTToken('', $key);
        if ($result['success'] != 1) {
            $response['status'] = 'logout';
            $response['message'] = $result['message'];
            $response['token_status'] = $result['token_status'];
            echo json_encode($response);
            header("Content-Type:application/json");
            exit;
        }
        $this->params_arr = array_merge($this->params_arr, $result['payload']);
    }

    // Sends emergency alert messages to users at a specified jobsite.
    public function index()
    {
        $response = $user_message = [];
        try {
            $this->_request_params();
            $user_id = $this->params_arr['token_userid'];
            $user_role = $this->params_arr['token_rolecode'];
            $admin_id = $this->params_arr['token_admin_id'];
            $jobsite_id  = isset($this->params_arr['jobsite_id']) ? $this->params_arr['jobsite_id'] : '';
            $message_type  = isset($this->params_arr['message_type']) ? $this->params_arr['message_type'] : '';
            $timestamp  = isset($this->params_arr['timestamp']) ? $this->params_arr['timestamp'] : '';
            $sound_feedback  = isset($this->params_arr['sound_feedback']) ? $this->params_arr['sound_feedback'] : '';
            $sound_duration  = isset($this->params_arr['sound_duration']) ? $this->params_arr['sound_duration'] : '';
            $haptic_feedback  = isset($this->params_arr['haptic_feedback']) ? $this->params_arr['haptic_feedback'] : '';
            $haptic_duration  = isset($this->params_arr['haptic_duration']) ? $this->params_arr['haptic_duration'] : '';

            $this->validateInput($user_id, $jobsite_id, $message_type, $timestamp, $sound_feedback, $sound_duration, $haptic_feedback, $haptic_duration);

            $time_interval = $this->emergency_alert_model->get_time_interval($user_id, $user_role, $admin_id);
            $users = $this->emergency_alert_model->get_users($jobsite_id);
            $data = [
                "start_of_frame" => "0xAA",
                "payload_length" => 45,
                "message_type" => (string)$message_type,
                "timestamp" => (int)$timestamp,
                "sound_feedback" => (int)$sound_feedback,
                "sound_duration" => (int)$sound_duration,
                "haptic_feedback" => (int)$haptic_feedback,
                "haptic_duration" => (int)$haptic_duration,
                "time_interval" => (int)$time_interval['iDeviceResponseInterval'],
                "end_of_frame" => "0x55AA",
            ];

            $message = $this->general->generateByteStream($data);
            $message = bin2hex($message);
            foreach ($users as $user) {

                $insertdata[] = [
                    'vJobsiteId' => $jobsite_id,
                    'vMessageType' => $message_type,
                    'vTimeStamp' => $timestamp,
                    'vSoundFeedback' => $sound_feedback,
                    'vSoundDuration' => $sound_duration,
                    'vHapticFeedback' => $haptic_feedback,
                    'vHapticDuration' => $haptic_duration,
                    'iAddedBy' => $user_id,
                    'iUserId' => $user['iUserId'],
                    'iDeviceId' => $user['iTrackingDeviceId'],
                    'vTimeInterval' => $time_interval['iDeviceResponseInterval'],
                    'tMessage' => json_encode($message)
                ];

                $clientIp = $user['vClientIp'];
                $user_message[] = [
                    'message' => $message,
                    'clientIp' => $clientIp
                ];
            }

            $curl = curl_init();

            curl_setopt_array($curl, array(
                CURLOPT_URL => $this->config->item('EMERGENCY_ALERT_URL'),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => json_encode(($user_message)),
                CURLOPT_HTTPHEADER => array(
                    'Content-Type: application/json'
                ),
            ));

            $response = curl_exec($curl);

            curl_close($curl);

            $this->db->insert_batch('emergency_alert', $insertdata);


            $response = [
                'status' => 'success',
                'message' => 'Emergency alert sended successfully',
            ];
        } catch (Exception $e) {
            $response = [
                'status' => 'fail',
                'message' => $e->getMessage(),
            ];
        }
        $this->output->set_content_type('application/json')->set_output(json_encode($response));
    }

    // Validates input parameters.
    public function validateInput($user_id, $jobsite_id, $message_type, $timestamp, $sound_feedback, $sound_duration, $haptic_feedback, $haptic_duration)
    {
        if (empty($user_id)) {
            throw new Exception('Token is not valid');
        }

        $userExists = $this->emergency_alert_model->check_user($user_id);
        if (!$userExists) {
            throw new Exception('User not found');
        }

        if (empty($jobsite_id) || empty($message_type) || empty($timestamp) || empty($sound_feedback) || empty($sound_duration) || empty($haptic_feedback) || empty($haptic_duration)) {
            throw new Exception("All fields are required");
        }
    }
}
