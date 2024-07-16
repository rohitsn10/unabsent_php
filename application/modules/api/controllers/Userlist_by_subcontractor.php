<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Userlist_by_subcontractor extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('userlist_by_subcontractor_model');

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
     * Retrieves worker and supervisor lists for a subcontractor.
     * Parses parameters for subcontractor ID, page, and limit.
     * Validates the subcontractor ID.
     * Fetches worker and supervisor lists.
     * Constructs response data if lists are found.
     * Throws exception if no data is found.
     */

    public function index()
    {
        $response = [];
        try {
            $this->_request_params();
            $subcontractor_id = isset($this->params_arr['subcontractor_id']) ? $this->params_arr['subcontractor_id'] : '';
            $page = isset($this->params_arr['page']) ? intval($this->params_arr['page']) : 1;
            $limit = isset($this->params_arr['limit']) ? intval($this->params_arr['limit']) : $this->config->item('RECORD_PER_PAGE');

            $this->validateInput($subcontractor_id);

            $offset = ($page - 1) * $limit;
            $workerlist = $this->userlist_by_subcontractor_model->get_userlist($subcontractor_id, $limit, $offset);
            $supervisorlist = $this->userlist_by_subcontractor_model->get_supervisorlist($subcontractor_id, $limit, $offset);
            if (!empty($workerlist) || !empty($supervisorlist)) {

                $data = [
                    'workerlist' => $workerlist,
                    'supervisorlist' => $supervisorlist
                ];

                $response = [
                    'status' => 'success',
                    'message' => 'User list fetched successfully',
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
            throw new Exception('Sub Contractor is required');
        }

        $jobsiteExists = $this->userlist_by_subcontractor_model->check_user($subcontractor_id);
        if (!$jobsiteExists) {
            throw new Exception('Sub Contractor not found');
        }
    }
}
