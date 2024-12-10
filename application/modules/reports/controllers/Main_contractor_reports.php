<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Main_contractor_reports extends MX_Controller
{
    private $params_arr = [];
    private $module = '';
    private $list_config = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('main_contractor_reports_model');
        $this->_request_params();
        $this->module = 'reports';
        $this->list_config = $this->main_contractor_reports_model->get_list_config();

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
            'title' => "Main Contractor Reports",
            'module' => $this->module,
            'page' => "main_contractor_reports/list_main_contractor_reports",
            'list_config' => $this->list_config,
            'filterData' => $this->session->userdata('main_contractor_reports'),
            'filter_arr' => $this->config->item('FILTER_ARR'),
        ];
        echo Modules::run('template/layout', $data);
    }

    /* 
		To fetch the data for listing
	*/
    public function getAjaxData()
    {
        $list = $this->main_contractor_reports_model->get_datatables($this->params_arr);
        $data = $this->formatDataTableData($list);

        $output = [
            "draw" => $this->params_arr['draw'],
            "recordsTotal" => $this->main_contractor_reports_model->count_all(),
            "recordsFiltered" => $this->main_contractor_reports_model->count_filtered($this->params_arr),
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

        foreach ($list as $main_contractor_reports) {
            $no++;
            $device_url = base_url('reports/main_contractor_reports/getDevicePopup/') . $this->general->encrypt($main_contractor_reports->iUserId);
            $jobsite_url = base_url('reports/main_contractor_reports/getJobsitePopup/') . $this->general->encrypt($main_contractor_reports->iUserId);
            $user_url = base_url('reports/main_contractor_reports/getUserPopup/') . $this->general->encrypt($main_contractor_reports->iUserId);
            $sub_contractor_url = base_url('reports/main_contractor_reports/getSubcontractorPopup/') . $this->general->encrypt($main_contractor_reports->iUserId);
            $admin_url = base_url('reports/main_contractor_reports/getAdminPopup/') . $this->general->encrypt($main_contractor_reports->iUserId);

            $row = [
                'serial' => $no,
                'vFullName' => fill_empty(ucfirst($main_contractor_reports->vFullName)),
                'vPhoneNumber' => formatPhoneNumber($main_contractor_reports->vPhoneNumber),
                // 'iTrackingDeviceId' => '<span class="text-primary fs-15" onclick="openFancyBox(\'' . $device_url . '\', \'50%\', \'600px\')"  data-id="' . $this->general->encrypt($main_contractor_reports->iUserId) . '"> ' . $main_contractor_reports->devicecount . ' Devices</span>',
                'jobsite' => '<span class="text-primary fs-15" onclick="openFancyBox(\'' . $jobsite_url . '\', \'50%\', \'600px\')"  data-id="' . $this->general->encrypt($main_contractor_reports->iUserId) . '"> ' . $main_contractor_reports->jobsitecount . ' Jobsite</span>',
                'users' => '<span class="text-primary fs-15" onclick="openFancyBox(\'' . $user_url . '\', \'50%\', \'600px\')"  data-id="' . $this->general->encrypt($main_contractor_reports->iUserId) . '"> ' . $main_contractor_reports->userscount . ' Users</span>',
                'subadmin' => '<span class="text-primary fs-15" onclick="openFancyBox(\'' . $sub_contractor_url . '\', \'50%\', \'600px\')" data-id="' . $this->general->encrypt($main_contractor_reports->iUserId) . '"> ' . $main_contractor_reports->subcontractorcount . ' Sub Contractor</span>',
                'admin' => '<span class="text-primary fs-15" onclick="openFancyBox(\'' . $admin_url . '\', \'50%\', \'600px\')"  data-id="' . $this->general->encrypt($main_contractor_reports->iUserId) . '"> ' . $main_contractor_reports->admincount . ' Admin</span>'
            ];
            $data[] = $row;
        }

        return $data;
    }

    /* 
		To export the csv file
	*/
    public function exportData()
    {
        ob_start();
        $list = $this->main_contractor_reports_model->get_datatables($this->params_arr);
        $data = $this->formatExportData($list);
        $csvContent = $this->generateCSV($data);

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="main_contractor_reports_' . time() . '.csv"');
        echo $csvContent;
        exit();
    }

    /* 
		To format the export data
	*/
    private function formatExportData($list)
    {
        $data = [];
        $no = $this->params_arr['start'] ?? 0;

        foreach ($list as $main_contractor_reports) {
            $no++;
            $row = [
                'serial' => $no,
                'Full Name' => fill_empty(ucfirst($main_contractor_reports->vFullName)),
                'Phone Number' => formatPhoneNumber($main_contractor_reports->vPhoneNumber),
                'Numbers of Devices' => $main_contractor_reports->devicecount . ' Devices',
                'Numbers of Jobsite' => $main_contractor_reports->jobsitecount . ' Jobsite',
                'Numbers of Users' => $main_contractor_reports->userscount . ' Users',
                'Numbers of Sub Contractor' => $main_contractor_reports->subcontractorcount . ' Sub Contractor',
                'Number of Admin' => $main_contractor_reports->admincount . ' Admin'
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
        fputcsv($output, ['Sr. No.', 'Full Name', 'Phone Number', 'Numbers of Devices', 'Number of Jobsite', 'Number of User', 'Number of Sub-Contractor', 'Number of Admin']);
        foreach ($data as $row) {
            fputcsv($output, $row);
        }
        fclose($output);
    }

    /* In this function we get the data from modal and send in form of html table and send in to the popup */
    public function getDevicePopup($iUserId)
    {
        $popupData = $this->main_contractor_reports_model->get_device($this->general->decrypt($iUserId));
        $data = [
            'popupData' => !empty($popupData) ? $popupData : [],
            'title' => "Device Details",
            'module' => $this->module,
            'iframe' => isset($this->params_arr['iframe']) ? $this->params_arr['iframe'] : false,
            'page' => "main_contractor_reports/view_device_details"
        ];
        echo Modules::run('template/layout', $data);
    }

    /* In this function we get the data from modal and send in form of html table and send in to the popup */
    public function getJobsitePopup($iUserId)
    {
        $popupData = $this->main_contractor_reports_model->get_jobsite($this->general->decrypt($iUserId));
        $data = [
            'popupData' => !empty($popupData) ? $popupData : [],
            'title' => "Jobsite Details",
            'module' => $this->module,
            'iframe' => isset($this->params_arr['iframe']) ? $this->params_arr['iframe'] : false,
            'page' => "main_contractor_reports/view_jobsite_details"
        ];
        echo Modules::run('template/layout', $data);
    }

    /* In this function we get the data from modal and send in form of html table and send in to the popup */
    public function getUserPopup($iUserId)
    {
        $popupData = $this->main_contractor_reports_model->get_user($this->general->decrypt($iUserId));
        $data = [
            'popupData' => !empty($popupData) ? $popupData : [],
            'title' => "User Details",
            'module' => $this->module,
            'iframe' => isset($this->params_arr['iframe']) ? $this->params_arr['iframe'] : false,
            'page' => "main_contractor_reports/view_user_details"
        ];
        echo Modules::run('template/layout', $data);
    }

    /* In this function we get the data from modal and send in form of html table and send in to the popup */
    public function getSubContractorPopup($iUserId)
    {
        $popupData = $this->main_contractor_reports_model->get_sub_contractor($this->general->decrypt($iUserId));
        $data = [
            'popupData' => !empty($popupData) ? $popupData : [],
            'title' => "Sub Contractor Details",
            'module' => $this->module,
            'iframe' => isset($this->params_arr['iframe']) ? $this->params_arr['iframe'] : false,
            'page' => "main_contractor_reports/view_sub_contractor_details"
        ];
        echo Modules::run('template/layout', $data);
    }

    /* In this function we get the data from modal and send in form of html table and send in to the popup */
    public function getAdminPopup($iUserId)
    {
        $popupData = $this->main_contractor_reports_model->get_admin($this->general->decrypt($iUserId));
        $data = [
            'popupData' => !empty($popupData) ? $popupData : [],
            'title' => "Admin Details",
            'module' => $this->module,
            'iframe' => isset($this->params_arr['iframe']) ? $this->params_arr['iframe'] : false,
            'page' => "main_contractor_reports/view_admin_details"
        ];
        echo Modules::run('template/layout', $data);
    }

    // To Get filter data.
    public function get_filter_data()
    {
        $data['main_contractor_reports'] = $this->params_arr;
        $this->session->set_userdata($data);
        echo true;
    }

    // To clear filter data.
    public function clear_filter()
    {
        $this->session->unset_userdata('main_contractor_reports');
        echo true;
    }
}
