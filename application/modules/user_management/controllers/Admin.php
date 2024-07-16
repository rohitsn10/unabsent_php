<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Admin extends MX_Controller
{
	private $params_arr = [];
	private $module = '';
	private $list_config = '';

	public function __construct()
	{
		parent::__construct();
		$this->load->model('admin_model');
		$this->_request_params();
		$this->module = 'user_management';
		$this->list_config = $this->admin_model->get_list_config();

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
			'title' => "Admin",
			'module' => $this->module,
			'page' => "admin/list_admin",
			'list_config' => $this->list_config
		];

		echo Modules::run('template/layout', $data);
	}

	/* 
		To fetch the data for listing
	*/
	public function getAjaxData()
	{
		$list = $this->admin_model->get_datatables($this->params_arr);
		$data = $this->formatDataTableData($list);
		$output = [
			"draw" => $this->params_arr['draw'],
			"recordsTotal" => $this->admin_model->count_all(),
			"recordsFiltered" => $this->admin_model->count_filtered($this->params_arr),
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

		foreach ($list as $user) {
			$no++;
			$edit_url = base_url('user_management/admin/add_admin/') . $this->general->encrypt($user->iUserId);
			$login_url = base_url('dashboard/auth/autologin/') . $this->general->encrypt($user->iUserId);
			$log_url = base_url('user_management/admin/add_admin/') . $this->general->encrypt($user->iUserId);

			$row = [
				'checkbox' => '<input type="checkbox" class="bulk-checkbox" value="' . $user->iUserId . '">',
				'serial' => $no,
				'vFullName' => fill_empty(ucfirst($user->vFullName)),
				'vEmailId' => fill_empty($user->vEmailId),
				'vPhoneNumber' => formatPhoneNumber($user->vPhoneNumber),
				'eStatus' => ucfirst($user->eStatus),
				// 'action' => '<a href="' . $edit_url . '" title="Edit" class="text-primary fs-15  mr-2"><i class="icon-pencil"></i></a><span class="text-danger fs-15  mr-2 delete_user" data-id="' . $user->iUserId . '" title="Delete"><i class="icon-trash"></i></span><a href="' . $login_url . '" title="Login as Admin" class="text-success fs-15"><i class="icon-login"></i></a>',
				'action' => '<a href="' . $edit_url . '" title="Edit" class="text-primary fs-15  mr-2"><i class="icon-pencil"></i></a><a href="' . $login_url . '" title="Login as Admin" class="text-success fs-15 mr-2"><i class="icon-login"></i></a><span class="text-primary" onclick="go_to_location(this)" data-id="1" data-href="' . $log_url . '"title="View log" ><i class="icon-book-open"></i></span>',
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
		$list = $this->admin_model->get_datatables($this->params_arr);
		$data = $this->formatExportData($list);
		$csvContent = $this->generateCSV($data);

		header('Content-Type: text/csv');
		header('Content-Disposition: attachment; filename="admin_' . time() . '.csv"');
		echo $csvContent;
		exit();
	}

	/* 
		To format the export data
	*/
	private function formatExportData($list)
	{
		$data = [];
		foreach ($list as $user) {
			$row = [
				'vFullName' => fill_empty(ucfirst($user->vFullName)),
				'vEmailId' => fill_empty($user->vEmailId),
				'vPhoneNumber' => formatPhoneNumber($user->vPhoneNumber),
				'eStatus' => ucfirst($user->eStatus),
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
		fputcsv($output, ['Full Name', 'Email', 'Phone Number', 'Status']);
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
		$title = 'Add Admin';
		$btn_label = 'Add';
		$formMode = 'add';
		$id = $this->general->decrypt($id);

		if (!empty($id)) {
			$formMode = 'edit';
			$title = 'Edit Admin';
			$btn_label = 'Update';
			$list = $this->admin_model->get_data($id);
		}
		$data = [
			'data' => !empty($list) ? $list : [],
			'btn_label' => $btn_label,
			'formMode' => $formMode,
			'title' => $title,
			'page' => "admin/add_admin",
			'module' => $this->module,
		];

		echo Modules::run('template/layout_blank', $data);
	}

	// Display the form to add or edit an admin.
	public function add_admin($id = '')
	{
		$data = [
			'id' =>  isset($id) ? $id : '',
			'data' => !empty($list) ? $list : [],
			'title' => isset($id) && $id == 0 ? 'Add Admin' : 'Edit Admin',
			'page' => "admin/admin_tabs",
			'module' => $this->module,
		];

		echo Modules::run('template/layout', $data);
	}

	/**
	 * Retrieves a list of roles and formats them based on the provided role ID.
	 *
	 * @param int $role_id The ID of the selected role.
	 * @return void Returns JSON-encoded array of formatted role details.
	 */
	public function get_roles($role_id)
	{
		$list = $this->admin_model->get_roles($this->params_arr);

		$formattedList = array_map(function ($item)  use ($role_id) {
			$selected = ($role_id == $item['iRoleId']);
			return ['id' => $item['iRoleId'], 'text' => $item['vRoleName'], 'selected' => $selected];
		}, $list);
		header('Content-Type: application/json');
		echo json_encode($formattedList);
		exit;
	}


	/* 
		To perform the add/update operation
	*/
	public function add_action()
	{
		$update_arr = [
			'iRoleId' => $this->general->get_role_id($this->params_arr['iRoleId']),
			'vFullName' => isset($this->params_arr['vFullName']) ? $this->params_arr['vFullName'] : '',
			'vEmailId' => isset($this->params_arr['vEmailId']) ? $this->params_arr['vEmailId'] : '',
			'vPhoneNumber' => isset($this->params_arr['vPhoneNumber']) ? $this->params_arr['vPhoneNumber'] : '',
			'iAddedBy' => isset($this->params_arr['iAddedBy']) ? $this->params_arr['iAddedBy'] : '',
			'vPhoneCode' => isset($this->params_arr['vPhoneCode']) ? $this->params_arr['vPhoneCode'] : '',
			'iAdminId' => isset($this->params_arr['iAdminId']) ? $this->params_arr['iAdminId'] : '',
			'iAddedBy' => isset($this->params_arr['iAddedBy']) ? $this->params_arr['iAddedBy'] : '',
		];

		$image = !empty($_FILES) ? $_FILES['vProfileImage'] : '';
		if (!empty($image) && $image['error'] == UPLOAD_ERR_OK) {
			$uploadPath = $this->config->item('UPLOAD_PATH') . 'users/';
			$inputName = 'vProfileImage';
			$imageFileName = upload_image($inputName, $uploadPath);

			if ($imageFileName !== false) {
				$update_arr['vProfileImage'] = $imageFileName;
			} else {
				throw new Exception('Image upload failed');
			}
		}

		$this->params_arr['iUserId'] = $this->general->decrypt($this->params_arr['iUserId']);
		if (!empty($this->params_arr['iUserId']) && $this->params_arr['iUserId'] != 0) {
			$where = ['iUserId' => $this->params_arr['iUserId']];
			$update_arr['iModifiedBy'] = $this->params_arr['iAddedBy'];
			$update_arr['dtModifiedDate'] = date("Y-m-d H:i:s");

			$oldData = $this->admin_model->get_user_data($this->params_arr['iUserId']);
			$this->general->activity_log("UPDATE", "ADMIN", $this->params_arr['iUserId'], $oldData, $update_arr);

			$this->admin_model->update($update_arr, $where);
			$message = 'Admin updated successfully';
		} else {
			$update_arr['dtAddedDate'] = date("Y-m-d H:i:s");
			$password = $this->general->generatePassword();
			$update_arr['vPassword'] = md5($password);
			$adminId = $this->admin_model->add($update_arr);
			$this->general->activity_log("ADD", "ADMIN", $adminId , '', $update_arr);
			$message = 'Admin added successfully';
			// $password = $this->general->generatePassword();

			$emailData = [
				'email' => $this->params_arr['vEmailId'],
				'Email' => $this->params_arr['vEmailId'],
				'Link' => base_url(),
				'vName' => $this->params_arr['vFullName'],
				'Password' => $password,
				'iReceiverId' => $adminId,
				'iEntityId' => $adminId,
				'vEntityType' => 'admin'
			];

			$this->general->curlCall($emailData);
		}
		echo json_encode(['status' => 'success', 'message' => $message]);
		exit;
	}

	/**
	 * Checks if an email exists in the database except for the given user ID.
	 *
	 * @param int $id The ID of the user to exclude during email existence check.
	 * @return void Returns JSON-encoded boolean values indicating email existence (true/false).
	 */
	public function email_check($id)
	{
		$emailExists = $this->admin_model->email_check($this->params_arr, $this->general->decrypt($id));
		if ($emailExists > 0) {
			echo json_encode(false);
		} else {
			echo json_encode(true);
		}
	}

	/**
	 * Checks if an mobile exists in the database except for the given user ID.
	 *
	 * @param int $id The ID of the user to exclude during email existence check.
	 * @return void Returns JSON-encoded boolean values indicating email existence (true/false).
	 */
	public function mobile_check($id)
	{
		$this->params_arr['vPhoneNumber'] = str_replace('-', '', $this->params_arr['vPhoneNumber']);
		$emailExists = $this->admin_model->mobile_check($this->params_arr, $this->general->decrypt($id));
		if ($emailExists > 0) {
			echo json_encode(false);
		} else {
			echo json_encode(true);
		}
	}

	/**
	 * Updates the status of multiple users based on their IDs.
	 *
	 * @return void Returns JSON-encoded success message after updating the status of users.
	 */
	public function bulk_update_status()
	{
		$selectedIds = $this->params_arr['selectedIds'];
		$status = $this->params_arr['status'];
		$ret_data = $this->admin_model->bulk_update_status($status, $selectedIds);
		echo json_encode(['success' => 1, 'message' => 'Status updated successfully']);
		exit;
	}
}
