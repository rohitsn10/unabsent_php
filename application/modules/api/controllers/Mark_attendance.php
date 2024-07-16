<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Mark_attendance extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('mark_attendance_model');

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
     * Index function to handle marking user attendance.
     * This function validates input parameters such as user ID, job site ID, current date, time, and location coordinates.
     * It checks if the user is present at the specified job site, then marks the user's attendance by inserting or updating the database records.
     */

    public function index()
    {
        $response = $user_data = $update_data = [];
        try {
            $this->_request_params();
            $message = '';
            $token_user_id = $this->params_arr['token_userid'];
            // $face_feature  = isset($this->params_arr['face_feature']) ? $this->params_arr['face_feature'] : '';
            $jobsite_id  = isset($this->params_arr['jobsite_id']) ? $this->params_arr['jobsite_id'] : '';
            $current_time  = isset($this->params_arr['current_time']) ? $this->params_arr['current_time'] : '';
            $current_date  = isset($this->params_arr['current_date']) ? db_date($this->params_arr['current_date']) : '';
            $current_latitude  = isset($this->params_arr['current_latitude']) ? $this->params_arr['current_latitude'] : '';
            $current_longitude  = isset($this->params_arr['current_longitude']) ? $this->params_arr['current_longitude'] : '';
            $user_id  = isset($this->params_arr['user_id']) ? $this->params_arr['user_id'] : '';


            $current_time_obj = new DateTime($current_time);
            $current_time_formatted = $current_time_obj->format('H:i A');

            $this->validateInput($token_user_id, $jobsite_id, $current_date, $current_time, $current_longitude, $current_latitude);
            // $user_data = $this->mark_attendance_model->get_user_id($user_id);
            // $db_face_feature = explode(',', $user_data['tFaceFeature']);
            // $current_face_feature = explode(',', $face_feature);

            // if(!empty($db_face_feature)){
            //     throw new Exception("Please add face data.");
            // }
            // $matched_data = $this->euclideanDistance($db_face_feature, $current_face_feature);

            // if (!empty($matched_data < 0.5)) {
            $check_user = $this->mark_attendance_model->check_user($user_id, $jobsite_id);

            if ($check_user) {
                $marked_attendance = $this->mark_attendance_model->attendance_marked($user_id, $current_date);
                if ($marked_attendance) {
                    $message = 'Attendance already marked';
                } else {
                    $attendanceExists = $this->mark_attendance_model->check_attendance($user_id, $current_date);
                    $name = $this->mark_attendance_model->get_name($user_id);

                    if ($attendanceExists) {
                        // $in_time = strtotime($attendanceExists['tInTime']);
                        // $out_time = strtotime($current_time);
                        // $time_diff = $out_time - $in_time;
                        // $hours = number_format($time_diff / 3600, 2);

                        $datetime1 = new DateTime($attendanceExists['tInTime']);
                        $datetime2 = new DateTime($current_time);

                        $interval = $datetime1->diff($datetime2);
                        $update_data = [
                            'iOutJobsiteId' => $jobsite_id,
                            'tOutTime' => $current_time,
                            'dOutDate' => $current_date,
                            'fTotalHours' => $interval->format('%H:%I:%S'),
                            'dtModifiedDate' => date("Y-m-d H:i:s"),
                            'iModifiedBy' => $token_user_id,
                            'vOutLatitude' => $current_latitude,
                            'vOutLongitude' => $current_longitude,
                        ];
                        $this->mark_attendance_model->update($update_data, $user_id, $current_date);
                        $message = ucfirst($name['vFullName']) . '\n' .
                            'Date: ' . display_date($current_date) . ' ' . $current_time_formatted . '\n' .
                            'Logged Out Successful';
                    } else {
                        $insert_data = [
                            'iUserId' => $user_id,
                            'iInJobsiteId' => $jobsite_id,
                            'tInTime' => $current_time,
                            'dInDate' => $current_date,
                            'dtAddedDate' => date("Y-m-d H:i:s"),
                            'iAddedBy' => $token_user_id,
                            'vInLatitude' => $current_latitude,
                            'vInLongitude' => $current_longitude,
                        ];

                        $this->mark_attendance_model->mark_attendance($insert_data);

                        $message = ucfirst($name['vFullName']) . '\n' .
                            'Date: ' . display_date($current_date) . ' ' . $current_time_formatted . '\n' .
                            'Logged In Successful';
                    }
                }




                /*$attendanceExists = $this->mark_attendance_model->check_attendance($user_id, $current_date, $jobsite_id);

                $insert_data = [
                    'iUserId' => $user_id,
                    'iJobsiteId' => $jobsite_id,
                    'dtAddedDate' => date("Y-m-d H:i:s"),
                    'iAddedBy' => $token_user_id
                ];

                $getDetail = $this->mark_attendance_model->get_attendance($user_id, $current_date, $jobsite_id);
                $name = $this->mark_attendance_model->get_name($user_id);
                // pr($getDetail, 1);
                if (!empty($getDetail)) {
                    foreach ($getDetail as $attendance) {
                        // Calculate the time difference
                        // $in_time = strtotime($attendance['tInTime']);
                        // $out_time = strtotime($current_time);
                        // $time_diff = $out_time - $in_time;
                        // $hours = number_format($time_diff / 3600, 2);

                        $datetime1 = new DateTime($attendance['tInTime']);
                        $datetime2 = new DateTime($current_time);

                        // Calculate the difference between the two DateTime objects
                        $interval = $datetime1->diff($datetime2);



                        // Update the data array for each attendance record
                        $update_data[] = [
                            'iAttendanceId' => $attendance['iAttendanceId'],
                            'tOutTime' => $current_time,
                            'dOutDate' => $current_date,
                            'dtModifiedDate' => date("Y-m-d H:i:s"),
                            'iModifiedBy' => $token_user_id,
                            'fTotalHours' => $interval->format('%H:%I:%S'),
                            'vOutLatitude' => $current_latitude,
                            'vOutLongitude' => $current_longitude,
                        ];

                        $message = ucfirst($name['vFullName']) . "\n" .
                        'Date: ' . display_date($current_date) . ' ' . $current_time_formatted . '\n' .
                        'Logged Out Successful';
                    }
                    if (!empty($update_data)) {
                        $this->db->update_batch('attendance', $update_data, 'iAttendanceId');
                    }
                }


                if (!empty($attendanceExists)) {
                    if ($attendanceExists['dOutDate'] == null) {
                        $id = $attendanceExists['iAttendanceId'];

                        // $in_time = strtotime();
                        // $out_time = strtotime($current_time);

                        // Calculate the time difference in seconds
                        // $time = $out_time - $in_time;

                        $datetime1 = new DateTime($attendanceExists['tInTime']);
                        $datetime2 = new DateTime($current_time);

                        // Calculate the difference between the two DateTime objects
                        $interval = $datetime1->diff($datetime2);

                        // Convert seconds to hours with fractional hours
                        // $hours = number_format($time / 3600, 2);

                        $update_data = [
                            'tOutTime' => $current_time,
                            'dOutDate' => $current_date,
                            'vOutLatitude' => $current_latitude,
                            'vOutLongitude' => $current_longitude,
                            'dtModifiedDate' => date("Y-m-d H:i:s"),
                            'iModifiedBy' => $token_user_id,
                            'fTotalHours' => $interval->format('%H:%I:%S')
                        ];
                        $this->mark_attendance_model->update($update_data, $id);

                        $message = ucfirst($name['vFullName']) . '\n' .
                        'Date: ' . display_date($current_date) . ' ' . $current_time_formatted . '\n' .
                        'Logged Out Successful';
                    } else {
                        $insert_data['tInTime'] = $current_time;
                        $insert_data['dInDate'] = $current_date;
                        $insert_data['vInLongitude'] = $current_longitude;
                        $insert_data['vInLatitude'] = $current_latitude;
                        $this->mark_attendance_model->mark_attendance($insert_data);

                        $message = ucfirst($name['vFullName']) . '\n' .
                        'Date: ' . display_date($current_date) . ' ' . $current_time_formatted . '\n' .
                        'Logged In Successful';
                    }
                } else {
                    $insert_data['tInTime'] = $current_time;
                    $insert_data['dInDate'] = $current_date;
                    $insert_data['vInLongitude'] = $current_longitude;
                    $insert_data['vInLatitude'] = $current_latitude;
                    $this->mark_attendance_model->mark_attendance($insert_data);

                    $message = ucfirst($name['vFullName']) . '\n' .
                        'Date: ' . display_date($current_date) . ' ' . $current_time_formatted . '\n' .
                        'Logged In Successful';
                }*/
            } else {
                throw new Exception('User is not in that jobsite');
            }
            $response = [
                'status' => 'success',
                'message' => !empty($message) ? $message : 'Attendance marked successfully.',
            ];
        } catch (Exception $e) {
            $response = [
                'status' => 'fail',
                'message' => $e->getMessage(),
            ];
        }
        $this->output->set_content_type('application/json')->set_output(json_encode($response));
    }

    // Validates input parameters.
    public function validateInput($token_user_id, $jobsite_id, $current_date, $current_time, $current_longitude, $current_latitude)
    {

        if (empty($token_user_id)) {
            throw new Exception('Token is not valid');
        }

        if (empty($jobsite_id) || empty($current_date) || empty($current_time) || empty($current_latitude) || empty($current_longitude)) {
            throw new Exception('All fields are required');
        }
    }

    // public function euclideanDistance($features1, $features2)
    // {
    //     if (count($features1) !== count($features2)) {
    //         return "Feature sets have different dimensions";
    //     }

    //     $sum = 0;
    //     $n = count($features1);

    //     for ($i = 0; $i < $n; $i++) {
    //         $sum += pow($features1[$i] - $features2[$i], 2);
    //     }

    //     return sqrt($sum);
    // }
}
