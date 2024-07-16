<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Add_update_jobsite extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('add_update_jobsite_model');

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

    // Main entry point for updating jobsite details.
    public function index()
    {
        $response = $details = [];
        try {
            $this->_request_params();
            $token_user_id = $this->params_arr['token_userid'];

            $jobsite_id  = isset($this->params_arr['jobsite_id']) ? $this->params_arr['jobsite_id'] : '';
            $subcontractor_id  = isset($this->params_arr['subcontractor_id']) ? $this->params_arr['subcontractor_id'] : '';
            $supervisor_id  = isset($this->params_arr['supervisor_id']) ? $this->params_arr['supervisor_id'] : '';
            $worker_id  = isset($this->params_arr['worker_id']) ? $this->params_arr['worker_id'] : '';

            $this->validateInput($subcontractor_id, $token_user_id, $jobsite_id);


            $details = [
                'vSubContractor' => $subcontractor_id,
                'iModifiedBy' => $token_user_id
            ];

            if (!empty($supervisor_id)) {
                $details['vSupervisor'] = $supervisor_id;
            }
            if (!empty($worker_id)) {
                $details['vWorker'] = $worker_id;
            }
            $oldData = $this->add_update_jobsite_model->get_jobsite_details($jobsite_id);
            $this->general->activity_log("UPDATE", "JOBSITE", $jobsite_id, $oldData, $details);
            $this->add_update_jobsite_model->update($details, $jobsite_id);

            $response = [
                'status' => 'success',
                'message' => 'Jobsite updated successfully',
            ];
        } catch (Exception $e) {
            $response = [
                'status' => 'fail',
                'message' => $e->getMessage(),
            ];
        }
        $this->output->set_content_type('application/json')->set_output(json_encode($response));
    }

    // Validates the input parameters 
    public function validateInput($subcontractor_id, $token_user_id, $jobsite_id)
    {

        if (empty($token_user_id)) {
            throw new Exception('Token is not valid');
        }

        if (empty($subcontractor_id) || empty($jobsite_id)) {
            throw new Exception('All fields are required');
        }

        $userExists = $this->add_update_jobsite_model->check_user($token_user_id);
        if (!$userExists) {
            throw new Exception('User not found');
        }
    }
}
