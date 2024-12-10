<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Alert_log extends MX_Controller
{
    private $params_arr = [];
    private $module = '';
    private $list_config = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('alert_log_model');
        $this->_request_params();
        $this->module = 'alerts_management';
        $this->list_config = $this->alert_log_model->get_list_config();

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
    public function index($id)
    {
        $data = [
            'alert_id' => $this->general->decrypt($id),
            'title' => "Alert Logs",
            'module' => $this->module,
            'page' => "alert_log/list_alert_log",
            'list_config' => $this->list_config
        ];

        echo Modules::run('template/layout', $data);
    }

    /* 
		To fetch the data for listing
	*/
    public function getAjaxData($id)
    {
        $list = $this->alert_log_model->get_datatables($this->params_arr,$this->general->decrypt($id));
        $data = $this->formatDataTableData($list);
        $output = [
            "draw" => $this->params_arr['draw'],
            "recordsTotal" => $this->alert_log_model->count_all($this->general->decrypt($id)),
            "recordsFiltered" => $this->alert_log_model->count_filtered($this->params_arr,$this->general->decrypt($id)),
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

        foreach ($list as $alert_log) {
            $no++;

            $row = [
				'vFullName' => $alert_log->vFullName,
				'vRoleName' => $alert_log->vRoleName,
                'eStatus' => ($alert_log->eStatus == 'sent') ? 'sent' : '---',
				'dtAddedDate' => display_date_time($alert_log->dtAddedDate),
            ];
            $data[] = $row;
        }

        return $data;
    }

    /* 
		To export the csv file
	*/
    public function exportData($id)
    {
        ob_start();
        $list = $this->alert_log_model->get_datatables($this->params_arr,$this->general->decrypt($id));
        $data = $this->formatExportData($list);
        $csvContent = $this->generateCSV($data);

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="alert_log_' . time() . '.csv"');
        echo $csvContent;
        exit();
    }

    /* 
		To format the export data
	*/
    private function formatExportData($list)
    {
        $data = [];
        foreach ($list as $alert_log) {
            $row = [
                'vFullName' => $alert_log->vFullName,
				'vRoleName' => $alert_log->vRoleName,
                'eStatus' => ucfirst($alert_log->eStatus),
				'dtAddedDate' => display_date_time($alert_log->dtAddedDate),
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
        fputcsv($output, ['Full Name','Device Token', 'Title','Message','Device Type','Status', 'Sent On']);
        foreach ($data as $row) {
            fputcsv($output, $row);
        }
        fclose($output);
    }
}
