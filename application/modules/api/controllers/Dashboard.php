<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Dashboard extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('dashboard_model');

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

    // Retrieves dashboard data based on the user's role.
    // The dashboard data includes the total number of subcontractors, devices, users, and jobsites
    // depending on the user's role (main_contractor, admin, sub_contractor, or other).
    public function index()
    {
        $response = [];
        try {
            $this->_request_params();
            $user_id = $this->params_arr['token_userid'];
            $user_role = $this->params_arr['token_rolecode'];
            $admin_id = $this->params_arr['token_admin_id'];
            $totalSubcontractor = $totalDevice = $totalUser = $totalJobsite = 0;
            if (!empty($user_id)) {
                if ($user_role == 'main_contractor') {
                    $totalDevice = $this->dashboard_model->total_device($user_id, $user_role, $admin_id);
                    $totalSubcontractor = $this->dashboard_model->total_sub_contractor($user_id, $user_role, $admin_id);
                    $totalUser = $this->dashboard_model->total_user($user_id, $user_role, '');
                    $totalJobsite = $this->dashboard_model->total_jobsite($user_id, $user_role, $admin_id);
                } elseif ($user_role == 'admin') {
                    $totalSubcontractor = $this->dashboard_model->total_sub_contractor($user_id, $user_role, $admin_id);
                    $totalDevice = $this->dashboard_model->total_device($user_id, $user_role, $admin_id);
                    $totalUser = $this->dashboard_model->total_user($user_id, $user_role, $admin_id);
                    $totalJobsite = $this->dashboard_model->total_jobsite($user_id, $user_role, $admin_id);
                } elseif ($user_role == 'sub_contractor') {
                    $totalUser = $this->dashboard_model->total_user($user_id, $user_role, $admin_id);
                    $totalJobsite = $this->dashboard_model->total_jobsite($user_id, $user_role, $admin_id);
                } else {
                    $totalUser = $this->dashboard_model->total_jobsite_user($user_id);
                    $total_supervisor = !empty($totalUser['total_supervisor']) ? explode(',', $totalUser['total_supervisor']) : [];
                    $total_worker = !empty($totalUser['total_worker']) ? explode(',', $totalUser['total_worker']) : [];
                    $totalUser = count(array_unique(array_merge($total_supervisor, $total_worker)));

                    $totalJobsite = $this->dashboard_model->total_jobsite($user_id, $user_role, $admin_id);
                }

                $data = [
                    'totalSubcontractor' => $totalSubcontractor,
                    'totalDevice' => $totalDevice,
                    'totalUser' => $totalUser,
                    'totalJobsite' => $totalJobsite
                ];

                $response = [
                    'status' => 'success',
                    'message' => 'Data fetched successfully',
                    'data' => $data
                ];
            } else {
                throw new Exception('Token is not valid');
            }
        } catch (Exception $e) {
            $response = [
                'status' => 'fail',
                'message' => $e->getMessage(),
            ];
        }
        $this->output->set_content_type('application/json')->set_output(json_encode($response));
    }
}
