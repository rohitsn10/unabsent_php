<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Jobsite_list_subcontractor extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('jobsite_list_subcontractor_model');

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
     * Index function to retrieve and return a list of job sites associated with a subcontractor.
     * This function validates input parameters, such as subcontractor ID, and fetches the list of job sites from the database.
     * If successful, it returns the list of job sites along with a success message. If no data found or any exceptions occur, it returns a failure status along with an appropriate error message.
     */

    public function index()
    {

        $response = [];
        try {
            $this->_request_params();
            $subcontractor_id = $this->params_arr['subcontractor_id'];
            $this->validateInput($subcontractor_id);
            $jobsite = $this->jobsite_list_subcontractor_model->get_jobsite($subcontractor_id);
            if (!empty($jobsite)) {

                $data = [
                    'jobsitelist' => $jobsite
                ];

                $response = [
                    'status' => 'success',
                    'message' => 'Jobsite list fetched successfully',
                    'data' => $data
                ];
            } else {
                throw new Exception('No data found');
            }
        } catch (Exception $e) {
            $response = [
                'status' => 'fail',
                'message' => $e->getMessage(),
            ];
        }
        $this->output->set_content_type('application/json')->set_output(json_encode(replaceNullWithEmptyString($response)));
    }

    // Validates input parameters.
    public function validateInput($subcontractor_id)
    {
        if (empty($subcontractor_id)) {
            throw new Exception('Token is not valid');
        }

        $userExists = $this->jobsite_list_subcontractor_model->check_user($subcontractor_id);
        if (!$userExists) {
            throw new Exception('User not found');
        }
    }
}
