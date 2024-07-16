<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Removeworker extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('removeworker_model');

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
     * Index function for removing a worker entry.
     * Validates the worker ID parameter.
     * Initiates the removal process upon successful validation.
     * Removes the worker entry from the database.
     * Returns a success status and message upon successful removal.
     * If any exceptions occur during the process, returns a failure status along with an error message.
     */

    public function index()
    {
        $response = [];
        try {
            $this->_request_params();
            $worker_id = isset($this->params_arr['worker_id']) ? $this->params_arr['worker_id'] : '';
            $this->validateInput($worker_id);

            $this->removeworker_model->remove_device($worker_id);

            $response = [
                'status' => 'success',
                'message' => 'Worker removed successfully',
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
    public function validateInput($worker_id)
    {
        if (empty($worker_id)) {
            throw new Exception('Worker Id is required');
        }

        $userExists = $this->removeworker_model->check_user($worker_id);
        if (!$userExists) {
            throw new Exception('Worker not found');
        }
    }
}
