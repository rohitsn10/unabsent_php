<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Users_reports extends MX_Controller
{
    private $params_arr = [];
    private $module = '';
    private $list_config = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('users_reports_model');
        $this->_request_params();
        $this->module = 'reports';
        $this->list_config = $this->users_reports_model->get_list_config();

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
            'title' => "User Reports",
            'module' => $this->module,
            'page' => "users_reports/list_users_reports",
            'list_config' => $this->list_config,
            'filterData' => $this->session->userdata('users_reports'),
            'filter_arr' => $this->config->item('FILTER_ARR'),
        ];
        echo Modules::run('template/layout', $data);
    }

    /* 
		To fetch the data for listing
	*/
    public function getAjaxData()
    {
        $list = $this->users_reports_model->get_datatables($this->params_arr);
        $data = $this->formatDataTableData($list);

        $output = [
            "draw" => $this->params_arr['draw'],
            "recordsTotal" => $this->users_reports_model->count_all(),
            "recordsFiltered" => $this->users_reports_model->count_filtered($this->params_arr),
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

        foreach ($list as $users_reports) {
            $no++;

            $row = [
                'serial' => $no,
                'company_name' => isset($users_reports->company_name) ? $users_reports->company_name : "-",
                'user_name' => isset($users_reports->user_name) ? $users_reports->user_name : "-",
                'vDeviceCode' => isset($users_reports->vDeviceCode) ? $users_reports->vDeviceCode : "-",
                'vRoleName' => isset($users_reports->vRoleName) ? $users_reports->vRoleName : "-",
                'vJobSiteName' => isset($users_reports->vJobSiteName) ? $users_reports->vJobSiteName : "-",
                'iTotalHours' => isset($users_reports->iTotalHours) ? $users_reports->iTotalHours : "-",
                'iIdleHourse' => isset($users_reports->iIdleHourse) ? $users_reports->iIdleHourse : "-",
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
        $list = $this->users_reports_model->get_datatables($this->params_arr);
        $data = $this->formatExportData($list);
        $csvContent = $this->generateCSV($data);

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="users_reports_' . time() . '.csv"');
        echo $csvContent;
        exit();
    }

    /* 
		To format the export data
	*/
    private function formatExportData($list)
    {
        $data = [];
        foreach ($list as $users_reports) {
            $row = [
                'company_name' => isset($users_reports->company_name) ? $users_reports->company_name : "-",
                'user_name' => isset($users_reports->user_name) ? $users_reports->user_name : "-",
                'vDeviceCode' => isset($users_reports->vDeviceCode) ? $users_reports->vDeviceCode : "-",
                'vRoleName' => isset($users_reports->vRoleName) ? $users_reports->vRoleName : "-",
                'vJobSiteName' => isset($users_reports->vJobSiteName) ? $users_reports->vJobSiteName : "-",
                'iTotalHours' => isset($users_reports->iTotalHours) ? $users_reports->iTotalHours : "-",
                'iIdleHourse' => isset($users_reports->iIdleHourse) ? $users_reports->iIdleHourse : "-",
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
        fputcsv($output, ['Company Name', 'User Name', 'Assigned Device', 'User Role', 'Jobsite', 'Total Working Hrs', 'Total idle Hrs']);
        foreach ($data as $row) {
            fputcsv($output, $row);
        }
        fclose($output);
    }

    // To Get filter data.
    public function get_filter_data()
    {
        $data['users_reports'] = $this->params_arr;
        $this->session->set_userdata($data);
        echo true;
    }

    // To clear filter data.
    public function clear_filter()
    {
        $this->session->unset_userdata('users_reports');
        echo true;
    }
}
