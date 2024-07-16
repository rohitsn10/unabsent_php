<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Jobsiteusers extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('jobsiteusers_model');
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
     * Index function to retrieve and return users associated with a specific job site.
     * This function validates input parameters such as job site ID and subcontractor ID.
     * It fetches subcontractors, supervisors, and workers associated with the provided job site ID and subcontractor ID from the database.
     * If successful, it returns the lists of subcontractors, supervisors, and workers along with a success message. If no data found or any exceptions occur, it returns a failure status along with an appropriate error message.
     */
    public function index()
    {
        $response = [];
        try {
            $this->_request_params();
            $jobsite_id = isset($this->params_arr['jobsite_id']) ? $this->params_arr['jobsite_id'] : '';
            $subcontractor_id = isset($this->params_arr['subcontractor_id']) ? $this->params_arr['subcontractor_id'] : '';
            // $supervisor_id = isset($this->params_arr['supervisor_id']) ? $this->params_arr['supervisor_id'] : '';

            $this->validateInput($jobsite_id);

            $subcontractors = $this->jobsiteusers_model->get_jobsite_subcontractors($jobsite_id);
            $supervisors = $this->jobsiteusers_model->get_jobsite_supervisors($jobsite_id, $subcontractor_id);
            $workers = $this->jobsiteusers_model->get_jobsite_workers($jobsite_id, $subcontractor_id);

            $data = [
                'subcontractors' => $subcontractors,
                'supervisors' => $supervisors,
                'workers' => $workers
            ];

            $response = [
                'status' => 'success',
                'message' => 'Jobsite users fetched successfully',
                'data' => $data
            ];
        } catch (Exception $e) {
            $response = [
                'status' => 'fail',
                'message' => $e->getMessage(),
            ];
        }
        $this->output->set_content_type('application/json')->set_output(json_encode(replaceNullWithEmptyString($response)));
    }

    // Validates input parameters.
    public function validateInput($jobsite_id)
    {
        if (empty($jobsite_id)) {
            throw new Exception('Jobsite Id is required');
        }

        $jobsiteExists = $this->jobsiteusers_model->check_jobsite($jobsite_id);
        if (!$jobsiteExists) {
            throw new Exception('Jobsite not found');
        }
    }
}
