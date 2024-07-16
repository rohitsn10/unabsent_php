<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Jobsitelist extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('jobsitelist_model');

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
     * Index function to retrieve and return a paginated list of job sites based on user role and ID.
     * This function validates input parameters, such as user ID, user role, admin ID, page number, and limit.
     * It fetches the job site list from the database based on the provided parameters and returns it in a paginated format.
     * If successful, it returns the paginated job site list along with a success message. If no data found or any exceptions occur, it returns a failure status along with an appropriate error message.
     */

    public function index()
    {

        $response = [];
        try {
            $this->_request_params();
            $user_id = $this->params_arr['token_userid'];
            $user_role = $this->params_arr['token_rolecode'];
            $admin_id = $this->params_arr['token_admin_id'];
            $page = isset($this->params_arr['page']) ? intval($this->params_arr['page']) : 1;
            $limit = isset($this->params_arr['limit']) ? intval($this->params_arr['limit']) : $this->config->item('RECORD_PER_PAGE');
            $this->validateInput($user_id, $user_role);

            $offset = ($page - 1) * $limit;

            $jobsite = $this->jobsitelist_model->get_jobsite($user_id, $user_role, $admin_id, $limit, $offset);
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
    public function validateInput($user_id, $user_role)
    {
        if (empty($user_id) || empty($user_role)) {
            throw new Exception('Token is not valid');
        }

        $userExists = $this->jobsitelist_model->check_user($user_id);
        if (!$userExists) {
            throw new Exception('User not found');
        }
    }
}
