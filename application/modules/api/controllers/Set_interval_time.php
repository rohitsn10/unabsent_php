<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Set_interval_time extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('set_interval_time_model');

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

    /**
     * Index function for updating device time interval.
     * Retrieves necessary parameters from the request.
     * Validates the token user ID, user ID, timestamp, and time interval.
     * Generates the byte stream message for the device.
     * Retrieves user details for device information.
     */
    public function index()
    {
        $response = $user_message = [];
        try {
            $this->_request_params();
            $token_user_id = $this->params_arr['token_userid'];
            $user_id  = isset($this->params_arr['user_id']) ? $this->params_arr['user_id'] : '';
            $time_interval = isset($this->params_arr['time_interval']) ? $this->params_arr['time_interval'] : '';
            $timestamp = time();

            $this->validateInput($token_user_id, $user_id, $timestamp, $time_interval);

            $data = [
                "start_of_frame" => "0xAA",
                "payload_length" => 0,
                "message_type" => "2",
                "timestamp" => (int)$timestamp,
                "sound_feedback" => 0,
                "sound_duration" => 0,
                "haptic_feedback" => 0,
                "haptic_duration" => 0,
                "time_interval" => $time_interval,
                "end_of_frame" => "0x55AA",
            ];

            $message = $this->general->generateByteStream($data);
            $message = bin2hex($message);

            $user_details = $this->set_interval_time_model->get_user_details($user_id);

            $insertdata = [
                'vMessageType' => "2",
                'vTimeStamp' => $timestamp,
                'vSoundFeedback' => 0,
                'vSoundDuration' => 0,
                'vHapticFeedback' => 0,
                'vHapticDuration' => 0,
                'iDeviceId' => $user_details['iTrackingDeviceId'],
                'iAddedBy' => $token_user_id,
                'iUserId' => $user_id,
                'vTimeInterval' => $time_interval,
                'tMessage' => json_encode($message)
            ];

            $clientIp = $user_details['vClientIp'];
            $user_message[] = [
                'message' => $message,
                'clientIp' => $clientIp
            ];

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

            $this->set_interval_time_model->insert($insertdata);


            $response = [
                'status' => 'success',
                'message' => 'Device time interval updated succesfully',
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
    public function validateInput($token_user_id, $user_id, $timestamp, $time_interval)
    {
        if (empty($token_user_id)) {
            throw new Exception('Token is not valid');
        }

        $userExists = $this->set_interval_time_model->check_user($token_user_id);
        if (!$userExists) {
            throw new Exception('User not found');
        }

        if (empty($user_id) || empty($timestamp) || empty($time_interval)) {
            throw new Exception("All fields are required");
        }
    }
}
