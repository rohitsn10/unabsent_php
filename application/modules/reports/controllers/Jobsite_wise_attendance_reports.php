<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Jobsite_wise_attendance_reports extends MX_Controller
{
    private $params_arr = [];
    private $module = '';
    private $list_config = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('jobsite_wise_attendance_reports_model');
        $this->_request_params();
        $this->module = 'reports';
        $this->list_config = $this->jobsite_wise_attendance_reports_model->get_list_config();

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
            'title' => "Jobsite Wise Attendance",
            'module' => $this->module,
            'page' => "jobsite_wise_attendance_reports/list_jobsite_wise_attendance_reports",
            'list_config' => $this->list_config,
            'filterData' => $this->session->userdata('jobsite_wise_attendance_reports'),
            'filter_arr' => $this->config->item('FILTER_ARR_ATTENDENCE'),
            'jobsite_arr' => $this->jobsite_wise_attendance_reports_model->get_jobsite(),

        ];

        echo Modules::run('template/layout', $data);
    }

    /* 
		To fetch the data for listing
	*/
    public function getAjaxData()
    {
        $list = $this->jobsite_wise_attendance_reports_model->get_datatables($this->params_arr);
        $data = $this->formatDataTableData($list);

        $output = [
            "draw" => $this->params_arr['draw'],
            "recordsTotal" => $this->jobsite_wise_attendance_reports_model->count_all(),
            "recordsFiltered" => $this->jobsite_wise_attendance_reports_model->count_filtered($this->params_arr),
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
        $area_arr = $this->jobsite_wise_attendance_reports_model->get_area();

        foreach ($list as $jobsite_wise_attendance_reports) {
            $no++;

            $in_time = $out_time = '--';
            if (!empty($jobsite_wise_attendance_reports->iDeviceId)) {
                $in_time = display_time($jobsite_wise_attendance_reports->tInTime);
                $out_time = display_time($jobsite_wise_attendance_reports->tOutTime);
            } else {
                $in_time = display_time_default($jobsite_wise_attendance_reports->tInTime);
                $out_time = display_time_default($jobsite_wise_attendance_reports->tOutTime);
            }


            $in_area_name = $this->get_area_name($jobsite_wise_attendance_reports->vInLatitude, $jobsite_wise_attendance_reports->vInLongitude, $area_arr);
            $out_area_name = $this->get_area_name($jobsite_wise_attendance_reports->vOutLatitude, $jobsite_wise_attendance_reports->vOutLongitude, $area_arr);

            // Constructing the link
            $inLocation = '';
            if (!empty($jobsite_wise_attendance_reports->vInLatitude) && !empty($jobsite_wise_attendance_reports->vInLongitude)) {
                $inLocation = '<a class="btn btn-primary" style="color: white;" target="_blank" href="https://www.google.com/maps/search/?api=1&query=' . $jobsite_wise_attendance_reports->vInLatitude . ',' . $jobsite_wise_attendance_reports->vInLongitude . '">' . htmlspecialchars($in_area_name) . '</a>';
            }

            $outLocation = '';
            if (!empty($jobsite_wise_attendance_reports->vOutLatitude) && !empty($jobsite_wise_attendance_reports->vOutLongitude)) {
                $outLocation = '<a class="btn btn-primary" style="color: white;" target="_blank" href="https://www.google.com/maps/search/?api=1&query=' . $jobsite_wise_attendance_reports->vInLatitude . ',' . $jobsite_wise_attendance_reports->vInLongitude . '">' . htmlspecialchars($out_area_name) . '</a>';
            }

            // $assigned_jobsites = htmlspecialchars($jobsite_wise_attendance_reports->assignedJobsites);
            $jobsiteCount = $jobsite_wise_attendance_reports->jobsiteCount;
            $jobsite_url = base_url('attendance_reports/jobsite_wise_attendance_reports/getJobsitePopup/') . $this->general->encrypt($jobsite_wise_attendance_reports->iUserId);

            $row = [
                'serial' => $no,
                'vFullName' => fill_empty(ucfirst($jobsite_wise_attendance_reports->vFullName)),
                'vRoleName' => $jobsite_wise_attendance_reports->vRoleName,
                'dInDate' => display_date($jobsite_wise_attendance_reports->dInDate),
                'Injobsite' => $jobsite_wise_attendance_reports->Injobsite, // Include the link here
                'tInTime' => $in_time,
                'InLocation' => $inLocation,
                'Outjobsite' => $jobsite_wise_attendance_reports->Outjobsite,
                'tOutTime' => ($jobsite_wise_attendance_reports->tOutTime == '00:00:00') ? '--' : $out_time,
                'OutLocation' => $outLocation,
                'fTotalHours' => $jobsite_wise_attendance_reports->fTotalHours,
                'jobsite_names' => '<span class="text-primary fs-15" onclick="openFancyBox(\'' . $jobsite_url . '\', \'50%\', \'600px\')"  data-id="' . $this->general->encrypt($jobsite_wise_attendance_reports->iUserId) . '"> ' . ($jobsite_wise_attendance_reports->jobsiteCount == 0 || $jobsite_wise_attendance_reports->jobsiteCount == 1 ? $jobsite_wise_attendance_reports->jobsiteCount . ' Jobsite' : $jobsite_wise_attendance_reports->jobsiteCount . ' Jobsites') . '</span>',
                'taken_by' => $jobsite_wise_attendance_reports->taken_by,
            ];
            $data[] = $row;
        }

        return $data;
    }

    // To export the data in excel format or csv format
    public function exportData()
    {
        ob_start();
        $list = $this->jobsite_wise_attendance_reports_model->get_datatables($this->params_arr);
        $data = $this->formatExportData($list);
        $csvContent = $this->generateCSV($data);

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="jobsite_wise_attendance_reports_' . time() . '.csv"');
        echo $csvContent;
        exit();
    }

    /* 
		To format the export data
	*/
    private function formatExportData($list)
    {
        $data = [];
        $area_arr = $this->jobsite_wise_attendance_reports_model->get_area();


        foreach ($list as $jobsite_wise_attendance_reports) {

            $in_time = $out_time = '--';
            if (!empty($jobsite_wise_attendance_reports->iDeviceId)) {
                $in_time = display_time($jobsite_wise_attendance_reports->tInTime);
                $out_time = display_time($jobsite_wise_attendance_reports->tOutTime);
            } else {
                $in_time = display_time_default($jobsite_wise_attendance_reports->tInTime);
                $out_time = display_time_default($jobsite_wise_attendance_reports->tOutTime);
            }

            $in_area_name = $this->get_area_name($jobsite_wise_attendance_reports->vInLatitude, $jobsite_wise_attendance_reports->vInLongitude, $area_arr);
            $out_area_name = $this->get_area_name($jobsite_wise_attendance_reports->vOutLatitude, $jobsite_wise_attendance_reports->vOutLongitude, $area_arr);

            $row = [
                'User Name' => fill_empty(ucfirst($jobsite_wise_attendance_reports->vFullName)),
                'Role Name' => $jobsite_wise_attendance_reports->vRoleName,
                'Date' => $jobsite_wise_attendance_reports->dInDate,
                'Injobsite' => $jobsite_wise_attendance_reports->Injobsite, // Include the link here
                'tInTime' => $in_time,
            ];

            if (!empty($jobsite_wise_attendance_reports->vInLatitude) && !empty($jobsite_wise_attendance_reports->vInLongitude)) {
                $row['inLocation'] = 'https://www.google.com/maps/search/?api=1&query=' . $jobsite_wise_attendance_reports->vInLatitude . ',' . $jobsite_wise_attendance_reports->vInLongitude . '  (' . $in_area_name . ')';
            } else {
                $row['inLocation'] = "";
            }

            $row['Outjobsite'] = fill_empty(ucfirst($jobsite_wise_attendance_reports->Outjobsite));
            $row['tOutTime'] = $out_time;

            if (!empty($jobsite_wise_attendance_reports->vOutLatitude) && !empty($jobsite_wise_attendance_reports->vOutLongitude)) {
                $row['outLocation'] = 'https://www.google.com/maps/search/?api=1&query=' . $jobsite_wise_attendance_reports->vOutLatitude . ',' . $jobsite_wise_attendance_reports->vOutLongitude . '  (' . $out_area_name . ')';
            } else {
                $row['outLocation'] = "";
            }

            $row['fTotalHours'] = $jobsite_wise_attendance_reports->fTotalHours;

            $row['jobsite_names'] = $jobsite_wise_attendance_reports->jobsite_names;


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
        fputcsv($output, ['User Name', 'Role Name', 'Date', 'In jobsite', 'In Time',  'In Location', 'Out Jobsite', 'Out Time', 'Out Location', 'Total Hours', 'Assigned Jobsite']);
        foreach ($data as $row) {
            fputcsv($output, $row);
        }
        fclose($output);
    }

    // To Get jobsite details.
    // public function get_jobsite($iJobsiteId)
    // {
    //     $list = $this->jobsite_wise_attendance_reports_model->get_jobsite($this->params_arr);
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
        $data['jobsite_wise_attendance_reports'] = $this->params_arr;
        $this->session->set_userdata($data);
        echo true;
    }

    // To clear filter data.
    public function clear_filter()
    {
        $this->session->unset_userdata('jobsite_wise_attendance_reports');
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
        $popupData = $this->jobsite_wise_attendance_reports_model->get_user_jobsite($this->general->decrypt($iUserId));
        $data = [
            'popupData' => !empty($popupData) ? $popupData : [],
            'title' => "Jobsite Details",
            'module' => $this->module,
            'iframe' => isset($this->params_arr['iframe']) ? $this->params_arr['iframe'] : false,
            'page' => "jobsite_wise_attendance_reports/view_assigned_jobsite"
        ];
        echo Modules::run('template/layout', $data);
    }

    public function get_jobsite()
    {
        $jobsiteId = $this->jobsite_wise_attendance_reports_model->get_jobsite();

        $formattedList = array_map(function ($item) use ($jobsiteId) {
            // $selected = in_array($item['iUserId'], $workerid);
            return ['id' => $item['iJobsiteId'], 'text' => $item['vJobSiteName'], 'selected' => true];
        }, $jobsiteId);

        header('Content-Type: application/json');
        echo json_encode($formattedList);
        exit;
    }
}
