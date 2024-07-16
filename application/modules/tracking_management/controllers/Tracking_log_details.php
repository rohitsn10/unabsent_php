<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Tracking_log_details extends MX_Controller
{
    private $params_arr = [];
    private $module = '';
    private $list_config = '';

    public function __construct()
    {
        parent::__construct();
        $this->_request_params();
        $this->module = 'tracking_management';
        $this->load->model('tracking_log_details_model');
        $this->list_config = $this->tracking_log_details_model->get_list_config();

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
    public function index($workerId)
    {
        if (!empty($workerId)) {
            $list = $this->tracking_log_details_model->get_data($this->general->decrypt($workerId));
        }
        $total_working_hour = $this->tracking_log_details_model->get_total_hours($this->general->decrypt($workerId));
        $total_hour = $total_working_hour['fTotalHours'];

        $data = [
            'data' => !empty($list) ? $list : [],
            'total_hours' => $total_hour,
            'iWorkerId' => $workerId,
            'title' => "Tracking Log Details",
            'module' => $this->module,
            'page' => "tracking_log_details/view_tracking_log_details",
            'list_config' => $this->list_config
        ];
        // pr($data,1);
        echo Modules::run('template/layout', $data);
    }

    /* 
		To fetch the data for listing
	*/
    public function getAjaxData($workerId)
    {

        $list = $this->tracking_log_details_model->get_datatables($this->params_arr, $this->general->decrypt($workerId));
        $data = $this->formatDataTableData($list);
        $output = [
            "draw" => $this->params_arr['draw'],
            "recordsTotal" => $this->tracking_log_details_model->count_all($this->general->decrypt($workerId)),
            "recordsFiltered" => $this->tracking_log_details_model->count_filtered($this->params_arr, $this->general->decrypt($workerId)),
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

        foreach ($list as $tracking_log_details) {

            if (!empty($tracking_log_details->iDeviceId)) {
                $in_time = display_time($tracking_log_details->tInTime);
                $out_time = display_time($tracking_log_details->tOutTime);
            } else {
                $in_time = display_time_default($tracking_log_details->tInTime);
                $out_time = display_time_default($tracking_log_details->tOutTime);
            }
            $no++;
            $in_jobsite_url = base_url('tracking_management/tracking_log_details/get_jobsite_user_map/') . $tracking_log_details->in_jobsite . '/' . $this->general->encrypt($tracking_log_details->iUserId);
            $row = [
                'serial' => $no,
                'dInDate' => display_date($tracking_log_details->dInDate),
                'in_jobsite_name' => $tracking_log_details->in_jobsite_name,
                'tInTime' => $in_time,
                'tOutTime' => ($tracking_log_details->tOutTime == '00:00:00') ? '--' : display_time($tracking_log_details->tOutTime),
                'out_jobsite_name' => $tracking_log_details->out_jobsite_name,
                'fTotalHours' => $tracking_log_details->fTotalHours,
                'action' => '<span class="text-primary fs-15 mr-2" onclick="openFancyBox(\'' . $in_jobsite_url . '\', \'50%\', \'600px\')" data-id="' . $tracking_log_details->in_jobsite . '/' . $this->general->encrypt($tracking_log_details->iUserId) . '" title="Track User"><i class="icon-location-pin"></i></span>',

            ];
            $data[] = $row;
        }

        return $data;
    }

    public function exportData($workerId)
    {
        ob_start();
        $list = $this->tracking_log_details_model->get_datatables($this->params_arr, $this->general->decrypt($workerId));
        $data = $this->formatExportData($list);
        $csvContent = $this->generateCSV($data, $list[0]->vFullName);
        $name = strtolower(str_replace(" ", "_", $list[0]->vFullName));
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $name . '_tracking_log_details_' . time() . '.csv"');
        echo $csvContent;
        exit();
    }

    /* 
		To format the export data
	*/
    private function formatExportData($list)
    {
        $data = [];
        foreach ($list as $tracking_log_details) {
            $row = [
                'Date' => $tracking_log_details->dInDate,
                'In JobSite Name' => $tracking_log_details->in_jobsite_name,
                'In Time' => $tracking_log_details->tInTime,
                'Out Time' => $tracking_log_details->tOutTime,
                'Out JobSite Name' => $tracking_log_details->out_jobsite_name,
                'Total Hours' => $tracking_log_details->fTotalHours,
            ];
            $data[] = $row;
        }
        return $data;
    }

    /* 
		To insert the formated data into CSV with headings
	*/
    private function generateCSV($data, $name)
    {
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Full Name', $name]);
        fputcsv($output, ['Date', 'In JobSite Name', 'In Time', 'Out JobSite Name', 'Out Time', 'Total Hours']);
        foreach ($data as $row) {
            fputcsv($output, $row);
        }
        fclose($output);
    }

    //   Get the user and job site data for mapping and display on a popup.
    //  * This function retrieves user and job site data for a specific job site and user ID combination
    //  * to be displayed on a map popup. It fetches the popup data from the tracking log details model
    //  * and the address of the job site from the same model. The retrieved data is then passed to the
    //  * template layout view for rendering.
    public function get_jobsite_user_map($iJobsiteId, $iUserId)
    {
        $popupData = $this->tracking_log_details_model->get_user_and_jobsite_on_map($iJobsiteId, $this->general->decrypt($iUserId));
        $address = $this->tracking_log_details_model->get_jobsite_address($iJobsiteId);
        $data = [
            'popupData' => !empty($popupData) ? $popupData : [],
            'address' => !empty($address) ? $address : [],
            'title' => "User Location",
            'module' => $this->module,
            'iframe' => isset($this->params_arr['iframe']) ? $this->params_arr['iframe'] : false,
            'page' => "tracking_log_details/view_jobsite_map"
        ];
        echo Modules::run('template/layout', $data);
    }
}
