<?php
defined('BASEPATH') or exit('No direct script access allowed');

class System_emails extends MX_Controller
{
	private $params_arr = [];
	private $module = '';
	private $list_config = '';

	public function __construct()
	{
		parent::__construct();
		$this->load->model('system_emails_model');
		$this->_request_params();
		$this->module = 'master';
		$this->list_config = $this->system_emails_model->get_list_config();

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
			'title' => "System Emails",
			'module' => $this->module,
			'page' => "system_emails/list_system_emails",
			'list_config' => $this->list_config
		];
		echo Modules::run('template/layout', $data);
	}

	/* 
		To fetch the data for listing
	*/
	public function getAjaxData()
	{
		$list = $this->system_emails_model->get_datatables($this->params_arr);
		$data = $this->formatDataTableData($list);

		$output = [
			"draw" => $this->params_arr['draw'],
			"recordsTotal" => $this->system_emails_model->count_all(),
			"recordsFiltered" => $this->system_emails_model->count_filtered($this->params_arr),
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
		foreach ($list as $system_emails) {
			$edit_url = base_url('master/system_emails/add/') . $this->general->encrypt($system_emails->iEmailTemplateId);

			$row = [
				'vEmailTitle' => '<a href="' . $edit_url . '" title="Edit" class="link-success fs-15">' . $system_emails->vEmailTitle . '</a>',
				'vEmailCode' => $system_emails->vEmailCode,
				'vFromName' => $system_emails->vFromName,
				'eStatus' => ucfirst($system_emails->eStatus),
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
		$list = $this->system_emails_model->get_datatables($this->params_arr);
		$data = $this->formatExportData($list);
		$csvContent = $this->generateCSV($data);

		header('Content-Type: text/csv');
		header('Content-Disposition: attachment; filename="System Email_' . time() . '.csv"');
		echo $csvContent;
		exit();
	}

	/* 
		To format the export data
	*/
	private function formatExportData($list)
	{
		$data = [];
		foreach ($list as $system_emails) {
			$row = [
				'Email Title' => $system_emails->vEmailTitle,
				'Email Code' => $system_emails->vEmailCode,
				'From Name' => $system_emails->vFromName,
				'Status' => ucfirst($system_emails->eStatus),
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
		fputcsv($output, ['Email Title', 'Email Code', 'From Name', 'Status']);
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
		$title = 'Add System Emails';
		$btn_label = 'Add';

		if (!empty($id)) {
			$title = 'Edit System Emails';
			$btn_label = 'Update';
			$list = $this->system_emails_model->get_data($this->general->decrypt($id));
		}
		$data = [
			'data' => !empty($list) ? $list : [],
			'btn_label' => $btn_label,
			'title' => $title,
			'module' => $this->module,
			'page' => "system_emails/add_system_emails"
		];
		echo Modules::run('template/layout', $data);
	}

	/* 
	This function is used to add or update the data in the table
	 */

	public function add_action()
	{
		$response = [];
		$message = '';

		try {
			$email_var = isset($this->params_arr['email_var']) ? $this->params_arr['email_var'] : '';
			$iEmailTemplateId = isset($this->params_arr['iEmailTemplateId']) ? $this->general->decrypt($this->params_arr['iEmailTemplateId']) : '';
			unset($this->params_arr['email_var']);
			if (!empty($this->params_arr['iEmailTemplateId'])) {
				$where = ['iEmailTemplateId' => $this->general->decrypt($this->params_arr['iEmailTemplateId'])];
				$this->params_arr['iModifiedBy'] = $this->params_arr['iAddedBy'];
				$this->params_arr['dtModifiedDate'] = date("Y-m-d H:i:s");
				unset($this->params_arr['iAddedBy']);
				unset($this->params_arr['iEmailTemplateId']);
				$this->system_emails_model->update($this->params_arr, $where);
				$message = 'Email updated successfully';
			} else {
				unset($this->params_arr['iEmailTemplateId']);
				$this->params_arr['dtAddedDate'] = date("Y-m-d H:i:s");
				$this->params_arr['iEmailTemplateId'] = $this->system_emails_model->add($this->params_arr);
				$message = 'Email added successfully';
			}

			if (!empty($email_var)) {
				$this->add_update_email_temp_var($email_var, $iEmailTemplateId);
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
	Update or add email template variables.
	 */
	private function add_update_email_temp_var($email_var, $iEmailTemplateId)
	{
		$email_var_arr = explode(',', $email_var);
		$this->system_emails_model->delete($iEmailTemplateId);
		$insert_arr = [];
		foreach ($email_var_arr as $item) {
			$insert_arr[] = array(
				"vVarName" => $item,
				"iEmailTemplateId" => $iEmailTemplateId
			);
		}
		$this->system_emails_model->insert_var($insert_arr);
	}
}
