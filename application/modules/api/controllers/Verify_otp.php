<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Verify_otp extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('verify_otp_model');
        $this->_request_params();
        $this->module = 'api';
    }

    public function _request_params()
    {
        $this->params_arr = array_merge($this->input->get(NULL, TRUE) ?? [], $this->input->post(NULL, TRUE) ?? []);
    }

    /**
     * Authenticates a user with email and OTP, generates a JWT token,
     * and updates device details.
     */
    public function index()
    {
        $response = [];
        try {

            $email = isset($this->params_arr['email']) ? $this->params_arr['email'] : '';
            $otp = isset($this->params_arr['otp']) ? $this->params_arr['otp'] : '';
            $device_id = isset($this->params_arr['device_id']) ? $this->params_arr['device_id'] : '';
            $device_type = isset($this->params_arr['device_type']) ? $this->params_arr['device_type'] : '';
            $device_token = isset($this->params_arr['device_token']) ? $this->params_arr['device_token'] : '';
            $device_name = isset($this->params_arr['device_name']) ? $this->params_arr['device_name'] : '';
            $device_version = isset($this->params_arr['device_version']) ? $this->params_arr['device_version'] : '';
            $app_version = isset($this->params_arr['app_version']) ? $this->params_arr['app_version'] : '';

            $this->validate_input($email, $otp, $device_id, $device_type, $device_token, $device_name, $device_version, $app_version);

            $user_exists = $this->verify_otp_model->get_user($email, $otp);
            if (!empty($user_exists)) {
                $user_exists['token_image'] = isset($user_exists['token_image']) ? get_image('users', $user_exists['token_image'], '', 'url') : get_image('users', '', '', 'url');
                $user_exists['device_token'] = $device_token;
                $user_exists = replaceNullWithEmptyString($user_exists);
                $token = $this->jwt->createJWTToken($user_exists);
                $details = [
                    'iDeviceId' => $device_id,
                    'eDeviceType' => $device_type,
                    'tDeviceToken' => $device_token,
                    'tAccessToken' => $token,
                    'vDeviceName' => $device_name,
                    'vDeviceVersion' => $device_version,
                    'vAppVersion' => $app_version
                ];
                $this->verify_otp_model->update($email, $details);

                $response = [
                    'status' => 'success',
                    'message' => 'Login succesful',
                    'token' => $token
                ];
            } else {
                throw new Exception('Incorrect otp');
            }
        } catch (Exception $e) {
            $response = [
                'status' => 'fail',
                'message' => $e->getMessage(),
            ];
        }
        $this->output->set_content_type('application/json')->set_output(json_encode(replaceNullWithEmptyString(($response))));
    }

    // Validates input parameters.
    private function validate_input($email, $otp, $device_id, $device_type, $device_token, $device_name, $device_version, $app_version)
    {
        if (empty($email) || empty($otp) || empty($device_id) || empty($device_type) || empty($device_token) || empty($device_name) || empty($device_version) || empty($app_version)) {
            throw new Exception('All fields are required.');
        }

        if (!empty($email)) {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) && !preg_match('/^[0-9]{10}$/', $email)) {
                throw new Exception('Invalid email or phone number format');
            }
        }
    }
}
