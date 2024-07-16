<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Export extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('export_model');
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

    // Handles the export of various reports based on user input parameters.
    public function index()
    {
        $response = $header = [];
        $export_url = '';
        $start_date = $end_date = $offset = '';
        try {
            $this->_request_params();
            $user_id = $this->params_arr['token_userid'];
            $user_role = $this->params_arr['token_rolecode'];
            $admin_id = $this->params_arr['token_admin_id'];

            $export_name = isset($this->params_arr['export_name']) ? $this->params_arr['export_name'] : '';
            $jobsite_id = isset($this->params_arr['jobsite_id']) ? $this->params_arr['jobsite_id'] : '';
            $subcontractor_id = isset($this->params_arr['subcontractor_id']) ? $this->params_arr['subcontractor_id'] : '';
            $supervisor_id = isset($this->params_arr['supervisor_id']) ? $this->params_arr['supervisor_id'] : '';

            $range = isset($this->params_arr['range']) ? $this->params_arr['range'] : '';
            $page = isset($this->params_arr['page']) ? intval($this->params_arr['page']) : 1;
            $limit = isset($this->params_arr['limit']) ? intval($this->params_arr['limit']) : $this->config->item('RECORD_PER_PAGE');
            $offset = ($page - 1) * $limit;

            if (!empty($range)) {
                $range = $this->general->get_start_and_end_dates_of_month($range);
                $start_date = $range['start_date'];
                $end_date = $range['end_date'];
            }
            $exporturl = $this->config->item('UPLOAD_URL') . 'api_reports/';
            $directoryPath = $this->config->item('UPLOAD_PATH') . 'api_reports/';


            if (empty($export_name)) {
                throw new Exception("Export name is required", 1);
            }
            // ob_start();
            switch ($export_name) {
                case 'contractor_reports':
                    $contractor_reports_data = $this->export_model->get_contractor($user_id, $user_role, $admin_id, $start_date, $end_date, $limit, $offset);
                    $header[0] = ['Full Name', 'Phone Number', 'Number of Jobsite', 'Number of Users'];
                    $formated_data = $this->formatContractExportData($contractor_reports_data);
                    $filename = 'contractor_reports_' . time() . '.csv';
                    $final_export_url = $exporturl . $filename;
                    $url = $this->generateCSV(array_merge($header, $formated_data), $filename, $final_export_url, $directoryPath);

                    break;
                case 'working_hour_reports':
                    $working_hour_reports_data = $this->export_model->get_working_hours_details($user_id, $user_role, $admin_id, $start_date, $end_date, $limit, $offset);
                    $header[0] = ['Full Name', 'Phone Number', 'User Type (Worker / Supervisor)', 'Working Hours'];
                    $formated_data = $this->formatWorkingHoursData($working_hour_reports_data);

                    $filename = 'working_hour_reports_' . time() . '.csv';
                    $final_export_url = $exporturl . $filename;
                    $url = $this->generateCSV(array_merge($header, $formated_data), $filename, $final_export_url, $directoryPath);

                    break;
                case 'jobsite_user_reports':
                    $jobsite_id = isset($this->params_arr['jobsite_id']) ? $this->params_arr['jobsite_id'] : '';
                    $jobsite_user_reports_data = $this->export_model->get_jobsite_user($user_id, $user_role, $admin_id, $jobsite_id, $start_date, $end_date, $limit, $offset);
                    $header[0] = ['Full Name', 'User Type', 'Phone Number'];
                    $formated_data = $this->formatJobsiteusersData($jobsite_user_reports_data);

                    $filename = 'jobsite_user_reports_' . time() . '.csv';
                    $final_export_url = $exporturl . $filename;
                    $url = $this->generateCSV(array_merge($header, $formated_data), $filename, $final_export_url, $directoryPath);
                    break;
                case 'device_reports':
                    $device_reports_data = $this->export_model->get_device_details($user_id, $user_role, $admin_id, $start_date, $end_date, $limit, $offset);
                    foreach ($device_reports_data as $key => $value) {
                        $device_reports_data[$key]['no_of_device_switch_off'] = '0';
                    }
                    $header[0] = ['Device Serial', 'Assigned User', 'Battery Percentage', 'No. of time device switch off'];
                    $formated_data = $this->formatDeviceExportData($device_reports_data);
                    $filename = 'device_reports_' . time() . '.csv';
                    $final_export_url = $exporturl . $filename;
                    $url = $this->generateCSV(array_merge($header, $formated_data), $filename, $final_export_url, $directoryPath);

                    break;
                case 'attendace_reports':
                    $attendence_data = $this->export_model->get_attendence($user_id);
                    $attandance__reports_data = $this->formatAttendenceReportExportData($attendence_data);

                    $header[0] = ['Jobsite', 'Date', 'Attendance In-Out Time', 'Total Hours', 'In Location', 'Out Location'];
                    $formated_data = $this->formatDeviceExportData($attandance__reports_data);
                    $filename = 'attandance__reports_' . time() . '.csv';
                    $final_export_url = $exporturl . $filename;
                    $url = $this->generateCSV(array_merge($header, $formated_data), $filename, $final_export_url, $directoryPath);

                    break;
                case 'sub_contractor_wise_attendance_reports':
                    $sub_contractor_wise_attendance_reports = $this->export_model->get_sub_contractor_wise_attendance_reports($user_id, $user_role, $admin_id);
                    $header[0] = ['', '', '', '', '', 'Attendance Reports of all the Users', '', '', '', '', '', ''];
                    $header[1] = ['User Name', 'Role Name', 'Date', 'In Jobsite', 'In Time', 'In Location', 'Out Jobsite', 'Out Time', 'Out Location', 'Total Hours', 'Assigned Jobsite'];

                    $formated_data = $this->formatSubContractorWiseAttendenceReportExportData($sub_contractor_wise_attendance_reports,$user_id,$user_role,$admin_id);
                    $filename = 'sub_contractor_wise_attendance_reports_' . time() . '.csv';
                    $final_export_url = $exporturl . $filename;
                    $url = $this->generateCSV(array_merge($header, $formated_data), $filename, $final_export_url, $directoryPath);
                    break;
                

                default:
                    throw new Exception("Error Processing Request", 1);
            }

            if (empty($url)) {
                throw new Exception("Error Processing Request", 1);
            }

            $response = [
                'status' => 'success',
                'message' => 'Data exported successfully',
                'data' => [
                    'url' => $url
                ]
            ];
        } catch (Exception $e) {
            $response = [
                'status' => 'fail',
                'message' => $e->getMessage(),
            ];
        }
        $this->output->set_content_type('application/json')->set_output(json_encode($response));
    }

    // Generates a CSV file with the provided data and returns the export URL.
    private function generateCSV($data, $filename, $exporturl, $directoryPath)
    {
        // Generate CSV content
        $csvContent = implode(PHP_EOL, array_map(function ($row) {
            return implode(",", $row);
        }, $data));

        // Ensure the directory exists, create if not
        if (!is_dir($directoryPath)) {
            mkdir($directoryPath, 0777, true);
        }

        // Path to save the CSV file
        $filePath = $directoryPath . $filename;

        // Open or create the file
        $fileHandle = fopen($filePath, 'w');

        if ($fileHandle === false) {
            throw new Exception("Error opening/creating the CSV file");
        }

        // Write the CSV content to the file
        fwrite($fileHandle, $csvContent);

        // Close the file handle
        fclose($fileHandle);

        return $exporturl;
    }

    // Formats contractor export data for CSV export.
    private function formatContractExportData($list)
    {
        $data = [];
        foreach ($list as $contractor_reports) {
            $row = [
                'vFullName' => fill_empty(ucfirst($contractor_reports['vFullName'])),
                'phoneNumber' => formatPhoneNumber($contractor_reports['phoneNumber']),
                'jobsitecount' => $contractor_reports['jobsitecount'],
                'userscount' => $contractor_reports['userscount'],
            ];
            $data[] = $row;
        }
        return $data;
    }

    // Formats working hours data for CSV export.
    private function formatWorkingHoursData($list)
    {
        $data = [];
        foreach ($list as $working_hours_reports) {
            $row = [
                'vFullName' => fill_empty(ucfirst($working_hours_reports['vFullName'])),
                'phoneNumber' => formatPhoneNumber($working_hours_reports['phoneNumber']),
                'vRoleName' => $working_hours_reports['vRoleName'],
                'WorkingHoursCount' => $working_hours_reports['WorkingHoursCount'] == 0 ? '-' : $working_hours_reports['WorkingHoursCount'],
            ];
            $data[] = $row;
        }
        return $data;
    }

    // Formats jobsite user data for CSV export.
    private function formatJobsiteusersData($list)
    {
        $data = [];
        foreach ($list as $jobsite_user_reports) {
            $row = [
                'vFullName' => fill_empty(ucfirst($jobsite_user_reports['vFullName'])),
                'vRoleName' => $jobsite_user_reports['vRoleName'],
                'phoneNumber' => formatPhoneNumber($jobsite_user_reports['phoneNumber']),
            ];
            $data[] = $row;
        }
        return $data;
    }

    // Formats device export data for CSV export.
    private function formatDeviceExportData($list)
    {
        $data = [];
        foreach ($list as $device_reports) {
            $row = [
                'vDeviceSerial' => $device_reports['vDeviceSerial'],
                'vFullName' => isset($device_reports['vFullName']) ? $device_reports['vFullName'] : '-',
                'vBatteryPercentage' => $device_reports['vBatteryPercentage'] . " %",
                'no_of_time_device_switched_off' =>   '0',
            ];
            $data[] = $row;
        }
        return $data;
    }

    //  Formats attendance report export data for CSV export.
    private function formatAttendenceReportExportData($list)
    {
        $data = [];
        foreach ($list as $attendance_reports) {
            $time = '--';
            if (!empty($attendance_reports['iDeviceId'])) {
                $time = display_time($attendance_reports['tInTime']) . '-' . display_time($attendance_reports['tOutTime']);
            } else {
                $time = display_time_default($attendance_reports['tInTime']) . '-' . display_time_default($attendance_reports['tOutTime']);
            }

            $row = [
                'vJobsiteName' => fill_empty(ucfirst($attendance_reports['vJobsiteName'])),
                'dInDate' => display_date($attendance_reports['dInDate']),
                'time' => $time,
                'fTotalHours' => $attendance_reports['fTotalHours'],
            ];

            if (!empty($attendance_reports['vInLatitude']) && !empty($attendance_reports['vInLongitude'])) {
                $row['inLocation'] = 'https://www.google.com/maps/search/?api=1&query=' . $attendance_reports['vInLatitude'] . ',' . $attendance_reports['vInLongitude'];
            } else {
                $row['inLocation'] = "";
            }

            if (!empty($attendance_reports['vOutLatitude']) && !empty($attendance_reports['vOutLongitude'])) {
                $row['outLocation'] = 'https://www.google.com/maps/search/?api=1&query=' . $attendance_reports['vOutLatitude'] . ',' . $attendance_reports['vOutLongitude'];
            } else {
                $row['outLocation'] = "";
            }

            $data[] = $row;
        }
        return $data;
    }

    // Format subcontractorwise attendance report export data for CSV

    private function formatSubContractorWiseAttendenceReportExportData($list, $user_id, $user_role, $admin_id)
    {
        $data = [];
        $area_arr = $this->export_model->get_area($user_id, $user_role, $admin_id);


        foreach ($list as $subcontractor_wise_attendance_reports_export) {

            $in_time = $out_time = '--';
            if (!empty($subcontractor_wise_attendance_reports_export['iDeviceId'])) {
                $in_time = display_time($subcontractor_wise_attendance_reports_export['tInTime']);
                $out_time = display_time($subcontractor_wise_attendance_reports_export['tOutTime']);
            } else {
                $in_time = display_time_default($subcontractor_wise_attendance_reports_export['tInTime']);
                $out_time = display_time_default($subcontractor_wise_attendance_reports_export['tOutTime']);
            }

            $in_area_name = $this->get_area_name($subcontractor_wise_attendance_reports_export['vInLatitude'], $subcontractor_wise_attendance_reports_export['vInLongitude'], $area_arr);
            $out_area_name = $this->get_area_name($subcontractor_wise_attendance_reports_export['vOutLatitude'], $subcontractor_wise_attendance_reports_export['vOutLongitude'], $area_arr);

            $row = [
                'User Name' => fill_empty(ucfirst($subcontractor_wise_attendance_reports_export['vFullName'])),
                'Role Name' => $subcontractor_wise_attendance_reports_export['vRoleName'],
                'Date' => $subcontractor_wise_attendance_reports_export['dInDate'],
                'Injobsite' => $subcontractor_wise_attendance_reports_export['Injobsite'], // Include the link here
                'tInTime' => $in_time,
            ];

            if (!empty($subcontractor_wise_attendance_reports_export['vInLatitude']) && !empty($subcontractor_wise_attendance_reports_export['vInLongitude'])) {
                $row['inLocation'] = 'https://www.google.com/maps/search/?api=1&query=' . $subcontractor_wise_attendance_reports_export['vInLatitude'] . ',' . $subcontractor_wise_attendance_reports_export['vInLongitude'] . '  (' . $in_area_name . ')';
            } else {
                $row['inLocation'] = "";
            }

            $row['Outjobsite'] = fill_empty(ucfirst($subcontractor_wise_attendance_reports_export['Outjobsite']));
            $row['tOutTime'] = $out_time;

            if (!empty($subcontractor_wise_attendance_reports_export['vOutLatitude']) && !empty($subcontractor_wise_attendance_reports_export['vOutLongitude'])) {
                $row['outLocation'] = 'https://www.google.com/maps/search/?api=1&query=' . $subcontractor_wise_attendance_reports_export['vOutLatitude'] . ',' . $subcontractor_wise_attendance_reports_export['vOutLongitude'] . '  (' . $out_area_name . ')';
            } else {
                $row['outLocation'] = "";
            }

            $row['fTotalHours'] = $subcontractor_wise_attendance_reports_export['fTotalHours'];

            $row['jobsite_names'] = $subcontractor_wise_attendance_reports_export['jobsite_names'];


            $data[] = $row;
        }
        return $data;
    }

    /**
     * Get area name.
     *
     * @param float $latitude Latitude.
     * @param float $longitude Longitude.
     * @param array $area_arr Array of areas.
     * @return string|false Area name or false if not found.
     */
    private function get_area_name($latitude, $longitude, $area_arr)
    {

        if (!empty($area_arr)) {
            foreach ($area_arr as $area) {
                $coords = [
                    'latitude' => $latitude,
                    'longitude' => $longitude
                ];
                if ($this->general->pointInPolygon($coords, json_decode($area['tAreaAddress'], true)['coordinates'][0])) {
                    return $area['vAreaName']; // Return the area name
                } else {
                    // return $latitude . ',' . $longitude;
                    return "Unknown";
                }
            }
        } else {
            // return $latitude . ',' . $longitude;
            return "Unknown";
        }
    }
}
