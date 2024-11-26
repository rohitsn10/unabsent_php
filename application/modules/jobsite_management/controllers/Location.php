<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Location extends MX_Controller
{
	private $params_arr = [];
	private $module = '';
	private $list_config = '';

	public function __construct()
	{
		parent::__construct();
		$this->load->model('location_model');
		$this->_request_params();
		$this->module = 'jobsite_management';
		$this->list_config = $this->location_model->get_list_config();

		$this->permission->check_label($this->router->class)->redirect();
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
	public function index()
	{
		$data = [
			'title' => "Location",
			'module' => $this->module,
			'page' => "location/list_location",
			'list_config' => $this->list_config
		];
		echo Modules::run('template/layout', $data);
	}

	/* 
		To fetch the data for listing
	*/
	public function getAjaxData()
	{
		$list = $this->location_model->get_datatables($this->params_arr);
		$data = $this->formatDataTableData($list);

		$output = [
			"draw" => $this->params_arr['draw'],
			"recordsTotal" => $this->location_model->count_all(),
			"recordsFiltered" => $this->location_model->count_filtered($this->params_arr),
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

		foreach ($list as $location) {
			$no++;
			$edit_url = base_url('jobsite_management/location/add/') . $this->general->encrypt($location->iLocationId);
			$action = '<a href="' . $edit_url . '" title="Edit" class="text-primary mr-2 fs-15"><i class="icon-pencil"></i></a>';
			$row = [
				'serial' => $i,
				'vLocationName' => $location->vLocationName,
				'eStatus' => ucfirst($location->eStatus),
				'dtAddedDate' => display_date($location->dtAddedDate),
				'action' => $action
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
		$list = $this->location_model->get_datatables($this->params_arr);
		$data = $this->formatExportData($list);
		$csvContent = $this->generateCSV($data);

		header('Content-Type: text/csv');
		header('Content-Disposition: attachment; filename="location_' . time() . '.csv"');
		echo $csvContent;
		exit();
	}

	/* 
		To format the export data
	*/
	private function formatExportData($list)
	{
		$data = [];
		foreach ($list as $location) {
			$row = [
				'Location' => $location->vLocationName,
				'Status' => ucfirst($location->eStatus),
				'AddedDate' => display_date($location->dtAddedDate),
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
		fputcsv($output, ['Location', 'Status', 'Added Date']);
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
		$title = 'Add Location';
		$btn_label = 'Add';

		if (!empty($id)) {
			$title = 'Edit Location';
			$btn_label = 'Update';
			$list = $this->location_model->get_data($this->general->decrypt($id));
		}
		$data = [
			'data' => !empty($list) ? $list : [],
			'btn_label' => $btn_label,
			'title' => $title,
			'module' => $this->module,
			'page' => "location/add_location"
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
			if (!empty($this->params_arr['iLocationId'])) {
				$where = ['iLocationId' => $this->general->decrypt($this->params_arr['iLocationId'])];
				$this->params_arr['iModifiedBy'] = $this->params_arr['iAddedBy'];
				$this->params_arr['dtModifiedDate'] = date("Y-m-d H:i:s");
				unset($this->params_arr['iAddedBy']);
				unset($this->params_arr['iLocationId']);
				$this->location_model->update($this->params_arr, $where);
				$message = 'Location updated successfully';
			} else {
				$this->params_arr['iAddedBy'] = $this->params_arr['iAddedBy'];
				unset($this->params_arr['iLocationId']);
				$this->params_arr['dtAddedDate'] = date("Y-m-d H:i:s");
				$this->location_model->add($this->params_arr);
				$message = 'Location added successfully';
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
	// Check jobsite stage existence 
	public function location_check($id)
	{
		$locationExists = $this->location_model->location_check($this->params_arr, $this->general->decrypt($id));
		if ($locationExists > 0) {
			echo json_encode(false);
		} else {
			echo json_encode(true);
		}
	}
}
