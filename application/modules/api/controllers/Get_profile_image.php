<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Get_profile_image extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('get_profile_image_model');
        $this->_request_params();
        $this->module = 'api';
    }

    public function _request_params()
    {
        $this->params_arr = array_merge($this->input->get(NULL, TRUE) ?? [], $this->input->post(NULL, TRUE) ?? []);
    }

    /**
     * Index function to handle user login and OTP generation.
     * This function validates input parameters such as email and password.
     * If the provided email and password match a user in the database, it generates an OTP, updates the user's OTP field in the database, and sends the OTP to the user's registered email.
     */

    public function index()
    {
        $response = [];
        $image = '';
        try {

            $email = isset($this->params_arr['email']) ? $this->params_arr['email'] : '';

            $this->validate_input($email);

            $user_exists = $this->get_profile_image_model->get_user_image($email);
            if (!empty($user_exists)) {

                $image = isset($user_exists['vProfileImage']) ? get_image('users', $user_exists['vProfileImage'], '', 'url') : get_image('users', '', '', 'url');

                $response = [
                    'status' => 'success',
                    'message' => 'Image fetched successfully',
                    'imageUrl' => $image
                ];
            } else {
                throw new Exception('Invalid email');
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
    private function validate_input($email)
    {
        if (empty($email)) {
            throw new Exception('Email is required.');
        }

        if (!empty($email)) {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception('Invalid email format');
            }
        }
    }
}
