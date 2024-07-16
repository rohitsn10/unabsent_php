<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Static_pages extends MX_Controller
{
	private $params_arr = [];
	private $module = '';
	private $list_config = '';

	public function __construct()
	{
		parent::__construct();
		$this->load->model('static_pages_model');
		$this->_request_params();
		$this->module = 'master';
		$this->list_config = $this->static_pages_model->get_list_config();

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
			'title' => "Static Pages",
			'module' => $this->module,
			'page' => "static_pages/list_static_pages",
			'list_config' => $this->list_config
		];
		echo Modules::run('template/layout', $data);
	}

	/* 
		To fetch the data for listing
	*/
	public function getAjaxData()
	{
		$list = $this->static_pages_model->get_datatables($this->params_arr);	
		$data = $this->formatDataTableData($list);

		$output = [
			"draw" => $this->params_arr['draw'],
			"recordsTotal" => $this->static_pages_model->count_all(),
			"recordsFiltered" => $this->static_pages_model->count_filtered($this->params_arr),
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

		foreach ($list as $static_pages) {
			$no++;
			$edit_url = base_url('master/static_pages/add/') . $this->general->encrypt($static_pages->iStaticPageId);

			$row = [
				'vPageTitle' => $static_pages->vPageTitle,
				'action' => '<a href="' . $edit_url . '" title="Edit"><span class="icon-pencil"></span></a>'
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
		$list = $this->static_pages_model->get_datatables($this->params_arr);
		$data = $this->formatExportData($list);
		$csvContent = $this->generateCSV($data);

		header('Content-Type: text/csv');
		header('Content-Disposition: attachment; filename="static_pages_' . time() . '.csv"');
		echo $csvContent;
		exit();
	}

	/* 
		To format the export data
	*/
	private function formatExportData($list)
	{
		$data = [];
		foreach ($list as $static_pages) {
			$row = [
				'Page Title' => $static_pages->vPageTitle,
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
		fputcsv($output, ['Page Title']);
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
		$title = 'Add Static Pages';
		$btn_label = 'Add';

		if (!empty($id)) {
			$title = 'Edit Static Pages';
			$btn_label = 'Update';
			$list = $this->static_pages_model->get_data($this->general->decrypt($id));
		}
		$data = [
			'data' => !empty($list) ? $list : [],
			'btn_label' => $btn_label,
			'title' => $title,
			'module' => $this->module,
			'page' => "static_pages/add_static_pages"
		];
		echo Modules::run('template/layout', $data);
	}

	/* 
		To perform the add/update operation
	*/
	public function add_action()
	{

		if (!empty($this->params_arr['iStaticPageId'])) {
			$where = ['iStaticPageId' => $this->general->decrypt($this->params_arr['iStaticPageId'])];
			$this->params_arr['iModifiedBy'] = $this->params_arr['iAddedBy'];
            $this->params_arr['dtModifiedDate'] = date("Y-m-d H:i:s");
			unset($this->params_arr['iAddedBy']);
			unset($this->params_arr['iStaticPageId']);

			$this->static_pages_model->update($this->params_arr, $where);
			$message = 'Static Pages updated successfully';
		} else {
			unset($this->params_arr['iStaticPageId']);
            $this->params_arr['dtAddedDate'] = date("Y-m-d H:i:s");
			$this->static_pages_model->add($this->params_arr);
			$message = 'Static Pages added successfully';
		}
		echo json_encode(['success' => 1, 'message' => $message]);
		exit;

	}
}
