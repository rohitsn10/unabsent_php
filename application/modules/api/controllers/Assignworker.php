<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Assignworker extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('assignworker_model');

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

    // This function assigns worker(s) to a supervisor.
    public function index()
    {
        $response = [];
        try {
            $this->_request_params();
            $supervisor_id = isset($this->params_arr['supervisor_id']) ? $this->params_arr['supervisor_id'] : '';
            $worker_id = isset($this->params_arr['worker_id']) ? $this->params_arr['worker_id'] : '';

            $this->validateInput($supervisor_id, $worker_id);

            $worker_id = explode(',', $worker_id);
            $this->assignworker_model->assign_worker($supervisor_id, $worker_id);

            $response = [
                'status' => 'success',
                'message' => 'Worker assigned successfully'
            ];
        } catch (Exception $e) {
            $response = [
                'status' => 'fail',
                'message' => $e->getMessage(),
            ];
        }
        $this->output->set_content_type('application/json')->set_output(json_encode(replaceNullWithEmptyString(($response))));
    }

    // Validates the input parameters 
    public function validateInput($supervisor_id, $worker_id)
    {
        if (empty($supervisor_id) && empty($worker_id)) {
            throw new Exception('All fields are required');
        }

        $userExists = $this->assignworker_model->check_user($supervisor_id);
        if (!$userExists) {
            throw new Exception('User not found');
        }

        $checkWorker = $this->assignworker_model->check_worker($worker_id);
        if ($checkWorker > 0) {
            throw new Exception('Worker is already assigned');
        }
    }
}
