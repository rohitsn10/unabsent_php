<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Supervisorlist extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('supervisorlist_model');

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
     * Retrieves the list of supervisors associated with a user.
     * Validates the input parameters.
     * Fetches the supervisors for the specified user.
     * Returns the list of supervisors if found.
     * Throws an exception if no supervisors are available.
     */

    public function index()
    {
        $response = [];
        try {
            $this->_request_params();
            $user_id = $this->params_arr['token_userid'];


            $this->validateInput($user_id);
            $supervisor = $this->supervisorlist_model->get_supervisor($user_id);
            if (!empty($supervisor)) {
                $data = [
                    'supervisorlist' => $supervisor
                ];

                $response = [
                    'status' => 'success',
                    'message' => 'Supervisor list fetched successfully',
                    'data' => $data
                ];
            } else {
                throw new Exception('No supervisor available');
            }
        } catch (Exception $e) {
            $response = [
                'status' => 'fail',
                'message' => $e->getMessage(),
            ];
        }
        $this->output->set_content_type('application/json')->set_output(replaceNullWithEmptyString(json_encode($response)));
    }

    // Validates input parameters.
    public function validateInput($user_id)
    {
        if (empty($user_id)) {
            throw new Exception('Token is not valid');
        }

        $userExists = $this->supervisorlist_model->check_user($user_id);
        if (!$userExists) {
            throw new Exception('User not found');
        }
    }
}
