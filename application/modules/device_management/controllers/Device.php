<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Device extends MX_Controller
{
	private $params_arr = [];
	private $module = '';
	private $list_config = '';

	public function __construct()
	{
		parent::__construct();
		$this->load->model('device_model');
		$this->_request_params();
		$this->module = 'device_management';
		$this->list_config = $this->device_model->get_list_config();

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
			'title' => "Device",
			'module' => $this->module,
			'page' => "device/list_device",
			'list_config' => $this->list_config
		];
		echo Modules::run('template/layout', $data);
	}

	/* 
		To fetch the data for listing
	*/
	public function getAjaxData()
	{
		$list = $this->device_model->get_datatables($this->params_arr);
		$data = $this->formatDataTableData($list);

		$output = [
			"draw" => $this->params_arr['draw'],
			"recordsTotal" => $this->device_model->count_all(),
			"recordsFiltered" => $this->device_model->count_filtered($this->params_arr),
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

		foreach ($list as $device) {
			$no++;
			$edit_url = base_url('device_management/device/add/') . $this->general->encrypt($device->iDeviceId);

			$row = [
				'serial' => $no,
				'vDeviceCode' => $device->vDeviceCode,
				'vDeviceSerial' => $device->vDeviceSerial,
				'action' => '<a href="' . $edit_url . '" title="Edit" class="text-primary fs-15 mr-4"><i class="icon-pencil"></i></a>
                <span class="text-danger fs-15 delete_device" data-id="' . $device->iDeviceId . '"><i class="icon-trash"></i></span>',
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
		$list = $this->device_model->get_datatables($this->params_arr);
		$data = $this->formatExportData($list);
		$csvContent = $this->generateCSV($data);

		header('Content-Type: text/csv');
		header('Content-Disposition: attachment; filename="device' . time() . '.csv"');
		echo $csvContent;
		exit();
	}

	/* 
		To format the export data
	*/
	private function formatExportData($list)
	{
		$data = [];
		foreach ($list as $device) {
			$row = [
				'Device Code' => $device->vDeviceCode,
				'Device Serial' => $device->vDeviceSerial,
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
		fputcsv($output, ['Device Code', 'Device Serial']);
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
		$title = 'Add Device';
		$btn_label = 'Add';

		if (!empty($id)) {
			$title = 'Edit Device';
			$btn_label = 'Update';
			$list = $this->device_model->get_data($this->general->decrypt($id));
		}
		$data = [
			'data' => !empty($list) ? $list : [],
			'btn_label' => $btn_label,
			'title' => $title,
			'module' => $this->module,
			'page' => "device/add_device"
		];
		echo Modules::run('template/layout', $data);
	}

	/* 
		To add or update device data
	*/
	public function add_action()
	{
		$response = [];
		$message = '';
		try {
			if (!empty($this->params_arr['iDeviceId'])) {
				$deviceId = $this->general->decrypt($this->params_arr['iDeviceId']);
				$this->params_arr['iAdminId'] = $this->general->decrypt($this->params_arr['iAdminId']);

				$oldData = $this->device_model->get_data($deviceId);
				$where = ['iDeviceId' => $deviceId];
				$this->params_arr['iModifiedBy'] = $this->params_arr['iAddedBy'];
				$this->params_arr['dtModifiedDate'] = date("Y-m-d H:i:s");
				unset($this->params_arr['iAddedBy']);
				unset($this->params_arr['iDeviceId']);
				$this->device_model->update($this->params_arr, $where);
				$message = 'Device updated successfully';

				$this->general->device_log_activity($deviceId, 'update', $oldData, $this->params_arr);
			} else {
				unset($this->params_arr['iDeviceId']);
				$this->params_arr['dtAddedDate'] = date("Y-m-d H:i:s");
				$deviceId = $this->device_model->add($this->params_arr);
				$message = 'Device added successfully';
				$this->general->device_log_activity($deviceId, 'add');
			}

			$response = [
				'status' => 'success',
				'message' => $message
			];
		} catch (Exception $e) {
			$response = [
				'status' => 'fail',
				'message' => $e->getMessage()
			];
		}
		echo json_encode($response);
		exit;
	}

	/* 
		To delete a device
	*/
	public function deleteDevice()
	{
		$where = ['iDeviceId' => $this->params_arr['iDeviceId']];
		$data['iRecDeleted'] = 1;
		$this->device_model->update($data, $where);
		echo json_encode(['status' => 'success', 'message' => 'Device deleted successfully']);
		exit;
	}

	/* 
		To check if device serial already exists
	*/
	public function deviceSerial_check($id)
	{
		$deviceserialExists = $this->device_model->deviceSerial_check($this->params_arr, $this->general->encrypt($id));
		if ($deviceserialExists > 0) {
			echo json_encode(false);
		} else {
			echo json_encode(true);
		}
	}

	/* 
		To get the admin 
	*/
	public function get_main_contractor($iUserId)
	{
		$list = $this->device_model->get_main_contractor();
		$formattedList = array_map(function ($item) use ($iUserId) {
			$selected = ($this->general->decrypt($iUserId) == $item['iUserId']);

			return ['id' => $this->general->encrypt($item['iUserId']), 'text' => $item['vFullName'], 'selected' => $selected];
		}, $list);

		header('Content-Type: application/json');
		echo json_encode($formattedList);
		exit;
	}
}
