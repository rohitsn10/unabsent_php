<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Contractorlist extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('contractorlist_model');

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

    //  Retrieves a list of contractors based on user role and pagination parameters.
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

            $offset = ($page - 1) * $limit;

            $this->validateInput($user_id, $user_role);

            $contractorlist = $this->contractorlist_model->get_list($user_id, $user_role, $admin_id, $limit, $offset);

            if (!empty($contractorlist)) {

                foreach ($contractorlist as &$contractor) {
                    $contractor['image'] = get_image('users', $contractor['image'], '', 'url');
                }

                $data = [
                    'contractorlist' => $contractorlist
                ];


                $response = [
                    'status' => 'success',
                    'message' => 'Contractor list fetched successfully',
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
        $this->output->set_content_type('application/json')->set_output(replaceNullWithEmptyString(json_encode($response)));
    }

    // Validates input parameters.
    public function validateInput($user_id, $user_role)
    {
        if (empty($user_id) || empty($user_role)) {
            throw new Exception('Token is not valid');
        }

        $userExists = $this->contractorlist_model->check_user($user_id);
        if (!$userExists) {
            throw new Exception('User not found');
        }
    }
}
