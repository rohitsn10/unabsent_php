<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Jobsite_stage extends MX_Controller
{
	private $params_arr = [];
	private $module = '';
	private $list_config = '';

	public function __construct()
	{
		parent::__construct();
		$this->load->model('jobsite_stage_model');
		$this->_request_params();
		$this->module = 'jobsite_management';
		$this->list_config = $this->jobsite_stage_model->get_list_config();

		$this->permission->check_label($this->router->class)->redirect();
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
			'title' => "Jobsite Stages",
			'module' => $this->module,
			'page' => "jobsite_stage/list_jobsite_stage",
			'list_config' => $this->list_config
		];
		echo Modules::run('template/layout', $data);
	}

	/* 
		To fetch the data for listing
	*/
	public function getAjaxData()
	{
		$list = $this->jobsite_stage_model->get_datatables($this->params_arr);
		$data = $this->formatDataTableData($list);

		$output = [
			"draw" => $this->params_arr['draw'],
			"recordsTotal" => $this->jobsite_stage_model->count_all(),
			"recordsFiltered" => $this->jobsite_stage_model->count_filtered($this->params_arr),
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

		foreach ($list as $jobsite_stage) {
			$no++;
			$edit_url = base_url('jobsite_management/jobsite_stage/add/') . $this->general->encrypt($jobsite_stage->iJobStatusId);
			$action = '';
			if($jobsite_stage->iAddedBy != 0 || $this->session->userdata('vRoleCode') == 'superadmin' || $this->session->userdata['vRoleCode'] == 'sub_admin'){
				$action = '<a href="' . $edit_url . '" title="Edit" class="text-primary mr-2 fs-15"><i class="icon-pencil"></i></a>';
			}
			$row = [
				'serial' => $i,
				'vJobName' => $jobsite_stage->vJobName,
				'eStatus' => ucfirst($jobsite_stage->eStatus),
				'dtAddedDate' => display_date($jobsite_stage->dtAddedDate),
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
		$list = $this->jobsite_stage_model->get_datatables($this->params_arr);
		$data = $this->formatExportData($list);
		$csvContent = $this->generateCSV($data);

		header('Content-Type: text/csv');
		header('Content-Disposition: attachment; filename="jobsite_stage_' . time() . '.csv"');
		echo $csvContent;
		exit();
	}

	/* 
		To format the export data
	*/
	private function formatExportData($list)
	{
		$data = [];
		foreach ($list as $jobsite_stage) {
			$row = [
				'stage' => $jobsite_stage->vJobName,
				'Status' => ucfirst($jobsite_stage->eStatus),
				'dtAddedDate' => display_date($jobsite_stage->dtAddedDate),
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
		fputcsv($output, ['stage', 'Status', 'Added Date']);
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
		$title = 'Add Job Stages';
		$btn_label = 'Add';

		if (!empty($id)) {
			$title = 'Edit Job Stages';
			$btn_label = 'Update';
			$list = $this->jobsite_stage_model->get_data($this->general->decrypt($id));
		}
		$data = [
			'data' => !empty($list) ? $list : [],
			'btn_label' => $btn_label,
			'title' => $title,
			'module' => $this->module,
			'page' => "jobsite_stage/add_jobsite_stage"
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
			if (!empty($this->params_arr['iJobStatusId'])) {
				$where = ['iJobStatusId' => $this->general->decrypt($this->params_arr['iJobStatusId'])];
				$this->params_arr['iModifiedBy'] = $this->params_arr['iAddedBy'];
				$this->params_arr['dtModifiedDate'] = date("Y-m-d H:i:s");
				unset($this->params_arr['iAddedBy']);
				unset($this->params_arr['iJobStatusId']);
				$this->jobsite_stage_model->update($this->params_arr, $where);
				$message = 'Jobsite status updated successfully';
			} else {
				$this->params_arr['iAddedBy'] = $this->params_arr['iAddedBy'];
				unset($this->params_arr['iJobStatusId']);
				$this->params_arr['dtAddedDate'] = date("Y-m-d H:i:s");
				$this->jobsite_stage_model->add($this->params_arr);
				$message = 'Jobsite status added successfully';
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
	public function jobsiteStage_check($id)
	{
		$jobsitestageExists = $this->jobsite_stage_model->jobsiteStage_check($this->params_arr, $this->general->decrypt($id));
		if ($jobsitestageExists > 0) {
			echo json_encode(false);
		} else {
			echo json_encode(true);
		}
	}
}
