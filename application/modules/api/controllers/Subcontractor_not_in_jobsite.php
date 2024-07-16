<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Subcontractor_not_in_jobsite extends MX_Controller
{
    private $params_arr = [];

    public function __construct()
    {
        parent::__construct();
        $this->load->model('subcontractor_not_in_jobsite_model');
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
     * Retrieves subcontractors not assigned to a specific jobsite.
     * Validates the input parameters.
     * Checks if the provided jobsite exists.
     * Fetches subcontractors not assigned to the specified jobsite.
     * Returns the list of subcontractors if found.
     * Throws an exception if no subcontractors are found.
     */

    public function index()
    {
        $response = $data = [];
        try {
            $this->_request_params();
            $user_id = $this->params_arr['token_userid'];
            $user_role = $this->params_arr['token_rolecode'];
            $admin_id = $this->params_arr['token_admin_id'];
            $jobsite_id  = isset($this->params_arr['jobsite_id']) ? $this->params_arr['jobsite_id'] : '';

            $jobsiteExists = $this->subcontractor_not_in_jobsite_model->check_jobsite($jobsite_id);
            if (!$jobsiteExists) {
                throw new Exception('Jobsite not found');
            }

            $subcontractors = $this->subcontractor_not_in_jobsite_model->get_subcontractor($user_role, $user_id, $admin_id, $jobsite_id);

            if (!empty($subcontractors)) {
                $data['subcontractors'] = $subcontractors;
            } else {
                throw new Exception('No subcontractors found');
            }

            $response = [
                'status' => 'success',
                'message' => 'Subcontractors found successfully',
                'data' => $data
            ];
        } catch (Exception $e) {
            $response = [
                'status' => 'fail',
                'message' => $e->getMessage(),
            ];
        }
        $this->output->set_content_type('application/json')->set_output(json_encode($response));
    }
}
