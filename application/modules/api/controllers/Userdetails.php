<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Userdetails extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('userdetails_model');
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
     * Fetches user details along with associated jobsites based on the user's role.
     * Retrieves the user ID from the request parameters.
     * Retrieves the user's role.
     * Retrieves user details including image.
     * Depending on the user's role:
     *   - For supervisors, fetches jobsites supervised by the user.
     *   - For workers, fetches jobsites associated with the user.
     * Constructs response data with user details and associated jobsites.
     * Returns a success response with the fetched data if user details are found.
     * Throws an exception if user details are not found.
     */

    public function index()
    {
        $response = $jobsites = $workers = [];
        try {
            $this->_request_params();
            $user_id = isset($this->params_arr['user_id']) ? $this->params_arr['user_id'] : '';
            $userRole = $this->userdetails_model->get_user_role($user_id);
            $user = $this->userdetails_model->get_details($user_id);
            if (!empty($user)) {
                $user['image'] = get_image('users', $user['image'], '', 'url');

                switch ($userRole) {
                    case 'supervisor':
                        $jobsites = $this->userdetails_model->get_supervisor_jobsites($user_id);
                        break;
                    case 'worker':
                        $jobsites = $this->userdetails_model->get_worker_jobsites($user_id);
                        break;
                }

                $data = [
                    'userdetails' => $user,
                    'jobsites' => $jobsites,
                ];

                $response = [
                    'status' => 'success',
                    'message' => 'User details fetched successfully',
                    'data' => $data
                ];
            } else {
                throw new Exception('User not found');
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
    public function validateInput($user_id)
    {
        if (empty($user_id)) {
            throw new Exception('User Id is required');
        }

        $userExists = $this->userlist_model->check_user($user_id);
        if (!$userExists) {
            throw new Exception('User not found');
        }
    }
}
