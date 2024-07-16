<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Changepassword extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('changepassword_model');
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

    //  Handles the process of changing user password.
    public function index()
    {
        $response = $details = $emailData = [];
        $message = '';
        try {

            $this->_request_params();
            $user_id = $this->params_arr['token_userid'];
            $old_password = isset($this->params_arr['old_password']) ? $this->params_arr['old_password'] : '';
            $new_password = isset($this->params_arr['new_password']) ? $this->params_arr['new_password'] : '';
            $confirm_password = isset($this->params_arr['confirm_password']) ? $this->params_arr['confirm_password'] : '';

            $this->validate_input($user_id, $old_password, $new_password, $confirm_password);

            $old_passwords_data = $this->changepassword_model->get_old_passwords($user_id);

            $password_exists = $this->changepassword_model->check_password($user_id, $old_password);

            foreach ($old_passwords_data as $password_entry) {
                if (in_array($new_password, $password_entry)) {
                    throw new Exception('You can\'t use your previous passwords');
                }
            }

            if ($password_exists) {
                if (!empty($new_password) && $new_password === $confirm_password) {

                    $details = [
                        'vPassword' => $new_password,
                        'iForceToChangePassword' => 1,
                        'dtLastModifiedDate' => date('Y-m-d')
                    ];

                    $this->changepassword_model->update($details, $user_id);
                    $this->general->password_log($user_id, $old_password, $new_password);


                    $emailData = [
                        'email' => $password_exists['vEmailId'],
                        'vName' => $password_exists['vFullName'],
                        'iReceiverId' => $user_id,
                        'iEntityId' => $user_id,
                        'vEntityType' => 'password_changed',
                        'email_template' => 'CHANGE_PASSWORD'
                    ];

                    $email_result = $this->general->curlCall($emailData);

                    if ($email_result) {
                        $message = 'Password changed successfully';
                    } else {
                        $message = 'Failed to send email.';
                    }

                    $response = [
                        'status' => 'success',
                        'message' => $message
                    ];
                } else {
                    throw new Exception('New password and confirm password does not matched');
                }
            } else {
                throw new Exception('Old password is incorrect');
            }
        } catch (Exception $e) {
            $response = [
                'status' => 'fail',
                'message' => $e->getMessage(),
            ];
        }
        $this->output->set_content_type('application/json')->set_output(json_encode($response));
    }

    // Validates input parameters.
    public function validate_input($user_id, $old_password, $new_password, $confirm_password)
    {
        if (empty($user_id)) {
            throw new Exception('Token is not valid');
        }

        $userExists = $this->changepassword_model->check_user($user_id);
        if (!$userExists) {
            throw new Exception('User not found');
        }

        if (empty($old_password) || empty($new_password) || empty($confirm_password)) {
            throw new Exception('All fields are required');
        }
    }
}
