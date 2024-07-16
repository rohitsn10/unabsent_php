<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Attendance_auto_out extends MX_Controller
{
    private $module = '';

    /**
     * Constructor for the class, loads the attendance_auto_out_model and sets the module name.
     */
    public function __construct()
    {
        parent::__construct();
        $this->load->model('attendance_auto_out_model');

        $this->module = 'modules';
    }

    /**
     * Handles the automatic sign-out process for users' attendance records.
     * It calculates the total hours worked by each user and updates the attendance records accordingly.
     */
    public function index()
    {
        $response = $array = [];
        $midnight = new DateTime('24:00:00');
        try {
            $id = $this->general->add_cron_log_activity('Attendance_auto_out', $response);
            $users = $this->attendance_auto_out_model->get_users();
            if (!empty($users)) {
                foreach ($users as $item) {
                    $inTime = new DateTime($item['tInTime']);
                    $outTime = $midnight;
                    // Calculate time difference
                    $interval = $outTime->diff($inTime);
                    $timeDiff = $interval->format('%H:%I:%S');

                    // Get the current date and time
                    $now = new DateTime();

                    // Subtract one day to get the previous day's date
                    $now->modify('-1 day');

                    // Format the date as needed
                    $previousDay = $now->format('Y-m-d');

                    $array[] = [
                        'iAttendanceId' => $item['iAttendanceId'],
                        'tOutTime' => $outTime->format('H:i:s'),
                        'dOutDate' => $previousDay,
                        'fTotalHours' => $timeDiff
                    ];
                }
                $this->db->update_batch('attendance', $array, 'iAttendanceId');
                $response['status'] = 'success';
                $response['message'] = "Attendance auto out successfully";
            } else {
                throw new Exception("No users found");
            }
        } catch (Exception $e) {
            $response['status'] = 'fail';
            $response['message'] = $e->getMessage();
        }
        $this->general->update_cron_log_activity($id, $response);
        $this->output->set_content_type('application/json')->set_output(json_encode(replaceNullWithEmptyString(($response))));
    }
}
