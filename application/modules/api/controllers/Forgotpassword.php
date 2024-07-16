<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Forgotpassword extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('forgotpassword_model');
        $this->_request_params();
        $this->module = 'api';
    }

    public function _request_params()
    {
        $this->params_arr = array_merge($this->input->get(NULL, TRUE) ?? [], $this->input->post(NULL, TRUE) ?? []);
    }

    // Validates the request parameters and handles the forgot password functionality.
    public function index()
    {
        $response = $details = $emailData = [];
        $message = '';
        try {

            $email = isset($this->params_arr['email']) ? $this->params_arr['email'] : '';
            $otp = isset($this->params_arr['otp']) ? $this->params_arr['otp'] : '';
            $new_password = isset($this->params_arr['new_password']) ? $this->params_arr['new_password'] : '';
            $confirm_password = isset($this->params_arr['confirm_password']) ? $this->params_arr['confirm_password'] : '';

            $this->validate_input($email);

            $email_exists = $this->forgotpassword_model->check_email_exists($email);
            $old_password = $email_exists['vPassword'];

            $user_id = $this->forgotpassword_model->get_user_id($email);
            $old_passwords_data = $this->forgotpassword_model->get_old_passwords($user_id['iUserId']);

            foreach ($old_passwords_data as $password_entry) {
                if (in_array($new_password, $password_entry)) {
                    throw new Exception('You can\'t use your previous passwords');
                }
            }

            if ($email_exists) {

                if (empty($otp)) {
                    $otp = generateOTP();

                    $details = ['vOtp' => $otp];

                    $this->forgotpassword_model->update($details, $email);

                    $name = $email_exists['vFullName'];
                    $user_id = $email_exists['iUserId'];

                    $emailData = [
                        'email' => $email,
                        'vName' => $name,
                        'RESET_CODE' => $otp,
                        'iReceiverId' => $user_id,
                        'iEntityId' => $user_id,
                        'vEntityType' => 'forgot_password',
                        'email_template' => 'FORGOT_PASSWORD'
                    ];

                    $email_result = $this->general->curlCall($emailData);

                    if ($email_result) {
                        $message = 'Email sent successfully';
                    } else {
                        $message = 'Failed to send email.';
                    }
                } else {
                    $otp = $this->forgotpassword_model->check_otp($email, $otp);
                    if ($otp) {
                        if (!empty($new_password) && $new_password === $confirm_password) {
                            $details = [
                                'vPassword' => $new_password,
                                'iForceToChangePassword' => 1,
                                'dtLastModifiedDate' => date('Y-m-d'),
                                'vOtp' => null
                            ];
                            $this->forgotpassword_model->update($details, $email);
                            $this->general->password_log($user_id['iUserId'], $old_password, $new_password);

                            $message = 'Password changed successfully';
                        } else {
                            throw new Exception('New password and confirm password do not match.');
                        }
                    } else {
                        throw new Exception('Incorrect Otp');
                    }
                }
                $response = [
                    'status' => 'success',
                    'message' => $message
                ];
            } else {
                throw new Exception('Email does not exists');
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
    private function validate_input($email)
    {
        if (empty($email)) {
            throw new Exception('Email is required.');
        }
    }
}
