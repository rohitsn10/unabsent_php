<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Removedevice extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('removedevice_model');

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
     * Index function for removing a device associated with a user.
     * Validates the user ID parameter.
     * Initiates the removal process upon successful validation.
     */
    public function index()
    {
        $response = [];
        try {
            $this->_request_params();
            $user_id = isset($this->params_arr['user_id']) ? $this->params_arr['user_id'] : '';
            $this->validateInput($user_id);

            $this->removedevice_model->remove_device($user_id);

            $response = [
                'status' => 'success',
                'message' => 'Device removed successfully',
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
    public function validateInput($user_id)
    {
        if (empty($user_id)) {
            throw new Exception('User Id is required');
        }

        $userExists = $this->removedevice_model->check_user($user_id);
        if (!$userExists) {
            throw new Exception('User not found');
        }
    }
}
