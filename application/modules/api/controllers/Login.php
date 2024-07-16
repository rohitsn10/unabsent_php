<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Login extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('login_model');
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
        $response = $data = $emailData = [];
        $message = '';
        try {

            $email = isset($this->params_arr['email']) ? $this->params_arr['email'] : '';
            $password = isset($this->params_arr['password']) ? $this->params_arr['password'] : '';
            $resend_otp = isset($this->params_arr['resend_otp']) ? $this->params_arr['resend_otp'] : '';
            $terms = isset($this->params_arr['terms']) ? $this->params_arr['terms'] : '';

            $this->validate_input($email, $password,$terms);

            $user_exists = $this->login_model->get_user($email, $password);
            if (!empty($user_exists)) {

                $data = [
					'iIsDataConsentAgreed' => 1,
					'dtConsentDate' => date('Y-m-d H:i:S'),
				];

				$where = ['iUserId' => $user_exists['iUserId'] ,'iWebDataConsent' => 0 ];
				$this->login_model->updateData('user_master', $data , $where);

                $otp = generateOTP();

                $data = [
                    'vMobileOtp'   => $otp
                ];

                $this->login_model->update($email, $data);

                $emailData = [
                    'email' => $email,
                    'Email' => $email,
                    'vName' => $user_exists['vFullName'],
                    'Otp' => $otp,
                    'iReceiverId' => $user_exists['iUserId'],
                    'iEntityId' => $user_exists['iUserId'],
                    'vEntityType' => 'login_mobile',
                    'email_template' => 'LOGIN_OTP'
                ];

                $email_result = $this->general->curlCall($emailData);

                if ($email_result) {
                    $message = ($resend_otp == 1) ? 'OTP successfully resent to your registered email.' : 'OTP successfully sent to your registered email.';
                } else {
                    $message = 'Failed to send email.';
                }

                $response = [
                    'status' => 'success',
                    'message' => $message
                ];
            } else {
                throw new Exception('Email or password are incorrect');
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
    private function validate_input($email, $password, $terms)
    {
        if (empty($email) || empty($password) || empty($terms)) {
            throw new Exception('All fields are required.');
        }

        if (!empty($email)) {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) && !preg_match('/^[0-9]{10}$/', $email)) {
                throw new Exception('Invalid email or phone number format');
            }
        }
    }
}
