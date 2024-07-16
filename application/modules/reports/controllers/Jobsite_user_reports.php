<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Jobsite_user_reports extends MX_Controller
{
    private $params_arr = [];
    private $module = '';
    private $list_config = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('jobsite_user_reports_model');
        $this->_request_params();
        $this->module = 'reports';
        $this->list_config = $this->jobsite_user_reports_model->get_list_config();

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
            'title' => "Jobsite User Reports",
            'module' => $this->module,
            'page' => "jobsite_user_reports/list_jobsite_user_reports",
            'list_config' => $this->list_config,
            'filterData' => $this->session->userdata('jobsite_user_reports'),
            'filter_arr' => $this->config->item('FILTER_ARR'),
            'jobsite_arr' => $this->jobsite_user_reports_model->get_jobsite()
        ];

        echo Modules::run('template/layout', $data);
    }

    /* 
		To fetch the data for listing
	*/
    public function getAjaxData()
    {
        $list = $this->jobsite_user_reports_model->get_datatables($this->params_arr);
        $data = $this->formatDataTableData($list);

        $output = [
            "draw" => $this->params_arr['draw'],
            "recordsTotal" => $this->jobsite_user_reports_model->count_all(),
            "recordsFiltered" => $this->jobsite_user_reports_model->count_filtered($this->params_arr),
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

        foreach ($list as $jobsite_user_reports) {
            $no++;
            $edit_url = base_url('reports/jobsite_user_reports/add/') . $jobsite_user_reports->iUserId;

            $row = [
                'serial' => $no,
                'vFullName' => fill_empty(ucfirst($jobsite_user_reports->vFullName)),
                'vPhoneNumber' => formatPhoneNumber($jobsite_user_reports->vPhoneNumber),
                'vRoleName' => $jobsite_user_reports->vRoleName,
            ];
            $data[] = $row;
        }

        return $data;
    }

    public function exportData()
    {
        ob_start();
        $list = $this->jobsite_user_reports_model->get_datatables($this->params_arr);
        $data = $this->formatExportData($list);
        $csvContent = $this->generateCSV($data);

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="jobsite_user_reports_' . time() . '.csv"');
        echo $csvContent;
        exit();
    }

    /* 
		To format the export data
	*/
    private function formatExportData($list)
    {
        $data = [];
        foreach ($list as $jobsite_user_reports) {
            $row = [
                'vFullName' => fill_empty(ucfirst($jobsite_user_reports->vFullName)),
                'vRoleName' => $jobsite_user_reports->vRoleName,
                'vPhoneNumber' => formatPhoneNumber($jobsite_user_reports->vPhoneNumber),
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
        fputcsv($output, ['User Name', 'User Type', 'Contact Number']);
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
        $title = 'Add Jobsite user Reports';
        $btn_label = 'Add';

        if (!empty($id)) {
            $title = 'Edit Jobsite user Reports';
            $btn_label = 'Update';
            $list = $this->jobsite_user_reports_model->get_data($id);
        }
        $data = [
            'data' => !empty($list) ? $list : [],
            'btn_label' => $btn_label,
            'title' => $title,
            'module' => $this->module,
            'page' => "jobsite_user_reports/add_jobsite_user_reports"
        ];
        echo Modules::run('template/layout', $data);
    }

    /**
     * To Get jobsite details.
     */
    public function get_jobsite($iJobsiteId)
    {
        $list = $this->jobsite_user_reports_model->get_jobsite($this->params_arr);
        $formattedList = array_map(function ($item) use ($iJobsiteId) {
            $selected = ($iJobsiteId == $item['iJobsiteId']);
            return ['id' => $item['iJobsiteId'], 'text' => $item['vJobSiteName'], 'selected' => $selected];
        }, $list);

        header('Content-Type: application/json');
        echo json_encode($formattedList);
        exit;
    }

    // To Get filter data.
    public function get_filter_data()
    {
        $data['jobsite_user_reports'] = $this->params_arr;
        $this->session->set_userdata($data);
        echo true;
    }

    // To clear filter data.
    public function clear_filter()
    {
        $this->session->unset_userdata('jobsite_user_reports');
        echo true;
    }
}
