<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Subcontractor_wise_attendance_reports extends MX_Controller
{
    private $params_arr = [];
    private $module = '';
    private $list_config = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('subcontractor_wise_attendance_reports_model');
        $this->_request_params();
        $this->module = 'reports';
        $this->list_config = $this->subcontractor_wise_attendance_reports_model->get_list_config();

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
            'title' => "Subcontractor Wise Attendance Reports",
            'module' => $this->module,
            'page' => "subcontractor_wise_attendance_reports/list_subcontractor_wise_attendance_reports",
            'list_config' => $this->list_config,
            'filterData' => $this->session->userdata('subcontractor_wise_attendance_reports'),
            'filter_arr' => $this->config->item('FILTER_ARR_ATTENDENCE'),
            'filter_arr_hours' => $this->config->item('FILTER_ARR_HOURS'),
            'subcontractor_arr' => $this->subcontractor_wise_attendance_reports_model->get_sub_contractor(),

        ];
        echo Modules::run('template/layout', $data);
    }

    /* 
		To fetch the data for listing
	*/
    public function getAjaxData()
    {
        $list = $this->subcontractor_wise_attendance_reports_model->get_datatables($this->params_arr);
        $data = $this->formatDataTableData($list);
        $totalHours = $this->get_hours($list);

        $output = [
            "draw" => $this->params_arr['draw'],
            "recordsTotal" => $this->subcontractor_wise_attendance_reports_model->count_all(),
            "recordsFiltered" => $this->subcontractor_wise_attendance_reports_model->count_filtered($this->params_arr),
            "data" => $data,
            "totalHours" => $totalHours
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

        foreach ($list as $subcontractor_wise_attendance_reports) {
            $no++;

            $row = [
                'serial' => $no,
                'vFullName' => fill_empty(ucfirst($subcontractor_wise_attendance_reports->vFullName)),
                'vPhoneNumber' => formatPhoneNumber($subcontractor_wise_attendance_reports->vPhoneNumber),
                'vRoleName' => $subcontractor_wise_attendance_reports->vRoleName,
                'WorkingHoursCount' => !empty($subcontractor_wise_attendance_reports->WorkingHoursCount) ? $subcontractor_wise_attendance_reports->WorkingHoursCount : '-',
            ];
            $data[] = $row;
        }

        // Return the data and total hours
        return $data;
    }


    public function exportData()
    {
        ob_start();
        $list = $this->subcontractor_wise_attendance_reports_model->get_datatables($this->params_arr);
        $data = $this->formatExportData($list);
        $csvContent = $this->generateCSV($data);

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="subcontractor_wise_attendance_reports_' . time() . '.csv"');
        echo $csvContent;
        exit();
    }

    /* 
		To format the export data
	*/
    private function formatExportData($list)
    {
        $data = [];
        foreach ($list as $subcontractor_wise_attendance_reports) {
            $row = [
                'Full Name' => fill_empty(ucfirst($subcontractor_wise_attendance_reports->vFullName)),
                'User Type (Worker / Supervisor)' => $subcontractor_wise_attendance_reports->vRoleName,
                'Phone Number' => formatPhoneNumber($subcontractor_wise_attendance_reports->vPhoneNumber),
                'Working Hours' => $subcontractor_wise_attendance_reports->WorkingHoursCount == 0 ? '-' : $subcontractor_wise_attendance_reports->WorkingHoursCount,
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
        fputcsv($output, ['Full Name', 'User Type (Worker / Supervisor)', 'Phone Number', 'Working Hours']);
        foreach ($data as $row) {
            fputcsv($output, $row);
        }
        fclose($output);
    }

    // To Get filter data.
    public function get_filter_data()
    {
        $data['subcontractor_wise_attendance_reports'] = $this->params_arr;
        $this->session->set_userdata($data);
        echo true;
    }

    // To clear filter data.
    public function clear_filter()
    {
        $this->session->unset_userdata('subcontractor_wise_attendance_reports');
        echo true;
    }

    public function get_hours($list)
    {
        $totalSeconds = 0; // Initialize total seconds outside the loop

        foreach ($list as $item) {
            // Check if the "WorkingHoursCount" property is not empty
            if (!empty($item->WorkingHoursCount)) { // Accessing object property with arrow notation
                // Split the time into hours, minutes, and seconds
                $timeParts = explode(":", $item->WorkingHoursCount); // Accessing object property with arrow notation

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

        $totalHours = $totalHoursFormatted . ":" . $totalMinutesFormatted . ":" . $totalSecondsFormatted;
        return $totalHours;
    }
}
