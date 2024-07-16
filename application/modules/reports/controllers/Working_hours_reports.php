<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Working_hours_reports extends MX_Controller
{
    private $params_arr = [];
    private $module = '';
    private $list_config = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('working_hours_reports_model');
        $this->_request_params();
        $this->module = 'reports';
        $this->list_config = $this->working_hours_reports_model->get_list_config();

        $this->permission->check_label($this->router->class)->redirect();
        if (!$this->session->userdata('isLogIn'))
            redirect('login');
    }

    public function _request_params()
    {
        $this->params_arr = array_merge($this->input->get(NULL, TRUE) ?? [], $this->input->post(NULL, TRUE) ?? []);
    }

    /* 
		To display the list page
	 */
    public function index()
    {
        $data = [
            'title' => "Working Hours Reports",
            'module' => $this->module,
            'page' => "working_hours_reports/list_working_hours_reports",
            'list_config' => $this->list_config,
            'filterData' => $this->session->userdata('working_hours_reports'),
            'filter_arr' => $this->config->item('FILTER_ARR'),
        ];
        echo Modules::run('template/layout', $data);
    }

    /* 
		To fetch the data for listing
	*/
    public function getAjaxData()
    {
        $list = $this->working_hours_reports_model->get_datatables($this->params_arr);
        $data = $this->formatDataTableData($list);

        $output = [
            "draw" => $this->params_arr['draw'],
            "recordsTotal" => $this->working_hours_reports_model->count_all(),
            "recordsFiltered" => $this->working_hours_reports_model->count_filtered($this->params_arr),
            "data" => $data,
        ];
        echo json_encode($output);
    }

    /* 
		Convert the raw data in to required format needed in listing view
	*/
    private function formatDataTableData($list)
    {
        $data = [];
        $no = $this->params_arr['start'] ?? 0;

        foreach ($list as $working_hours_reports) {
            $no++;

            $row = [
                'serial' => $no,
                'vFullName' => fill_empty(ucfirst($working_hours_reports->vFullName)),
                'vPhoneNumber' => formatPhoneNumber($working_hours_reports->vPhoneNumber),
                'vRoleName' => $working_hours_reports->vRoleName,
                'WorkingHoursCount' => '<span class="text-primary fs-15" onclick="openpopup_attendence(this)" data-id="' . $this->general->encrypt($working_hours_reports->iUserId) . '">' . ($working_hours_reports->WorkingHoursCount == 0 ? '-' : $working_hours_reports->WorkingHoursCount) . '</span>',
            ];
            $data[] = $row;
        }

        return $data;
    }

    public function exportData()
    {
        ob_start();
        $list = $this->working_hours_reports_model->get_datatables($this->params_arr);
        $data = $this->formatExportData($list);
        $csvContent = $this->generateCSV($data);

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="working_hours_reports_' . time() . '.csv"');
        echo $csvContent;
        exit();
    }

    /* 
		To format the export data
	*/
    private function formatExportData($list)
    {
        $data = [];
        foreach ($list as $working_hours_reports) {
            $row = [
                'vFullName' => fill_empty(ucfirst($working_hours_reports->vFullName)),
                'vPhoneNumber' => formatPhoneNumber($working_hours_reports->vPhoneNumber),
                'vRoleName' => $working_hours_reports->vRoleName,
                'WorkingHoursCount' => $working_hours_reports->WorkingHoursCount == 0 ? '-' : $working_hours_reports->WorkingHoursCount,
            ];
            $data[] = $row;
        }
        return $data;
    }

    /* 
		To insert the formated data into CSV with headings
	*/
    private function generateCSV($data)
    {
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Full Name', 'Phone Number', 'User Type (Worker / Supervisor)', 'Working Hours']);
        foreach ($data as $row) {
            fputcsv($output, $row);
        }
        fclose($output);
    }

    /**
     * Retrieves attendance data for a user and generates an HTML table for display.
     * Also provides an option to export attendance data to a CSV file.
     */
    public function get_attendence()
    {
        $iUserId = isset($this->params_arr['iUserId']) ? $this->general->decrypt($this->params_arr['iUserId']) : '';
        if (!empty($iUserId)) {
            $attendenc_data = $this->working_hours_reports_model->get_attendence($iUserId);
            $attendance_export_url = base_url('reports/working_hours_reports/get_attendence_export/') . $this->params_arr['iUserId'];
            if (!empty($attendenc_data)) {
                $table_html = '<div class="row"><div class="col-md-12"><a href="' . $attendance_export_url . '" class="btn btn-info module_add_btn mb-2" >Export</a></div></div>';
                $table_html .= '<div class="table-responsive-lg">';
                $table_html .= '<table class="table table-bordered table-striped">';
                $table_html .= '<thead><tr><th>Sr.no.</th><th>Date</th><th>InJobsite</th><th>In Time</th><th class="text-center">In Location</th><th>OutJobsite</th><th>Out Time</th><th class="text-center">Out Location</th><th>Total Hours</th><th>Assigned Jobsites</th></tr></thead>';
                $table_html .= '<tbody>';

                $area_arr = $this->working_hours_reports_model->get_area();

                foreach ($attendenc_data as $key => $value) {
                    if (!empty($value['iDeviceId'])) {
                        $in_time = display_time($value['tInTime']);
                        $out_time = display_time($value['tOutTime']);
                    } else {
                        $in_time = display_time_default($value['tInTime']);
                        $out_time = display_time_default($value['tOutTime']);
                    }

                    $in_area_name = $this->get_area_name($value['vInLatitude'], $value['vInLongitude'], $area_arr);
                    $out_area_name = $this->get_area_name($value['vOutLatitude'], $value['vOutLongitude'], $area_arr);


                    $table_html .= '<tr>';
                    $table_html .= '<td class="text-center">' . ($key + 1) . '</td>';
                    $table_html .= '<td class="text-center">' . display_date($value['dInDate']) . '</td>';
                    $table_html .= '<td class="text-center">' . $value['injobsite'] . '</td>';
                    $table_html .= '<td class="text-center">' . $in_time . '</td>';

                    if (!empty($value['vInLatitude']) && !empty($value['vInLongitude'])) {
                        $table_html .= '<td class="text-center"><a class="btn btn-primary" target="_blank" href="https://www.google.com/maps/search/?api=1&query=' . $value['vInLatitude'] . ',' . $value['vInLongitude'] . '">' . htmlspecialchars($in_area_name) . '</a></td>';
                    } else {
                        $table_html .= "<td></td>";
                    }

                    $table_html .= '<td class="text-center">' . $value['outjobsite'] . '</td>';
                    $table_html .= '<td class="text-center">' . $out_time . '</td>';

                    if (!empty($value['vOutLatitude']) && !empty($value['vOutLongitude'])) {
                        $table_html .= '<td class="text-center"><a class="btn btn-primary" target="_blank" href="https://www.google.com/maps/search/?api=1&query=' . $value['vOutLatitude'] . ',' . $value['vOutLongitude'] . '">' . htmlspecialchars($out_area_name) . '</a></td>';
                    } else {
                        $table_html .= "<td></td>";
                    }

                    $table_html .= '<td class="text-center">' . $value['fTotalHours'] . '</td>';

                    $assigned_jobsites = htmlspecialchars($value['assignedJobsites']); // Sanitize for HTML attribute
                    $table_html .= '<td data-toggle="tooltip" data-placement="top" title="' . $assigned_jobsites . '" class="text-center"><button class="btn btn-primary">' . $value['jobsiteCount'] . ' jobsite</button></td>';


                    $table_html .= '</tr>';
                }
                $table_html .= '</tbody></table>';

                $response = ['status' => 'success', 'message' => 'Data Found', 'table_html' => $table_html];
            } else {
                $response = ['status' => 'fail', 'message' => 'No working hours found'];
            }
        } else {
            $response = ['status' => 'fail', 'message' => 'Invalid user ID'];
        }
        header('Content-Type: application/json');
        echo json_encode($response);
    }

    /**
     * Export attendance data to a CSV file for a specific user.
     *
     * @param string $iUserId The encrypted user ID for whom the attendance data is exported.
     */
    public function get_attendence_export($iUserId)
    {
        ob_start();
        $attendenc_data = $this->working_hours_reports_model->get_attendence($this->general->decrypt($iUserId));
        $attandance_list = $this->get_attendence_export_format_csv($attendenc_data);
        $attandance_list_csvContent = $this->get_attendence_export_generate_csv($attandance_list);

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="attendance_reports_' . time() . '.csv"');
        echo $attandance_list_csvContent;
        exit();
    }

    /**
     * Format attendance data for CSV export.
     *
     * @param array $list The list of attendance records to be formatted.
     * @return array Formatted attendance data for CSV export.
     */
    private function get_attendence_export_format_csv($list)
    {
        $data = [];

        $area_arr = $this->working_hours_reports_model->get_area();

        foreach ($list as $attendance_reports) {
            $in_time = $out_time = '--';
            if (!empty($attendance_reports['iDeviceId'])) {
                $in_time = display_time($attendance_reports['tInTime']);
                $out_time = display_time($attendance_reports['tOutTime']);
            } else {
                $in_time = display_time_default($attendance_reports['tInTime']);
                $out_time = display_time_default($attendance_reports['tOutTime']);
            }

            $in_area_name = $this->get_area_name($attendance_reports['vInLatitude'], $attendance_reports['vInLongitude'], $area_arr);
            $out_area_name = $this->get_area_name($attendance_reports['vOutLatitude'], $attendance_reports['vOutLongitude'], $area_arr);

            $row = [
                'dInDate' => display_date($attendance_reports['dInDate']),
                'injobsite' => fill_empty(ucfirst($attendance_reports['injobsite'])),
                'tInTime' => $in_time,
            ];

            if (!empty($attendance_reports['vInLatitude']) && !empty($attendance_reports['vInLongitude'])) {
                $row['inLocation'] = 'https://www.google.com/maps/search/?api=1&query=' . $attendance_reports['vInLatitude'] . ',' . $attendance_reports['vInLongitude'] . '  (' . $in_area_name . ')';
            } else {
                $row['inLocation'] = "";
            }

            $row['outjobsite'] = fill_empty(ucfirst($attendance_reports['outjobsite']));
            $row['tOutTime'] = $out_time;

            if (!empty($attendance_reports['vOutLatitude']) && !empty($attendance_reports['vOutLongitude'])) {
                $row['outLocation'] = 'https://www.google.com/maps/search/?api=1&query=' . $attendance_reports['vOutLatitude'] . ',' . $attendance_reports['vOutLongitude'] . '  (' . $out_area_name . ')';
            } else {
                $row['outLocation'] = "";
            }

            $row['fTotalHours'] = $attendance_reports['fTotalHours'];

            $row['assignedJobsites'] = $attendance_reports['assignedJobsites'];

            $data[] = $row;
        }
        return $data;
    }

    /* 
		To insert the formated data into CSV with headings
	*/
    private function get_attendence_export_generate_csv($data)
    {
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Date', 'In Jobsite', 'In Time', 'In Location', 'Out Jobsite', 'Out Time',  'Out Location', 'Total Hours', 'Assigned jobsites']);
        foreach ($data as $row) {
            fputcsv($output, $row);
        }
        fclose($output);
    }

    // To Get filter data.
    public function get_filter_data()
    {
        $data['working_hours_reports'] = $this->params_arr;
        $this->session->set_userdata($data);
        echo true;
    }

    // To clear filter data.
    public function clear_filter()
    {
        $this->session->unset_userdata('working_hours_reports');
        echo true;
    }

    /**
     * Get the name of the area based on latitude and longitude coordinates.
     * If the coordinates are not within any defined area, returns the coordinates themselves.
     */
    private function get_area_name($latitude, $longitude, $area_arr)
    {
        // pr($area_arr,1);
        if (!empty($area_arr)) {
            foreach ($area_arr as $area) {
                $coords = [
                    'latitude' => $latitude,
                    'longitude' => $longitude
                ];
                if ($this->general->pointInPolygon($coords, json_decode($area['tAreaAddress'], true)['coordinates'][0])) {
                    return $area['vAreaName']; // Return the area name
                } else {
                    return $latitude . ',' . $longitude;
                }
            }
        } else {
            return "Unknown";
        }
    }
}
