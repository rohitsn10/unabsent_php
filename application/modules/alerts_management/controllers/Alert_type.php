<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Alert_type extends MX_Controller
{
	private $params_arr = [];
	private $module = '';
	private $list_config = '';

	public function __construct()
	{
		parent::__construct();
		$this->load->model('alert_type_model');
		$this->_request_params();
		$this->module = 'alerts_management';
		$this->list_config = $this->alert_type_model->get_list_config();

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
			'title' => "Alert Type",
			'module' => $this->module,
			'page' => "alert_type/list_alert_type",
			'list_config' => $this->list_config
		];
		echo Modules::run('template/layout', $data);
	}

	/* 
		To fetch the data for listing
	*/
	public function getAjaxData()
	{
		$list = $this->alert_type_model->get_datatables($this->params_arr);
		$data = $this->formatDataTableData($list);

		$output = [
			"draw" => $this->params_arr['draw'],
			"recordsTotal" => $this->alert_type_model->count_all(),
			"recordsFiltered" => $this->alert_type_model->count_filtered($this->params_arr),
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
		$i = 1;

		foreach ($list as $alert_type) {
			$no++;
			$edit_url = base_url('alerts_management/alert_type/add/') . $this->general->encrypt($alert_type->iAlertTypeId);

			$row = [
				'serial' => $no,
				'vAlertTypeName' => $alert_type->vAlertTypeName,
				'eStatus' => ucfirst($alert_type->eStatus),
				'dtAddedDate' => display_date($alert_type->dtAddedDate),
				'action' => '<a href="' . $edit_url . '" title="Edit" class="text-primary fs-15"><i class="icon-pencil"></i></a>'

			];
			$data[] = $row;
			$i++;
		}

		return $data;
	}

	/* 
		To export the csv file
	*/
	public function exportData()
	{
		ob_start();
		$list = $this->alert_type_model->get_datatables($this->params_arr);
		$data = $this->formatExportData($list);
		$csvContent = $this->generateCSV($data);

		header('Content-Type: text/csv');
		header('Content-Disposition: attachment; filename="alert_type_' . time() . '.csv"');
		echo $csvContent;
		exit();
	}

	/* 
		To format the export data
	*/
	private function formatExportData($list)
	{
		$data = [];
		foreach ($list as $alert_type) {
			$row = [
				'Alert Type' => $alert_type->vAlertTypeName,
				'Color Code' => $alert_type->vTypeColor,
				'Status' => ucfirst($alert_type->eStatus),
				'Added Date' => display_date($alert_type->dtAddedDate),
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
		fputcsv($output, ['Alert Type', 'Color Code', 'Status', 'Added Date']);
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
		$title = 'Add Alert Type';
		$btn_label = 'Add';

		if (!empty($id)) {
			$title = 'Edit Alert Type';
			$btn_label = 'Update';
			$list = $this->alert_type_model->get_data($this->general->decrypt($id));
		}
		$data = [
			'data' => !empty($list) ? $list : [],
			'btn_label' => $btn_label,
			'title' => $title,
			'module' => $this->module,
			'page' => "alert_type/add_alert_type"
		];
		echo Modules::run('template/layout', $data);
	}

	/* 
		To perform the add/update operation
	*/
	public function add_action()
	{

		$response = [];
		$message = '';
		try {
			if (!empty($this->params_arr['iAlertTypeId'])) {
				$where = ['iAlertTypeId' => $this->general->decrypt($this->params_arr['iAlertTypeId'])];
				$this->params_arr['iModifiedBy'] = $this->params_arr['iAddedBy'];
				$this->params_arr['dtModifiedDate'] = date("Y-m-d H:i:s");
				unset($this->params_arr['iAddedBy']);
				unset($this->params_arr['iAlertTypeId']);
				$this->alert_type_model->update($this->params_arr, $where);
				$message = 'Alert Type updated successfully';
			} else {
				unset($this->params_arr['iAlertTypeId']);
				$this->params_arr['dtAddedDate'] = date("Y-m-d H:i:s");
				$this->alert_type_model->add($this->params_arr);
				$message = 'Alert Type added successfully';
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


	// public function deletealertType()
	// {
	// 	$AlertTypeId = isset($this->params_arr['iAlertTypeId']) ? $this->params_arr['iAlertTypeId'] : '';
	// 	$alertTypeCount = $this->alert_type_model->get_delete_popup($AlertTypeId);

	// 	if ($alertTypeCount > 0) {
	// 		echo json_encode(['status' => 'error']);
	// 		exit;
	// 	} else {
	// 		$where = ['iAlertTypeId' => $this->params_arr['iAlertTypeId']];
	// 		$data['iRecDeleted'] = 1;
	// 		$this->alert_type_model->update($data, $where);
	// 		echo json_encode(['status' => 'success', 'message' => 'Alert Type deleted successfully']);
	// 		exit;
	// 	}
	// }

	//this function check alert existence
	public function alert_type_check($id)
	{
		$alertTypeExists = $this->alert_type_model->alert_type_check($this->params_arr, $this->general->decrypt($id));
		if ($alertTypeExists > 0) {
			echo json_encode(false);
		} else {
			echo json_encode(true);
		}
	}
}
