<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Tracking_log extends MX_Controller
{
    private $params_arr = [];
    private $module = '';
    private $list_config = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('tracking_log_model');
        $this->_request_params();
        $this->module = 'tracking_management';
        $this->list_config = $this->tracking_log_model->get_list_config();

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
            'title' => "Tracking Log",
            'module' => $this->module,
            'page' => "tracking_log/list_tracking_log",
            'list_config' => $this->list_config,
            'filterData' => $this->session->userdata('tracking_log'),
            'filter_arr' => $this->config->item('FILTER_ARR'),
            'jobsite_arr' => $this->tracking_log_model->get_jobsite()
        ];

        echo Modules::run('template/layout', $data);
    }

    /* 
		To fetch the data for listing
	*/
    public function getAjaxData()
    {
        $list = $this->tracking_log_model->get_datatables($this->params_arr);
        $data = $this->formatDataTableData($list);

        $output = [
            "draw" => $this->params_arr['draw'],
            "recordsTotal" => $this->tracking_log_model->count_all(),
            "recordsFiltered" => $this->tracking_log_model->count_filtered($this->params_arr),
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

        foreach ($list as $tracking_log) {
            $no++;
            
            $edit_url = base_url('tracking_management/tracking_log_details/index/') . $this->general->encrypt($tracking_log->iUserId);
            $filterData = $this->session->userdata('tracking_log');
            if (!empty($filterData)) {
                $jobsiteId = $filterData['vJobsiteId'];
                $jobsite_url = base_url('tracking_management/tracking_log/get_jobsite_user_map/') . $jobsiteId . '/' . $this->general->encrypt($tracking_log->iUserId);
            }

            $row = [
                'serial' => $no,
                'vFullName' => fill_empty(ucfirst($tracking_log->vFullName)),
                'vPhoneNumber' => formatPhoneNumber($tracking_log->vPhoneNumber),
                'vRoleName' => $tracking_log->vRoleName,
                // 'vDeviceSerial' => $tracking_log->vDeviceSerial,
                'action' => '<a href="' . $edit_url . '" title="View" class="text-primary fs-15 mr-2"><i class="icon-eye"></i></a>',

            ];
            $data[] = $row;
        }

        return $data;
    }

    public function exportData()
    {
        ob_start();
        $list = $this->tracking_log_model->get_datatables($this->params_arr);
        $data = $this->formatExportData($list);
        $csvContent = $this->generateCSV($data);

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="Tracking Log_' . time() . '.csv"');
        echo $csvContent;
        exit();
    }

    /* 
		To format the export data
	*/
    private function formatExportData($list)
    {
        $data = [];
        foreach ($list as $tracking_log) {
            $row = [
                'Full Name' => fill_empty(ucfirst($tracking_log->vFullName)),
                'Phone Number' => formatPhoneNumber($tracking_log->vPhoneNumber),
                'Role Name' => $tracking_log->vRoleName,
                'Device Serial' => $tracking_log->vDeviceSerial,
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
        fputcsv($output, ['Full Name', 'Contact Number', 'User Type', 'Device Serial']);
        foreach ($data as $row) {
            fputcsv($output, $row);
        }
        fclose($output);
    }

    //  Retrieve and format job site data for use in a select dropdown.
    public function get_jobsite($iJobsiteId)
    {
        $list = $this->tracking_log_model->get_jobsite($this->params_arr);
        $formattedList = array_map(function ($item) use ($iJobsiteId) {
            $selected = ($iJobsiteId == $item['iJobsiteId']);
            return ['id' => $item['iJobsiteId'], 'text' => $item['vJobSiteName'], 'selected' => $selected];
        }, $list);

        header('Content-Type: application/json');
        echo json_encode($formattedList);
        exit;
    }

    // TO get filter data
    public function get_filter_data()
    {
        $data['tracking_log'] = $this->params_arr;
        $this->session->set_userdata($data);
        echo true;
    }

    // To clear filter data
    public function clear_filter()
    {
        $this->session->unset_userdata('tracking_log');
        echo true;
    }

    // public function get_supervisor($iJobsiteId, $iSupervisorId)
    // {
    //     $list = $this->tracking_log_model->get_supervisor($iJobsiteId, $this->params_arr);
    //     $formattedList = array_map(function ($item) use ($iSupervisorId) {
    //         $selected = ($iSupervisorId == $item['iUserId']);
    //         return ['id' => $item['iUserId'], 'text' => $item['vFullName'], 'selected' => $selected];
    //     }, $list);

    //     header('Content-Type: application/json');
    //     echo json_encode($formattedList);
    //     exit;
    // }

    //  Retrieve data for displaying worker details on a map popup.
    public function get_jobsite_user_map($iJobsiteId, $iUserId)
    {
        $popupData = $this->tracking_log_model->get_user_and_jobsite_on_map($iJobsiteId, $this->general->decrypt($iUserId));
        $address = $this->tracking_log_model->get_jobsite_address($iJobsiteId);
        $data = [
            'popupData' => !empty($popupData) ? $popupData : [],
            'address' => !empty($address) ? $address : [],
            'title' => "Worker Details",
            'module' => $this->module,
            'iframe' => isset($this->params_arr['iframe']) ? $this->params_arr['iframe'] : false,
            'page' => "tracking_log/view_jobsite_map"
        ];
        echo Modules::run('template/layout', $data);
    }
}
