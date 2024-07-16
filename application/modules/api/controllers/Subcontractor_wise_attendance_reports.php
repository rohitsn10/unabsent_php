<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Subcontractor_wise_attendance_reports extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('subcontractor_wise_attendance_reports_model');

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
     * Retrieves working hours reports based on user details and time range.
     */
    public function index()
    {
        $response = [];
        try {
            $this->_request_params();
            $user_id = $this->params_arr['token_userid'];
            $user_role = $this->params_arr['token_rolecode'];
            $admin_id = $this->params_arr['token_admin_id'];
            $subcontractor_id = isset($this->params_arr['subcontractor_id']) ? $this->params_arr['subcontractor_id'] : '';
            $range = isset($this->params_arr['range']) ? $this->params_arr['range'] : '';
            $start_date = isset($this->params_arr['start_date']) ? db_date($this->params_arr['start_date']) : '';
            $end_date = isset($this->params_arr['end_date']) ? db_date($this->params_arr['end_date']) : '';
            $page = isset($this->params_arr['page']) ? intval($this->params_arr['page']) : 1;
            $limit = isset($this->params_arr['limit']) ? intval($this->params_arr['limit']) : $this->config->item('RECORD_PER_PAGE');
            $working_hours_range = isset($this->params_arr['working_hours_range']) ? $this->params_arr['working_hours_range'] : '';

            $offset = ($page - 1) * $limit;

            $this->validateInput($user_id, $user_role, $subcontractor_id, $range);

            if (!empty($range)) {
                $range = $this->general->get_start_and_end_dates_of_month_by_attendence($range);
                $start_date = $range['start_date'];
                $end_date = $range['end_date'];
            }
            $details = $this->subcontractor_wise_attendance_reports_model->get_working_hours_details($user_id, $user_role, $admin_id, $subcontractor_id, $start_date, $end_date, $working_hours_range, $limit, $offset);

            if (!empty($details)) {
                $totalSeconds = 0; // Initialize total seconds outside the loop

                foreach ($details as $item) {
                    // Check if the "Hours" field is not empty
                    if (!empty($item["Hours"])) {
                        // Split the time into hours, minutes, and seconds
                        $timeParts = explode(":", $item["Hours"]);

                        // Convert hours, minutes, and seconds into seconds and add to the total
                        $totalSeconds += (int)$timeParts[0] * 3600; // Hours to seconds
                        $totalSeconds += (int)$timeParts[1] * 60;   // Minutes to seconds
                        $totalSeconds += (int)$timeParts[2];        // Seconds
                    }
                }

                // Convert total seconds into hours, minutes, and seconds
                $totalHours = floor($totalSeconds / 3600);
                $totalSeconds %= 3600;
                $totalMinutes = floor($totalSeconds / 60);
                $totalSeconds %= 60;

                // Display the total sum of hours
                $totalHoursFormatted = sprintf("%02d", $totalHours); // Add leading zeros if necessary
                $totalMinutesFormatted = sprintf("%02d", $totalMinutes);
                $totalSecondsFormatted = sprintf("%02d", $totalSeconds);

                $data = [
                    'totalHours' => $totalHoursFormatted . ":" . $totalMinutesFormatted . ":" . $totalSecondsFormatted,
                    'details' => $details,
                ];

                $response = [
                    'status' => 'success',
                    'message' => 'Subcontractor wise attendance reports fetched successfully',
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
    public function validateInput($user_id, $user_role, $subcontractor_id, $range)
    {
        if (empty($user_id) || empty($user_role)) {
            throw new Exception('Token is not valid');
        }

        $userExists = $this->subcontractor_wise_attendance_reports_model->check_user($user_id);
        if (!$userExists) {
            throw new Exception('User not found');
        }

        if (empty($subcontractor_id)) {
            throw new Exception('Subcontractor ID is required');
        }

        if (!empty($range)) {
            $valid_ranges = ['current_month', 'daily', 'weekly', 'yearly'];
            if (!empty($range) && !in_array($range, $valid_ranges)) {
                throw new Exception('Invalid range');
            }
        }

        if (!empty($working_hours_range)) {
            $valid_working_hours_range = ['>10_hours', '10-8_hours', '<8_hours'];
            if (!empty($working_hours_range) && !in_array($working_hours_range, $valid_working_hours_range)) {
                throw new Exception('Invalid working hour range');
            }
        }
    }
}
