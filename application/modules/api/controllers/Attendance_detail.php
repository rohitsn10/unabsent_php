<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Attendance_detail extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('attendance_detail_model');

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

    // Fetches attendance details for a user within a specified date range.
    public function index()
    {
        $response = [];
        try {
            $this->_request_params();
            $token_user_id = isset($this->params_arr['token_userid']) ? $this->params_arr['token_userid'] : '';
            $user_id = isset($this->params_arr['user_id']) ? $this->params_arr['user_id'] : '';
            $jobsite_id = isset($this->params_arr['jobsite_id']) ? $this->params_arr['jobsite_id'] : '';
            $from_date  = isset($this->params_arr['from_date']) ? db_date($this->params_arr['from_date']) : '';
            $to_date  = isset($this->params_arr['to_date']) ? db_date($this->params_arr['to_date']) : '';

            $this->validateInput($user_id, $token_user_id, $jobsite_id, $from_date, $to_date);

            $totalworkinghours = $this->attendance_detail_model->get_total_hours($user_id, $jobsite_id, $from_date, $to_date);

            $totahours = $totalworkinghours['fTotalHours'];

            $attendence_details = $this->attendance_detail_model->get_attendence_data($user_id, $jobsite_id, $from_date, $to_date);

            $area_arr = $this->attendance_detail_model->get_area();

            foreach ($attendence_details as &$timedata) {
                if (!empty($timedata['iDeviceId'])) {
                    $timedata['tInTime'] = !empty($timedata['tInTime']) ? display_time($timedata['tInTime']) : '';
                    $timedata['tOutTime'] = !empty($timedata['tOutTime']) ? display_time($timedata['tOutTime']) : '';
                } else {
                    $timedata['tInTime'] = !empty($timedata['tInTime']) ? display_time_default($timedata['tInTime']) : '';
                    $timedata['tOutTime'] = !empty($timedata['tOutTime']) ? display_time_default($timedata['tOutTime']) : '';
                }
                $timedata['dOutDate'] = !empty($timedata['dOutDate']) ? display_date($timedata['dOutDate']) : '';
                $timedata['dInDate'] = !empty($timedata['dInDate']) ? display_date($timedata['dInDate']) : '';
                $timedata['inAreaName'] = $this->get_area_name($timedata['vInLatitude'], $timedata['vInLongitude'], $area_arr);
                $timedata['outAreaName'] = $this->get_area_name($timedata['vOutLatitude'], $timedata['vOutLongitude'], $area_arr);
                $timedata['inAreaLatLong'] = $timedata['vInLatitude'] . ',' . $timedata['vInLongitude'];
                $timedata['outAreaLatLong'] = $timedata['vOutLatitude'] . ',' . $timedata['vOutLongitude'];
            }

            if (!empty($attendence_details)) {

                $data = [
                    'total hour' => $totahours,
                    'attendence_details' => $attendence_details
                ];

                $response = [
                    'status' => 'success',
                    'message' => 'Attendance details fetch successfully',
                    'data' => $data
                ];
            } else {
                throw new Exception('No attendance details found');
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
    public function validateInput($user_id, $token_user_id, $jobsite_id, $from_date, $to_date)
    {

        if (empty($token_user_id)) {
            throw new Exception('Token is not valid');
        }

        if (empty($user_id)) {
            throw new Exception('User id is required');
        }

        if (empty($jobsite_id)) {
            throw new Exception('Jobsite id is required');
        }

        if (empty($from_date)) {
            throw new Exception('From date is required');
        }

        if (empty($to_date)) {
            throw new Exception('To date is required');
        }

        $userExists = $this->attendance_detail_model->check_user($user_id);
        if (!$userExists) {
            throw new Exception('User not found');
        }
    }
    public function get_area_name($latitude, $longitude, $area_arr)
    {
        foreach ($area_arr as $area) {
            $coords = [
                'latitude' => $latitude,
                'longitude' => $longitude
            ];
            if ($this->general->pointInPolygon($coords, json_decode($area['tAreaAddress'], true)['coordinates'][0])) {
                return $area['vAreaName']; // Return the area name
            } else {
                return 'Unknown';
            }
        }
        return false;
    }
}
