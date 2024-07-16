<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Userlist_attendance extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('userlist_attendance_model');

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
     * Fetches a list of users associated with a specific jobsite, optionally filtered by search criteria.
     * Retrieves the jobsite ID and search query from the request parameters.
     * Sets default values for page and limit parameters.
     * Validates the jobsite ID.
     * Calculates the offset based on the page and limit.
     * Throws an exception if no users are found.
     */

    public function index()
    {
        $response = [];
        try {
            $this->_request_params();
            $jobsite_id = isset($this->params_arr['jobsite_id']) ? $this->params_arr['jobsite_id'] : '';
            $subcontractor_id = isset($this->params_arr['subcontractor_id']) ? $this->params_arr['subcontractor_id'] : '';

            $search = isset($this->params_arr['search']) ? $this->params_arr['search'] : "";
            $page = isset($this->params_arr['page']) ? intval($this->params_arr['page']) : 1;
            $limit = isset($this->params_arr['limit']) ? intval($this->params_arr['limit']) : $this->config->item('RECORD_PER_PAGE');

            $this->validateInput($jobsite_id,$subcontractor_id);

            $offset = ($page - 1) * $limit;
            $userlist = $this->userlist_attendance_model->get_userlist($jobsite_id, $subcontractor_id, $limit, $offset, $search);
            $totalUser = $this->userlist_attendance_model->get_userlist_count($jobsite_id,$subcontractor_id,$search);
            if (!empty($userlist)) {

                foreach ($userlist as &$user) {
                    $user['image'] = get_image('users', $user['image'], '', 'url');
                }

                $data = [
                    'total_users' => $totalUser,
                    'userlist' => $userlist
                ];

                $response = [
                    'status' => 'success',
                    'message' => 'User list fetched successfully',
                    'data' => $data
                ];
            } else {
                throw new Exception('No users found');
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
    public function validateInput($jobsite_id,$subcontractor_id)
    {
        if (empty($jobsite_id)) {
            throw new Exception('Jobsite is required');
        }

        if (empty($subcontractor_id)) {
            throw new Exception('Subcontractor is required');
        }

        $jobsiteExists = $this->userlist_attendance_model->check_jobsite($jobsite_id);
        if (!$jobsiteExists) {
            throw new Exception('User not found');
        }
    }
}
