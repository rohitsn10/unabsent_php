<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Device_reports extends MX_Controller
{
    private $params_arr = [];
    private $module = '';
    private $list_config = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('device_reports_model');
        $this->_request_params();
        $this->module = 'reports';
        $this->list_config = $this->device_reports_model->get_list_config();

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
            'title' => "Device Reports",
            'module' => $this->module,
            'page' => "device_reports/list_device_reports",
            'list_config' => $this->list_config,
            'filterData' => $this->session->userdata('device_reports'),
            'filter_arr' => $this->config->item('FILTER_ARR'),
        ];
        echo Modules::run('template/layout', $data);
    }

    /* 
		To fetch the data for listing
	*/
    public function getAjaxData()
    {
        $list = $this->device_reports_model->get_datatables($this->params_arr);
        $data = $this->formatDataTableData($list);

        $output = [
            "draw" => $this->params_arr['draw'],
            "recordsTotal" => $this->device_reports_model->count_all(),
            "recordsFiltered" => $this->device_reports_model->count_filtered($this->params_arr),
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

        foreach ($list as $device_reports) {
            $no++;
            $edit_url = base_url('reports/device_reports/add/') . $device_reports->iDeviceId;

            $row = [
                'serial' => $no,
                'vDeviceCode' => $device_reports->vDeviceCode,
                'vDeviceSerial' => $device_reports->vDeviceSerial,
                'vFullName' => isset($device_reports->vFullName) ? $device_reports->vFullName : '-',
                // 'vBatteryPercentage' => $device_reports->vBatteryPercentage ."%",
                // 'no_of_time_device_switched_off' =>   '-',
            ];
            $data[] = $row;
        }

        return $data;
    }

    public function exportData()
    {
        ob_start();
        $list = $this->device_reports_model->get_datatables($this->params_arr);
        $data = $this->formatExportData($list);
        $csvContent = $this->generateCSV($data);

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="device_reports_' . time() . '.csv"');
        echo $csvContent;
        exit();
    }

    /* 
		To format the export data
	*/
    private function formatExportData($list)
    {
        $data = [];
        $no = 1;
        foreach ($list as $device_reports) {
            $row = [
                'serial' => $no,
                'vDeviceCode' => $device_reports->vDeviceCode,
                'vDeviceSerial' => $device_reports->vDeviceSerial,
                'vFullName' => isset($device_reports->vFullName) ? $device_reports->vFullName : '-',
            ];
            $data[] = $row;
            $no++;
        }
        return $data;
    }

    /* 
		To insert the formated data into CSV with headings
	*/
    private function generateCSV($data)
    {
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Sr. No.', 'Device Code', 'Device Serial Number',    'Assigned User']);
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
        $title = 'Add Device Reports';
        $btn_label = 'Add';

        if (!empty($id)) {
            $title = 'Edit Device Reports';
            $btn_label = 'Update';
            $list = $this->device_reports_model->get_data($id);
        }
        $data = [
            'data' => !empty($list) ? $list : [],
            'btn_label' => $btn_label,
            'title' => $title,
            'module' => $this->module,
            'page' => "device_reports/add_device_reports"
        ];
        echo Modules::run('template/layout', $data);
    }

    // To Get filter data.
    public function get_filter_data()
    {
        $data['device_reports'] = $this->params_arr;
        $this->session->set_userdata($data);
        echo true;
    }
    // To clear filter data.
    public function clear_filter()
    {
        $this->session->unset_userdata('device_reports');
        echo true;
    }
}
