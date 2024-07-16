<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Subcontractor_wise_attendance_reports_export extends MX_Controller
{
    private $params_arr = [];
    private $module = '';
    private $list_config = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('subcontractor_wise_attendance_reports_export_model');
        $this->_request_params();
        $this->module = 'attendance_reports';
        $this->list_config = $this->subcontractor_wise_attendance_reports_export_model->get_list_config();

        // $this->permission->check_label($this->router->class)->redirect();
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
            'title' => "Subcontractor Wise Attendance",
            'module' => $this->module,
            'page' => "subcontractor_wise_attendance_reports_export/list_subcontractor_wise_attendance_reports_export",
            'list_config' => $this->list_config,
            'filterData' => $this->session->userdata('subcontractor_wise_attendance_reports_export'),
            'filter_arr' => $this->config->item('FILTER_ARR_ATTENDENCE'),
            'subcontractor_arr' => $this->subcontractor_wise_attendance_reports_export_model->get_sub_contractor(),

        ];

        echo Modules::run('template/layout', $data);
    }

    /* 
		To fetch the data for listing
	*/
    public function getAjaxData()
    {
        // pr($this->params_arr,1);
        $list = $this->subcontractor_wise_attendance_reports_export_model->get_datatables($this->params_arr);
        // pr($this->db->last_query(),1);
        $data = $this->formatDataTableData($list);

        $output = [
            "draw" => $this->params_arr['draw'],
            "recordsTotal" => $this->subcontractor_wise_attendance_reports_export_model->count_all(),
            "recordsFiltered" => $this->subcontractor_wise_attendance_reports_export_model->count_filtered($this->params_arr),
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
        $area_arr = $this->subcontractor_wise_attendance_reports_export_model->get_area();

        foreach ($list as $subcontractor_wise_attendance_reports_export) {
            $no++;

            $in_time = $out_time = '--';
            if (!empty($subcontractor_wise_attendance_reports_export->iDeviceId)) {
                $in_time = display_time($subcontractor_wise_attendance_reports_export->tInTime);
                $out_time = display_time($subcontractor_wise_attendance_reports_export->tOutTime);
            } else {
                $in_time = display_time_default($subcontractor_wise_attendance_reports_export->tInTime);
                $out_time = display_time_default($subcontractor_wise_attendance_reports_export->tOutTime);
            }

            $in_area_name = $this->get_area_name($subcontractor_wise_attendance_reports_export->vInLatitude, $subcontractor_wise_attendance_reports_export->vInLongitude, $area_arr);
            $out_area_name = $this->get_area_name($subcontractor_wise_attendance_reports_export->vOutLatitude, $subcontractor_wise_attendance_reports_export->vOutLongitude, $area_arr);

            // Constructing the link
            $inLocation = '';
            if (!empty($subcontractor_wise_attendance_reports_export->vInLatitude) && !empty($subcontractor_wise_attendance_reports_export->vInLongitude)) {
                $inLocation = '<a class="btn btn-primary" target="_blank" href="https://www.google.com/maps/search/?api=1&query=' . $subcontractor_wise_attendance_reports_export->vInLatitude . ',' . $subcontractor_wise_attendance_reports_export->vInLongitude . '">' . htmlspecialchars($in_area_name) . '</a>';
            }

            $outLocation = '';
            if (!empty($subcontractor_wise_attendance_reports_export->vOutLatitude) && !empty($subcontractor_wise_attendance_reports_export->vOutLongitude)) {
                $outLocation = '<a class="btn btn-primary" target="_blank" href="https://www.google.com/maps/search/?api=1&query=' . $subcontractor_wise_attendance_reports_export->vInLatitude . ',' . $subcontractor_wise_attendance_reports_export->vInLongitude . '">' . htmlspecialchars($out_area_name) . '</a>';
            }

            // $assigned_jobsites = htmlspecialchars($subcontractor_wise_attendance_reports_export->assignedJobsites);
            $jobsiteCount = $subcontractor_wise_attendance_reports_export->jobsiteCount;
            $jobsite_url = base_url('attendance_reports/subcontractor_wise_attendance_reports_export/getJobsitePopup/') . $this->general->encrypt($subcontractor_wise_attendance_reports_export->iUserId);



            $row = [
                'serial' => $no,
                'vFullName' => fill_empty(ucfirst($subcontractor_wise_attendance_reports_export->vFullName)),
                'vRoleName' => $subcontractor_wise_attendance_reports_export->vRoleName,
                'dInDate' => display_date($subcontractor_wise_attendance_reports_export->dInDate),
                'Injobsite' => $subcontractor_wise_attendance_reports_export->Injobsite, // Include the link here
                'tInTime' => $in_time,
                'InLocation' => $inLocation,
                'Outjobsite' => $subcontractor_wise_attendance_reports_export->Outjobsite,
                'tOutTime' => ($subcontractor_wise_attendance_reports_export->tOutTime == '00:00:00') ? '--' : $subcontractor_wise_attendance_reports_export->tOutTime,
                'OutLocation' => $outLocation,
                'fTotalHours' => $subcontractor_wise_attendance_reports_export->fTotalHours,
                'jobsite_names' => '<span class="text-primary fs-15" onclick="openFancyBox(\'' . $jobsite_url . '\', \'50%\', \'600px\')"  data-id="' . $this->general->encrypt($subcontractor_wise_attendance_reports_export->iUserId) . '"> ' . ($subcontractor_wise_attendance_reports_export->jobsiteCount == 0 || $subcontractor_wise_attendance_reports_export->jobsiteCount == 1 ? $subcontractor_wise_attendance_reports_export->jobsiteCount . ' Jobsite' : $subcontractor_wise_attendance_reports_export->jobsiteCount . ' Jobsites') . '</span>',

            ];
            $data[] = $row;
        }

        return $data;
    }

    // To export the data in excel format or csv format
    public function exportData()
    {
        ob_start();
        $list = $this->subcontractor_wise_attendance_reports_export_model->get_datatables($this->params_arr);
        $data = $this->formatExportData($list);
        $csvContent = $this->generateCSV($data);

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="subcontractor_wise_attendance_reports_export_' . time() . '.csv"');
        echo $csvContent;
        exit();
    }

    /* 
		To format the export data
	*/
    private function formatExportData($list)
    {
        $data = [];
        $area_arr = $this->subcontractor_wise_attendance_reports_export_model->get_area();


        foreach ($list as $subcontractor_wise_attendance_reports_export) {

            $in_time = $out_time = '--';
            if (!empty($subcontractor_wise_attendance_reports_export->iDeviceId)) {
                $in_time = display_time($subcontractor_wise_attendance_reports_export->tInTime);
                $out_time = display_time($subcontractor_wise_attendance_reports_export->tOutTime);
            } else {
                $in_time = display_time_default($subcontractor_wise_attendance_reports_export->tInTime);
                $out_time = display_time_default($subcontractor_wise_attendance_reports_export->tOutTime);
            }

            $in_area_name = $this->get_area_name($subcontractor_wise_attendance_reports_export->vInLatitude, $subcontractor_wise_attendance_reports_export->vInLongitude, $area_arr);
            $out_area_name = $this->get_area_name($subcontractor_wise_attendance_reports_export->vOutLatitude, $subcontractor_wise_attendance_reports_export->vOutLongitude, $area_arr);

            $row = [
                'User Name' => fill_empty(ucfirst($subcontractor_wise_attendance_reports_export->vFullName)),
                'Role Name' => $subcontractor_wise_attendance_reports_export->vRoleName,
                'Date' => $subcontractor_wise_attendance_reports_export->dInDate,
                'Injobsite' => $subcontractor_wise_attendance_reports_export->Injobsite, // Include the link here
                'tInTime' => $in_time,
            ];

            if (!empty($subcontractor_wise_attendance_reports_export->vInLatitude) && !empty($subcontractor_wise_attendance_reports_export->vInLongitude)) {
                $row['inLocation'] = 'https://www.google.com/maps/search/?api=1&query=' . $subcontractor_wise_attendance_reports_export->vInLatitude . ',' . $subcontractor_wise_attendance_reports_export->vInLongitude . '  (' . $in_area_name . ')';
            } else {
                $row['inLocation'] = "";
            }

            $row['Outjobsite'] = fill_empty(ucfirst($subcontractor_wise_attendance_reports_export->Outjobsite));
            $row['tOutTime'] = $out_time;

            if (!empty($subcontractor_wise_attendance_reports_export->vOutLatitude) && !empty($subcontractor_wise_attendance_reports_export->vOutLongitude)) {
                $row['outLocation'] = 'https://www.google.com/maps/search/?api=1&query=' . $subcontractor_wise_attendance_reports_export->vOutLatitude . ',' . $subcontractor_wise_attendance_reports_export->vOutLongitude . '  (' . $out_area_name . ')';
            } else {
                $row['outLocation'] = "";
            }

            $row['fTotalHours'] = $subcontractor_wise_attendance_reports_export->fTotalHours;

            $row['jobsite_names'] = $subcontractor_wise_attendance_reports_export->jobsite_names;


            $data[] = $row;
        }
        return $data;
    }

    /* 
		To insert the formated data into CSV with headings
	*/
    private function generateCSV($data)
    {
        // Open output stream
        $output = fopen('php://output', 'w');

        // Define the header row with centered "Attendance Reports" and empty spaces
        $header = [
            ['', '', '', '', '', 'Attendance Reports of all the Users', '', '', '', '', '', ''],
            ['User Name', 'Role Name', 'Date', 'In jobsite', 'In Time', 'In Location', 'Out Jobsite', 'Out Time', 'Out Location', 'Total Hours', 'Assigned Jobsite']
        ];

        // Print each row of the header
        foreach ($header as $row) {
            fputcsv($output, $row);
        }

        // Print each row of data
        foreach ($data as $row) {
            fputcsv($output, $row);
        }

        // Close output stream
        fclose($output);
    }



    // To Get jobsite details.
    // public function get_jobsite($iJobsiteId)
    // {
    //     $list = $this->subcontractor_wise_attendance_reports_export_model->get_jobsite($this->params_arr);
    //     $formattedList = array_map(function ($item) use ($iJobsiteId) {
    //         $selected = ($iJobsiteId == $item['iJobsiteId']);
    //         return ['id' => $item['iJobsiteId'], 'text' => $item['vJobSiteName'], 'selected' => $selected];
    //     }, $list);

    //     header('Content-Type: application/json');
    //     echo json_encode($formattedList);
    //     exit;
    // }

    // To Get filter data.
    public function get_filter_data()
    {
        // pr($this->params_arr,1);
        $data['subcontractor_wise_attendance_reports_export'] = $this->params_arr;
        $this->session->set_userdata($data);
        echo true;
    }

    // To clear filter data.
    public function clear_filter()
    {
        $this->session->unset_userdata('subcontractor_wise_attendance_reports_export');
        echo true;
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

    /**
     * Get jobsite popup data.
     *
     * @param int $iUserId User ID.
     * @return void
     */
    public function getJobsitePopup($iUserId)
    {
        $popupData = $this->subcontractor_wise_attendance_reports_export_model->get_user_jobsite($this->general->decrypt($iUserId));
        $data = [
            'popupData' => !empty($popupData) ? $popupData : [],
            'title' => "Jobsite Details",
            'module' => $this->module,
            'iframe' => isset($this->params_arr['iframe']) ? $this->params_arr['iframe'] : false,
            'page' => "subcontractor_wise_attendance_reports_export/view_assigned_jobsite"
        ];
        echo Modules::run('template/layout', $data);
    }

    public function get_jobsite()
    {
        $jobsiteId = $this->subcontractor_wise_attendance_reports_export_model->get_jobsite();

        $formattedList = array_map(function ($item) use ($jobsiteId) {
            // $selected = in_array($item['iUserId'], $workerid);
            return ['id' => $item['iJobsiteId'], 'text' => $item['vJobSiteName'], 'selected' => true];
        }, $jobsiteId);

        header('Content-Type: application/json');
        echo json_encode($formattedList);
        exit;
    }
}
