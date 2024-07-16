<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Role extends MX_Controller
{
	private $params_arr = [];
	private $module = '';
	private $list_config = '';

	public function __construct()
	{
		parent::__construct();
		$this->load->model('role_model');
		$this->_request_params();
		$this->module = 'role_permission';
		$this->list_config = $this->role_model->get_list_config();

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
			'title' => "User Role",
			'module' => $this->module,
			'page' => "role/list_role",
			'list_config' => $this->list_config
		];
		echo Modules::run('template/layout', $data);
	}

	/*
		To fetch the data for listing
	*/
	public function getAjaxData()
	{
		$list = $this->role_model->get_datatables($this->params_arr);
		$data = $this->formatDataTableData($list);

		$output = [
			"draw" => $this->params_arr['draw'],
			"recordsTotal" => $this->role_model->count_all(),
			"recordsFiltered" => $this->role_model->count_filtered($this->params_arr),
			"data" => $data,
		];
		echo json_encode($output);
	}

	private function formatDataTableData($list)
	{
		$data = [];
		$no = $this->params_arr['start'] ?? 0;
		$i = 1;

		foreach ($list as $role) {
			$no++;
			$edit_url = base_url('role_permission/role/add/') . $this->general->encrypt($role->iRoleId);

			$row = [
				'serial' => $no,
				'vRoleName' => $role->vRoleName,
				'dtAddedDate' => display_date($role->dtAddedDate),
				'action' => '<a href="' . $edit_url . '"><i class="icon-pencil text-primary"></i></span></a>',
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
		$list = $this->role_model->get_datatables($this->params_arr);
		$data = $this->formatExportData($list);
		$csvContent = $this->generateCSV($data);

		header('Content-Type: text/csv');
		header('Content-Disposition: attachment; filename="user_roles_' . time() . '.csv"');
		echo $csvContent;
		exit();
	}

	/*
		To format the export data
	*/
	private function formatExportData($list)
	{
		$data = [];
		foreach ($list as $role) {
			$row = [
				'Role Name' => $role->vRoleName,
				'Added Date' => display_date($role->dtAddedDate)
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
		fputcsv($output, ['Role Name', 'Added Date']);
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
		$title = 'Add Role';
		$btn_label = 'Add';

		if (!empty($id)) {
			$title = 'Edit Role';
			$btn_label = 'Update';
		}
		$data = [
			'data' => !empty($list) ? $list : [],
			'btn_label' => $btn_label,
			'title' => $title,
			'module' => $this->module,
			'page' => "role/add_role"
		];
		$data['roleData'] = $this->role_model->get_data($this->general->decrypt($id));
		$data['modules'] = $this->role_model->get_module();
		$data['roleAcc'] = $this->role_model->get_roleAcc($this->general->decrypt($id));
		echo Modules::run('template/layout', $data);
	}

	/*
		To perform the add/update operation
	*/
	public function add_action()
	{
		$role_id  	   = isset($this->params_arr['iRoleId']) ? $this->general->decrypt($this->params_arr['iRoleId']) : [];
		$module  	   = isset($this->params_arr['vModuleName']) ? $this->params_arr['vModuleName'] : [];
		$menu_id  	   = isset($this->params_arr['iMenuId']) ? $this->params_arr['iMenuId'] : [];
		$create  	   = isset($this->params_arr['create']) ? $this->params_arr['create'] : [];
		$read  	   	   = isset($this->params_arr['read']) ? $this->params_arr['read'] : [];
		$update  	   = isset($this->params_arr['edit']) ? $this->params_arr['edit'] : [];
		$delete  	   = isset($this->params_arr['delete']) ? $this->params_arr['delete'] : [];

		if (!empty($this->params_arr['iRoleId'])) {
			/* edit */
			$where = ['iRoleId' => $this->params_arr['iRoleId']];
			unset($this->params_arr['vModuleName']);
			unset($this->params_arr['iMenuId']);
			unset($this->params_arr['create']);
			unset($this->params_arr['read']);
			unset($this->params_arr['edit']);
			unset($this->params_arr['delete']);
			unset($this->params_arr['iRoleId']);
			$this->role_model->update($this->params_arr, $where);
		} else {
			unset($this->params_arr['vModuleName']);
			unset($this->params_arr['iMenuId']);
			unset($this->params_arr['create']);
			unset($this->params_arr['read']);
			unset($this->params_arr['edit']);
			unset($this->params_arr['delete']);
			unset($this->params_arr['iRoleId']);
			$role_id = $this->role_model->add($this->params_arr);
		}

		$new_array = array();
		for ($m = 0; $m < sizeof($module); $m++) {
			for ($i = 0; $i < sizeof($menu_id[$m]); $i++) {
				for ($j = 0; $j < sizeof($menu_id[$m][$i]); $j++) {
					$dataStore = array(
						'iRoleId'   	=> $role_id,
						'iMenuId'   	=> $menu_id[$m][$i][$j],
						'bAdd'   		=> (!empty($create[$m][$i][$j]) ? $create[$m][$i][$j] : 0),
						'bUpdate'     	=> (!empty($update[$m][$i][$j]) ? $update[$m][$i][$j] : 0),
						'bView'  		=> (!empty($read[$m][$i][$j]) ? $read[$m][$i][$j] : 0),
						'bDelete'   	=> (!empty($delete[$m][$i][$j]) ? $delete[$m][$i][$j] : 0),
						'iAddedBy'		=> $this->session->userdata('iUserId'),
						'dtAddedDate'	=> date('Y-m-d h:i:s'),
					);
					array_push($new_array, $dataStore);
				}
			}
		}

		if ($this->role_model->create_permission($new_array)) {
			$message = "Role and permission updated successfully";
		}

		$this->session->set_flashdata('message', $message);
		echo json_encode(['status' => 'success', 'message' => $message]);
		exit;
	}
}
