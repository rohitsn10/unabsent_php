<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Subcontractor_log extends MX_Controller
{
	private $params_arr = [];
	private $module = '';
	private $list_config = '';

	public function __construct()
	{
		parent::__construct();
		$this->load->model('subcontractor_log_model');
		$this->module = 'contractors_management';
		$this->_request_params();
		$this->list_config = $this->subcontractor_log_model->get_list_config();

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
			'user_id' => $this->general->decrypt($id),
			'title' => "User Log",
			'module' => $this->module,
			'page' => "sub_contractors/subcontractor_log",
			'list_config' => $this->list_config
		];
		echo Modules::run('template/layout_blank', $data);
	}

	/* 
		To fetch the data for listing
	*/
	public function getAjaxData($id)
	{
		$id = $this->general->decrypt($id);
		$list = $this->subcontractor_log_model->get_datatables($this->params_arr, $id);
		$data = $this->formatDataTableData($list);

		$output = [
			"draw" => $this->params_arr['draw'],
			"recordsTotal" => $this->subcontractor_log_model->count_all($this->general->decrypt($id)),
			"recordsFiltered" => $this->subcontractor_log_model->count_filtered($this->params_arr, $this->general->decrypt($id)),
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

		foreach ($list as $user_log) {

			// Create the row for the DataTable
			$row = [
				'vEntityAction' => fill_empty(ucfirst($user_log->vEntityAction)),
				'vFullName' => fill_empty(ucfirst($user_log->vFullName)),
				'changes' => fill_empty($this->convert_json($user_log->tEntityJson)),
				'dtAddedDate' => display_date($user_log->dtAddedDate)
			];
			$data[] = $row;
		}

		return $data;
	}

	public function convert_json($tEntityJson,$csv=false)
	{
		$formattedResult = '';
		$column_name = [
			'vFullName' => 'Full Name',
			'vPhoneNumber' => 'Phone Number',
			'vProfileImage' => 'Profile Image',
			'iJobsiteId' => 'Jobsite'

		];
		if (!empty($tEntityJson)) {
			$json = json_decode($tEntityJson, true);
			$i = 0;
			foreach ($json as $key => $value) {
				$oldValue = !empty($value['old']) ? $value['old'] : '---';
				if ($key == 'iJobsiteId') {
					$oldIds = explode(',', $value['old']);
					$newIds = explode(',', $value['new']);
					$oldValue = $this->subcontractor_log_model->get_jobsite_name($oldIds);
					$newValue = $this->subcontractor_log_model->get_jobsite_name($newIds);
					$formattedResult .= ucfirst($column_name[$key]) . " from " . $oldValue . " to " . $newValue;
					if($i > 0){
						if($csv){
							$formattedResult .= "\n";
						}else{
							$formattedResult .= "<br>";
						}
					}
				} else {
					if($i > 0){
						if($csv){
							$formattedResult .= "\n";
						}else{
							$formattedResult .= "<br>";
						}
					}
					$formattedResult .= ucfirst($column_name[$key]) . " from " . $oldValue . " to " . $value['new'];
				}
				$i++;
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
		$list = $this->subcontractor_log_model->get_datatables($this->params_arr, $this->general->decrypt($id));
		$data = $this->formatExportData($list);
		$csvContent = $this->generateCSV($data);

		header('Content-Type: text/csv');
		header('Content-Disposition: attachment; filename="subcontractor_log' . time() . '.csv"');
		echo $csvContent;
		exit();
	}

	/* 
		To format the export data
	*/
	private function formatExportData($list)
	{
		$data = [];
		foreach ($list as $user_log) {
			$row = [
				'vEntityAction' => fill_empty(ucfirst($user_log->vEntityAction)),
				'vFullName' => fill_empty(ucfirst($user_log->vFullName)),
				'changes' => fill_empty($this->convert_json($user_log->tEntityJson,true)),
				'dtAddedDate' => display_date($user_log->dtAddedDate)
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
		fputcsv($output, ['Action', 'Action By', 'Changes', 'Modified Date']);
		foreach ($data as $row) {
			fputcsv($output, $row);
		}
		fclose($output);
	}
}
