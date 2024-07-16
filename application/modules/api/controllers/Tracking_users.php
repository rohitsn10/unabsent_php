<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Tracking_users extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('tracking_users_model');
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
     * Retrieves the list of tracking users for a specified jobsite.
     * Validates the input parameters, specifically the jobsite ID.
     * Retrieves all users associated with the given jobsite.
     * Determines whether each user is active or inactive based on their location and status.
     * Combines active and inactive users into separate arrays.
     * Returns the list of all users along with active and inactive user arrays.
     * Throws an exception if no users are found on the jobsite.
     */

    public function index()
    {
        $response = $active_users = $inactive_users = [];
        try {
            $this->_request_params();
            $jobsite_id = isset($this->params_arr['jobsite_id']) ? $this->params_arr['jobsite_id'] : '';

            $this->validateInput($jobsite_id);

            $all_users_data = $this->tracking_users_model->get_users($jobsite_id);
            if (!empty($all_users_data)) {
                foreach ($all_users_data as $val) {
                    $jobsite_address = $this->tracking_users_model->get_jobsite_address($jobsite_id);
                    $jobsite_cordinates = $jobsite_address['tJobAddress'];
                    $jobsite_cordinates = json_decode($jobsite_cordinates, true)['coordinates'][0];
                    $device_cord = [
                        'latitude' => $val['vLatitude'],
                        'longitude' => $val['vLongitude']
                    ];

                    $result = false;
                    if (!empty($val['vLatitude']) && !empty($jobsite_cordinates)) {
                        $result = $this->general->pointInPolygon($device_cord, $jobsite_cordinates);
                    }
                    if ($result && $val['dOutDate'] == '' && $val['dInDate'] != '') {
                        $val['is_active_user'] = 'true';
                        $active_users[] = $val;
                    } else {
                        $val['is_active_user'] = 'false';
                        $inactive_users[] = $val;
                    }
                }
                $all_users = array_merge($active_users, $inactive_users);
            } else {
                throw new Exception("Users not found on jobsite");
            }

            $data = [
                'allusers' => $all_users,
                'activeusers' => $active_users,
                'inactiveusers' => $inactive_users

            ];

            $response = [
                'status' => 'success',
                'message' => 'Tracking users fetched successfully',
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
    public function validateInput($jobsite_id)
    {
        if (empty($jobsite_id)) {
            throw new Exception('Jobsite Id is required');
        }

        $jobsiteExists = $this->tracking_users_model->check_jobsite($jobsite_id);
        if (!$jobsiteExists) {
            throw new Exception('Jobsite not found');
        }
    }
}
