<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Splash extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('splash_model');

        $this->module = 'api';
    }

    public function _request_params()
    {
        $this->params_arr = array_merge($this->input->get(NULL, TRUE) ?? [], $this->input->post(NULL, TRUE) ?? []);
    }

    /**
     * Retrieves user data based on a JWT token.
     * Verifies the token's validity.
     * Checks if the token exists in the database.
     * Returns the token in the response upon success.
     * Throws an exception if the token is invalid or no user exists.
     */
    public function index()
    {
        $response = [];
        try {
            $this->_request_params();
            $key = $this->jwt->getRequestJWTToken();
            $result = $this->jwt->verifyJWTToken('', $key);
            if ($result['success'] != 1) {
                // $this->splash_model->update($key);
                throw new Exception($result['message']);
            }

            $token_userid = $result['payload']['token_userid'];
            $token = $this->splash_model->check_token($token_userid);

            if ($token) {
                $data = [
                    'token' => $key
                ];

                $response = [
                    'status' => 'success',
                    'message' => 'User data fetched successfully',
                    'data' => $data
                ];
            } else {
                throw new Exception("No User Exists");
            }
        } catch (Exception $e) {
            $response = [
                'status' => 'fail',
                'message' => $e->getMessage(),
            ];
        }
        $this->output->set_content_type('application/json')->set_output(json_encode(replaceNullWithEmptyString($response)));
    }
}
