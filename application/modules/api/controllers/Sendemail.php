<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Sendemail extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->_request_params();
        $this->module = 'api';
    }

    public function _request_params()
    {
        $this->params_arr = array_merge($this->input->get(NULL, TRUE) ?? [], $this->input->post(NULL, TRUE) ?? []);
    }

    /**
     * Index function for sending an email.
     * Retrieves email data from the request parameters.
     * Sends the email using the specified email template.
     * Returns a success status and message upon successful email sending.
     * If no data is found or any exceptions occur during the process, returns a failure status along with an error message.
     */

    public function index()
    {
        $response = [];

        try {
            $data = isset($this->params_arr['data']) ? $this->params_arr['data'] : [];
            if (!empty($data)) {

                $email_template = isset($data['email_template']) ? $data['email_template'] : 'LOGIN_PASSWORD';
                $this->general->sendMail($data, $email_template, $this->params_arr);

                $response = [
                    'status' => 'success',
                    'message' => 'Email sent successfully.'
                ];
            } else {
                throw new Exception('No data found');
            }
        } catch (Exception $e) {
            $response = [
                'status' => 'fail',
                'message' => $e->getMessage()
            ];
        }

        $this->output->set_content_type('application/json')->set_output(json_encode($response));
    }
}
