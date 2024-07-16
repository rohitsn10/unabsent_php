<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Jobsite_details extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('jobsite_details_model');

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
     * Index function to retrieve and return lists of subcontractors, supervisors, and workers associated with a specific job site.
     * This function validates user input parameters, such as user ID and job site ID, and fetches the lists of subcontractors, supervisors, and workers from the database.
     * If successful, it returns the lists along with a success message. If any exceptions occur during the process, it returns a failure status along with an appropriate error message.
     */

    public function index()
    {
        $response = [];
        try {
            $this->_request_params();
            $user_id = $this->params_arr['token_userid'];
            $jobsite_id  = isset($this->params_arr['jobsite_id']) ? $this->params_arr['jobsite_id'] : '';

            $this->validateInput($user_id, $jobsite_id);

            $subcontractorlist = $this->jobsite_details_model->get_subcontractorlist($jobsite_id);
            $supervisorlist = $this->jobsite_details_model->get_supervisorlist($jobsite_id);
            $workerlist = $this->jobsite_details_model->get_workerlist($jobsite_id);

            $data = [
                'subcontractorlist' => $subcontractorlist,
                'supervisorlist' => $supervisorlist,
                'workerlist' => $workerlist
            ];

            $response = [
                'status' => 'success',
                'message' => 'User list fetched successfully',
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
    public function validateInput($user_id, $jobsite_id)
    {
        if (empty($user_id)) {
            throw new Exception('Token is not valid');
        }

        if (empty($jobsite_id)) {
            throw new Exception('Jobsite id is required');
        }

        $userExists = $this->jobsite_details_model->check_user($user_id);
        if (!$userExists) {
            throw new Exception('User not found');
        }

        $jobsiteExists = $this->jobsite_details_model->check_jobsite($jobsite_id);
        if (!$jobsiteExists) {
            throw new Exception('Jobsite not found');
        }
    }
}
