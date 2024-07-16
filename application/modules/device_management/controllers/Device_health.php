<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Device_health extends MX_Controller
{
	private $params_arr = [];
	private $module = '';
	private $list_config = '';

	public function __construct()
	{
		parent::__construct();
		$this->load->model('device_health_model');
		$this->module = 'device_management';
		$this->_request_params();
		$this->list_config = $this->device_health_model->get_list_config();

		$this->permission->check_label($this->router->class)->redirect();
		if (!$this->session->userdata('isLogIn'))
			redirect('login');
	}

	public function _request_params()
	{
		$this->params_arr = array_merge($this->input->get(NULL, TRUE) ?? [], $this->input->post(NULL, TRUE) ?? []);
	}

	/* To display the list page */
	public function index()
	{
		$data = [
			'title' => "Device Health",
			'module' => $this->module,
			'page' => "device_health/list_device_health",
			'list_config' => $this->list_config,
			'device_count' => $this->device_health_model->count_all(),
		];
		echo Modules::run('template/layout', $data);
	}

	/* To fetch the data for listing */
	public function getAjaxData()
	{
		$list = $this->device_health_model->get_datatables($this->params_arr);
		$data = $this->formatDataTableData($list);

		$output = [
			"draw" => $this->params_arr['draw'],
			"recordsTotal" => $this->device_health_model->count_all(),
			"recordsFiltered" => $this->device_health_model->count_filtered($this->params_arr),
			"data" => $data,
		];
		echo json_encode($output);
	}

	/* Convert the raw data in to required format needed in listing view */
	private function formatDataTableData($list)
	{
		$data = [];
		$no = $this->params_arr['start'] ?? 0;

		foreach ($list as $device_health) {
			$no++;
			$device_health_url = base_url('device_management/device_health/view_device_detail/') . $this->general->encrypt($device_health->iDeviceId);

			$row = [
				'serial' => $no,
				'vDeviceCode' => $device_health->vDeviceCode,
				'vDeviceSerial' => $device_health->vDeviceSerial,
				'action' => '<a href="' . $device_health_url . '" title="View Device Details" class="text-primary fs-15"><i class="icon-eye"></i></a>',
			];
			$data[] = $row;
		}

		return $data;
	}

	/* To export the csv file */
	public function exportData()
	{
		ob_start();
		$list = $this->device_health_model->get_datatables($this->params_arr);
		$data = $this->formatExportData($list);
		$csvContent = $this->generateCSV($data);

		header('Content-Type: text/csv');
		header('Content-Disposition: attachment; filename="device_health' . time() . '.csv"');
		echo $csvContent;
		exit();
	}

	/* To format the export data */
	private function formatExportData($list)
	{
		$data = [];
		foreach ($list as $device_health) {
			$row = [
				'Serial' => $no,
				'Device Code' => $device_health->vDeviceSerial,
				'Device Serial' => $device_health->vDeviceSerial,
				// 'Battery Percentage' => $device_health->vBatteryPercentage,
			];
			$data[] = $row;
		}
		return $data;
	}

	/* To insert the formated data into CSV with headings */
	private function generateCSV($data)
	{
		$output = fopen('php://output', 'w');
		fputcsv($output, ['Sr. no.','Device Code', 'Device Serial']);
		foreach ($data as $row) {
			fputcsv($output, $row);
		}
		fclose($output);
	}

	// Displays the view for device details.
	public function view_device_detail($id = '')
	{
		$data = [
			'id' =>  isset($id) ? $id : '',
			'title' => "Device Details",
			'module' => $this->module,
			'page' => "device_health/device_tabs",
		];
		echo Modules::run('template/layout', $data);
	}
	
	//  Displays the tab for device details.
	public function device_detail_tab($id = '')
    {
        $btn_label = '';
        $title = '';
        $device_data = $this->device_health_model->getDeviceDetails($this->general->decrypt($id));
        $data = [
            'data' => !empty($device_data) ? $device_data : [],
            'title' => $title,
            'btn_label' => $btn_label,
            'module' => $this->module,
            'page' => "device_health/view_device_detail"
        ];
        echo Modules::run('template/layout_blank', $data);
    }	
}
