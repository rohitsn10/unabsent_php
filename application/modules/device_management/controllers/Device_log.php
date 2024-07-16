<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Device_log extends MX_Controller
{
	private $params_arr = [];
	private $module = '';
	private $list_config = '';

	public function __construct()
	{
		parent::__construct();
		$this->load->model('device_log_model');
		$this->module = 'device_management';
		$this->_request_params();
		$this->list_config = $this->device_log_model->get_list_config();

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
	public function index($id = '')
	{

		$data = [
			'device_id' => $id,
			'title' => "Device Log",
			'module' => $this->module,
			'page' => "device_health/list_device_log",
			'list_config' => $this->list_config
		];
		echo Modules::run('template/layout_blank', $data);
	}

	/* 
		To fetch the data for listing
	*/
	public function getAjaxData($id)
	{
		$list = $this->device_log_model->get_datatables($this->params_arr, $this->general->decrypt($id));
		$data = $this->formatDataTableData($list);

		$output = [
			"draw" => $this->params_arr['draw'],
			"recordsTotal" => $this->device_log_model->count_all($this->general->decrypt($id)),
			"recordsFiltered" => $this->device_log_model->count_filtered($this->params_arr, $this->general->decrypt($id)),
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

		foreach ($list as $device_log) {

			// Create the row for the DataTable
			$row = [
				'vActivityName' => fill_empty(ucfirst($device_log->vActivityName)),
				'vFullName' => fill_empty(ucfirst($device_log->vFullName)),
				'changes' => fill_empty($this->convert_json($device_log->tJson)),
				'dtAddedDate' => date($device_log->dtAddedDate)	
			];
			$data[] = $row;
		}

		return $data;
	}

	/* 
		to convert the update json to human readable sentence
	*/
	public function convert_json($tjson)
	{
		$formattedResult = '';
		$column_name = [
			'vDeviceSerial'=>'Device Serial',
			'vIpAddress'=>'IP Address',
			'vSimNumber'=>'Sim Number',
			'vPhoneNumber'=>'Phone Number',
			'vClientIp'=>'Client IP',
			'vTimeInterval'=>'Time Interval',
			'vBatteryPercentage' => 'Battery Percentage',
			'iAdminId' => 'Main Contractor',
		];
		if (!empty($tjson)) {
			$json = json_decode($tjson, true);
			foreach ($json as $key => $value) {
				$formattedResult .= ucfirst($column_name[$key]) . " from " . $value['old'] . " to " . $value['new'] . "<br>";
			}
		}

		return $formattedResult;
	}


	/* 
		To export the csv file
	*/
	public function exportData($id)
	{
		ob_start();
		$list = $this->device_log_model->get_datatables($this->params_arr,$id);
		$data = $this->formatExportData($list);
		$csvContent = $this->generateCSV($data);

		header('Content-Type: text/csv');
		header('Content-Disposition: attachment; filename="device_log' . time() . '.csv"');
		echo $csvContent;
		exit();
	}

	/* 
		To format the export data
	*/
	private function formatExportData($list)
	{
		$data = [];
		foreach ($list as $device_log) {
			$row = [
				'vActivityName' => fill_empty(ucfirst($device_log->vActivityName)),
				'vFullName' => fill_empty(ucfirst($device_log->vFullName)),
				'changes' => fill_empty($this->convert_json($device_log->tJson)),
				'dtAddedDate' => date($device_log->dtAddedDate)	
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
		fputcsv($output, ['Action','Action By','Changes','Modified Date']);
		foreach ($data as $row) {
			fputcsv($output, $row);
		}
		fclose($output);
	}
}
