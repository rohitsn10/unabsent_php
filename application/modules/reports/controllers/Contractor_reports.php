<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Contractor_reports extends MX_Controller
{
    private $params_arr = [];
    private $module = '';
    private $list_config = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('contractor_reports_model');
        $this->_request_params();
        $this->module = 'reports';
        $this->list_config = $this->contractor_reports_model->get_list_config();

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
            'title' => "Contractor Reports",
            'module' => $this->module,
            'page' => "contractor_reports/list_contractor_reports",
            'list_config' => $this->list_config,
            'filterData' => $this->session->userdata('contractor_reports'),
            'filter_arr' => $this->config->item('FILTER_ARR'),
        ];
        echo Modules::run('template/layout', $data);
    }

    /* 
		To fetch the data for listing
	*/
    public function getAjaxData()
    {
        $list = $this->contractor_reports_model->get_datatables($this->params_arr);
        $data = $this->formatDataTableData($list);

        $output = [
            "draw" => $this->params_arr['draw'],
            "recordsTotal" => $this->contractor_reports_model->count_all(),
            "recordsFiltered" => $this->contractor_reports_model->count_filtered($this->params_arr), // Pass month and year to count_filtered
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

        foreach ($list as $contractor_reports) {
            $no++;
            // $device_url = base_url('reports/contractor_reports/getDevicePopup/') . $contractor_reports->iUserId;
            $jobsite_url = base_url('reports/contractor_reports/getJobsitePopup/') . $this->general->encrypt($contractor_reports->iUserId);
            $user_url = base_url('reports/contractor_reports/getUserPopup/') . $this->general->encrypt($contractor_reports->iUserId);

            $row = [
                'serial' => $no,
                'vVendorName' => fill_empty(ucfirst($contractor_reports->vVendorName)),
                'vPhoneNumber' => formatPhoneNumber($contractor_reports->vPhoneNumber),
                // 'iTrackingDeviceId' => '<span class="text-primary fs-15" onclick="openFancyBox(\'' . $device_url . '\', \'50%\', \'600px\')"  data-id="' . $this->general->encrypt($contractor_reports->iUserId) . '"> ' . ($contractor_reports->devicecount == 0 || $contractor_reports->devicecount == 1 ? $contractor_reports->devicecount.' Device' : $contractor_reports->devicecount.' Devices') . '</span>',
                'iUserId' => '<span class="text-primary fs-15" onclick="openFancyBox(\'' . $jobsite_url . '\', \'50%\', \'600px\')"  data-id="' . $this->general->encrypt($contractor_reports->iUserId) . '"> ' . ($contractor_reports->jobsitecount == 0 || $contractor_reports->jobsitecount == 1 ? $contractor_reports->jobsitecount . ' Jobsite' : $contractor_reports->jobsitecount . ' Jobsites') . '</span>',
                'users' => '<span class="text-primary fs-15" onclick="openFancyBox(\'' . $user_url . '\', \'50%\', \'600px\')"  data-id="' . $this->general->encrypt($contractor_reports->iUserId) . '"> ' . ($contractor_reports->userscount == 0 || $contractor_reports->userscount == 1 ? $contractor_reports->userscount . ' User' : $contractor_reports->userscount . ' Users') . '</span>',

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
        $list = $this->contractor_reports_model->get_datatables($this->params_arr);
        $data = $this->formatExportData($list);
        $csvContent = $this->generateCSV($data);

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="contractor_reports_' . time() . '.csv"');
        echo $csvContent;
        exit();
    }

    /* 
		To format the export data
	*/
    private function formatExportData($list)
    {
        $data = [];
        foreach ($list as $contractor_reports) {
            $row = [
                'Vendor Name' => fill_empty(ucfirst($contractor_reports->vVendorName)),
                'Phone Number' => formatPhoneNumber($contractor_reports->vPhoneNumber),
                // 'iTrackingDeviceId' => $contractor_reports->devicecount . ' Devices',
                'Number of Jobsite' => $contractor_reports->jobsitecount . ' Jobsite',
                'Number of Users' => $contractor_reports->userscount . ' Users',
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
        fputcsv($output, ['Vendor Name', 'Phone Number', 'Number of Jobsite', 'Number of Users']);
        foreach ($data as $row) {
            fputcsv($output, $row);
        }
        fclose($output);
    }

    /* 
		To display the add/update form
	*/
    public function add($id = '')
    {
        $title = 'Add Contractor Reports';
        $btn_label = 'Add';

        if (!empty($id)) {
            $title = 'Edit Contractor Reports';
            $btn_label = 'Update';
            $list = $this->contractor_reports_model->get_data($id);
        }
        $data = [
            'data' => !empty($list) ? $list : [],
            'btn_label' => $btn_label,
            'title' => $title,
            'module' => $this->module,
            'page' => "contractor_reports/add_contractor_reports"
        ];
        echo Modules::run('template/layout', $data);
    }

    /* In this function we get the data from modal and send in form of html table and send in to the popup */
    public function getJobsitePopup($iUserId)
    {
        $popupData = $this->contractor_reports_model->get_jobsite($this->general->decrypt($iUserId));
        $data = [
            'popupData' => !empty($popupData) ? $popupData : [],
            'title' => "Jobsite Details",
            'module' => $this->module,
            'iframe' => isset($this->params_arr['iframe']) ? $this->params_arr['iframe'] : false,
            'page' => "contractor_reports/view_jobsite_details"
        ];
        echo Modules::run('template/layout', $data);
    }

    /* In this function we get the data from modal and send in form of html table and send in to the popup */
    public function getUserPopup($iUserId)
    {
        $popupData = $this->contractor_reports_model->get_user($this->general->decrypt($iUserId));
        $data = [
            'popupData' => !empty($popupData) ? $popupData : [],
            'title' => "User Details",
            'module' => $this->module,
            'iframe' => isset($this->params_arr['iframe']) ? $this->params_arr['iframe'] : false,
            'page' => "contractor_reports/view_user_details"
        ];
        echo Modules::run('template/layout', $data);
    }

    // To Get filter data.
    public function get_filter_data()
    {
        $data['contractor_reports'] = $this->params_arr;
        $this->session->set_userdata($data);
        echo true;
    }

    // To clear filter data.
    public function clear_filter()
    {
        $this->session->unset_userdata('contractor_reports');
        echo true;
    }
}
