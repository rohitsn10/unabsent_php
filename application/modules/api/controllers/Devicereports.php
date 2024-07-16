<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Devicereports extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('devicereports_model');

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

    // Retrieves device reports based on user role and date range.
    public function index()
    {
        $response = [];
        try {
            $this->_request_params();
            $user_id = $this->params_arr['token_userid'];
            $user_role = $this->params_arr['token_rolecode'];
            $admin_id = $this->params_arr['token_admin_id'];
            $range = isset($this->params_arr['range']) ? $this->params_arr['range'] : '';
            $page = isset($this->params_arr['page']) ? intval($this->params_arr['page']) : 1;
            $limit = isset($this->params_arr['limit']) ? intval($this->params_arr['limit']) : $this->config->item('RECORD_PER_PAGE');

            $this->validateInput($user_id, $user_role, $range);

            $offset = ($page - 1) * $limit;

            $start_date = $end_date = '';

            if (!empty($range)) {
                $range = $this->general->get_start_and_end_dates_of_month($range);
                $start_date = $range['start_date'];
                $end_date = $range['end_date'];
            }
            $details = $this->devicereports_model->get_device_details($user_id, $user_role, $admin_id, $start_date, $end_date, $limit, $offset);

            if (!empty($details)) {
                foreach ($details as &$detail) {
                    $detail['No. of time device switch off'] = '0';
                }
                $data = [
                    'details' => $details
                ];

                $response = [
                    'status' => 'success',
                    'message' => 'Device reports fetched successfully',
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
    public function validateInput($user_id, $user_role, $range)
    {
        if (empty($user_id) || empty($user_role)) {
            throw new Exception('Token is not valid');
        }

        $userExists = $this->devicereports_model->check_user($user_id);
        if (!$userExists) {
            throw new Exception('User not found');
        }

        if (!empty($range)) {
            $valid_ranges = ['current_month', 'previous_month', 'quarterly', 'half_yearly', 'yearly'];
            if (!empty($range) && !in_array($range, $valid_ranges)) {
                throw new Exception('Invalid range');
            }
        }
    }
}
