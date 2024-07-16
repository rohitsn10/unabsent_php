<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Sub_contractors extends MX_Controller
{
	private $params_arr = [];
	private $module = '';
	private $list_config = '';

	public function __construct()
	{
		parent::__construct();
		$this->load->model('sub_contractors_model');
		$this->_request_params();
		$this->module = 'contractors_management';
		$this->list_config = $this->sub_contractors_model->get_list_config();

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
			'title' => "Sub Contractors",
			'module' => $this->module,
			'page' => "sub_contractors/list_sub_contractors",
			'list_config' => $this->list_config
		];

		echo Modules::run('template/layout', $data);
	}

	/* 
		To fetch the data for listing
	*/
	public function getAjaxData()
	{
		$list = $this->sub_contractors_model->get_datatables($this->params_arr);
		$data = $this->formatDataTableData($list);
		$output = [
			"draw" => $this->params_arr['draw'],
			"recordsTotal" => $this->sub_contractors_model->count_all(),
			"recordsFiltered" => $this->sub_contractors_model->count_filtered($this->params_arr),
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
			$edit_url = base_url('contractors_management/sub_contractors/add_subcontractor/') . $this->general->encrypt($user->iUserId);
			$login_url = base_url('dashboard/auth/autologin/') . $this->general->encrypt($user->iUserId);
			$log_url = base_url('contractors_management/sub_contractors/add_subcontractor/') . $this->general->encrypt($user->iUserId);

			$row = [
				'checkbox' => '<input type="checkbox" class="bulk-checkbox" value="' . $user->iUserId . '">',
				'serial' => $no,
				'vFullName' => fill_empty(ucfirst($user->vFullName)),
				'vVendorName' => fill_empty(ucfirst($user->vVendorName)),	
				'vEmailId' => fill_empty($user->vEmailId),
				'vPhoneNumber' => formatPhoneNumber($user->vPhoneNumber),
				'eStatus' => ucfirst($user->eStatus),
				// 'iTotalDevice' => isset($user->devicecount) ? $user->devicecount : '0',
				'action' => '<a href="' . $edit_url . '" title="Edit" class="text-primary fs-15  mr-2"><i class="icon-pencil"></i></a></i></span>
				<span class="text-primary mr-3" onclick="go_to_location(this)" data-id="1" data-href="' . $log_url . '" title="View log"><i class="icon-book-open"></i></span>',
				
				//This code is for subcontractor auto login
				// <a href="' . $login_url . '" title="Login as Sub Contractor" class="text-success fs-15 mr-2"><i class="icon-login"></i></a>
				
				// <a href="' . $log_url . '" title="View User Log" class="text-primary fs-15 ml-3"><i class="icon-eye"></i></a>',
				/* 'action' => '<a href="' . $edit_url . '" title="Edit" class="text-primary fs-15  mr-2"><i class="icon-pencil"></i></a></i></span><span class="text-primary fs-15  mr-2" title="Assign Devices" onclick="go_to_location(this)" data-id="1" data-href="' . $edit_url . '" ><i class="icon-screen-tablet"></i></span><a href="' . $login_url . '" title="Login as Sub Contractor" class="text-success fs-15"><i class="icon-login"></i></a>', */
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
		$list = $this->sub_contractors_model->get_datatables($this->params_arr);
		$data = $this->formatExportData($list);
		$csvContent = $this->generateCSV($data);

		header('Content-Type: text/csv');
		header('Content-Disposition: attachment; filename="Sub Contractors_' . time() . '.csv"');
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
				'Vendor Name' => fill_empty(ucfirst($user->vVendorName)),
				'Contact Person Name' => fill_empty(ucfirst($user->vFullName)),
				'Email' => fill_empty($user->vEmailId),
				// 'Total Device' => isset($user->devicecount) ? $user->devicecount : '0',
				'Phone Number' => formatPhoneNumber($user->vPhoneNumber),
				'Status' => ucfirst($user->eStatus),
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
		fputcsv($output, ['Vendor Name','Contact Person Name', 'Email', 'Phone Number', 'Status']);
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
		// add_subcontractors
		$title = 'Sub Contractors';
		$btn_label = 'Add';
		$id = $this->general->decrypt($id);

		if (!empty($id)) {
			$title = 'View Sub Contractors';
			$btn_label = 'Update';
			$list = $this->sub_contractors_model->get_data($id);
		}
		$data = [
			'data' => !empty($list) ? $list : [],
			'btn_label' => $btn_label,
			'title' => $title,
			'page' => "sub_contractors/add_sub_contractors",
			'module' => $this->module,
		];

		echo Modules::run('template/layout_blank', $data);
	}

	public function add_subcontractor($id = '')
	{
		$data = [
			'id' =>  isset($id) ? $id : '',
			'data' => !empty($list) ? $list : [],
			'title' => isset($id) && $id == 0 ? 'Add Sub Contractor' : 'Edit Sub Contractor',
			'page' => "sub_contractors/sub_contractors_tabs",
			'module' => $this->module,
		];

		echo Modules::run('template/layout', $data);
	}

	/* 
		To perform the add/update operation
	*/
	public function add_action()
	{
		$update_arr = [];
		$subcontractorId = '';
		$update_arr = [
			'iRoleId' => $this->general->get_role_id($this->params_arr['iRoleId']),
			'vVendorName' => isset($this->params_arr['vVendorName']) ? $this->params_arr['vVendorName'] : '',
			'vFullName' => isset($this->params_arr['vFullName']) ? $this->params_arr['vFullName'] : '',
			'vEmailId' => isset($this->params_arr['vEmailId']) ? $this->params_arr['vEmailId'] : '',
			'vPhoneNumber' => isset($this->params_arr['vPhoneNumber']) ? $this->params_arr['vPhoneNumber'] : '',
			'iAddedBy' => isset($this->params_arr['iAddedBy']) ? $this->params_arr['iAddedBy'] : '',
			'vPhoneCode' => isset($this->params_arr['vPhoneCode']) ? $this->params_arr['vPhoneCode'] : '',
			'iAdminId' => isset($this->params_arr['iAdminId']) ? $this->params_arr['iAdminId'] : '',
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

			$oldData = $this->sub_contractors_model->get_user_data($this->params_arr['iUserId']);
			$this->general->activity_log("UPDATE", "SUB_CONTRACTOR", $this->params_arr['iUserId'], $oldData, $update_arr);

			$this->sub_contractors_model->update($update_arr, $where);
			$sub_contractorId = explode(',', $this->params_arr['iUserId']);

			$message = 'Sub Contractor updated successfully';
		} else {
			$update_arr['dtAddedDate'] = date("Y-m-d H:i:s");
			$password = $this->general->generatePassword();
			$update_arr['vPassword'] = md5($password);
			$this->params_arr['iUserId'] = $subcontractorId = $this->sub_contractors_model->add($update_arr);
			$this->general->activity_log("ADD", "SUB_CONTRACTOR", $subcontractorId, '', $update_arr);
			$sub_contractorId = explode(',', $subcontractorId);

			$message = 'Sub Contractor added successfully';

			// $emailData = [
			// 	'email' => $this->params_arr['vEmailId'],
			// 	'Email' => $this->params_arr['vEmailId'],
			// 	'Link' => base_url(),
			// 	'vName' => $this->params_arr['vFullName'],
			// 	'Password' => $password,
			// 	'iReceiverId' => $sub_contractorId,
			// 	'iEntityId' => $sub_contractorId,
			// 	'vEntityType' => 'Sub_contractor'
			// ];

			// $this->general->curlCall($emailData);
		}

		$jobsiteId = isset($this->params_arr['vJobsiteId']) ? implode(',', $this->params_arr['vJobsiteId']) : '';
		$jobsite_batch_update_arr = [];
		if (!empty($jobsiteId)) {
			$jobsite_users = $this->sub_contractors_model->get_jobsites_subcontractor($jobsiteId);
			foreach ($jobsite_users as $value) {
				$vSubContractor = !empty($value['vSubContractor']) ? explode(',', $value['vSubContractor']) : [];
				if (!empty($vSubContractor)) {
					$jobsite_batch_update_arr[] = [
						'iJobsiteId' => $value['iJobsiteId'],
						'vSubContractor' => rtrim(implode(',', array_unique(array_merge($sub_contractorId, $vSubContractor))), ',')
					];
				} else {
					$jobsite_batch_update_arr[] = [
						'iJobsiteId' => $value['iJobsiteId'],
						'vSubContractor' => rtrim(implode(',', $sub_contractorId), ',')
					];
				}
			}

			/* need to add remove jobsites from this user */
			$jobsites = $this->sub_contractors_model->get_jobsites_by_subcontrcator(implode(',', $sub_contractorId));
			$jobsites = array_combine(array_column($jobsites, 'iJobsiteId'), $jobsites);
			foreach ($jobsites as $key => $value) {
				if (in_array($key, explode(",", $jobsiteId))) {
					unset($jobsites[$key]);
				}
			}
			if (!empty($jobsites)) {
				foreach ($jobsites as $value) {
					$vSubContractor = array_flip(explode(",", $value['vSubContractor']));
					unset($vSubContractor[implode(',', $sub_contractorId)]);
					$vSubContractor  = implode(",", array_flip($vSubContractor));


					$jobsite_batch_update_arr[] = [
						'iJobsiteId' => $value['iJobsiteId'],
						'vSubContractor' => $vSubContractor,
					];
				}
			}

			$newData = array('iJobsiteId' => $jobsiteId, 'iModifiedBy' => $this->session->userdata('iUserId'));

			$oldData = $this->sub_contractors_model->get_user_jobsite($this->params_arr['iUserId']);

			$oldData = !empty($oldData) ? $oldData : ['iJobsiteId' => '---'];

			$this->general->activity_log("UPDATE", "SUB_CONTRACTOR", $this->params_arr['iUserId'], $oldData, $newData);

			if (!empty($jobsite_batch_update_arr)) {
				$this->sub_contractors_model->update_jobsite_users_batch($jobsite_batch_update_arr);
			}
		} else {
			$subcontractor = $this->sub_contractors_model->get_subcontractor();
			if (!empty($subcontractor)) {
				$mergedSubContractors = [];
				foreach ($subcontractor as $item) {
					$subContractors = explode(",", $item['vSubContractor']);
					$index = array_search($this->params_arr['iUserId'], $subContractors);
					if ($index !== false) {
						unset($subContractors[$index]);
					}
					$modifiedSubContractorString = implode(",", $subContractors);
					$mergedSubContractors[] = [
						'iJobsiteId' => $item['iJobsiteId'],
						'vSubContractor' => $modifiedSubContractorString
					];
				}

				if (!empty($mergedSubContractors)) {
					$this->sub_contractors_model->update_jobsite_users_batch($mergedSubContractors);
				}
			}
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
		$emailExists = $this->sub_contractors_model->email_check($this->params_arr, $this->general->decrypt($id));
		if ($emailExists > 0) {
			echo json_encode(false);
		} else {
			echo json_encode(true);
		}
	}

	public function vendor_name_check($id)
	{
		$vendorExists = $this->sub_contractors_model->vendor_name_check($this->params_arr, $this->general->decrypt($id));
		if ($vendorExists > 0) {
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
		$emailExists = $this->sub_contractors_model->mobile_check($this->params_arr, $this->general->decrypt($id));
		if ($emailExists > 0) {
			echo json_encode(false);
		} else {
			echo json_encode(true);
		}
	}

	/**
	 * Deletes a user based on the provided ID.
	 *
	 * @return void Returns JSON-encoded success message after deleting the user.
	 */
	public function delete_sub_contractor()
	{
		$update_arr = ['iRecDeleted' => 1];
		$where = ['iUserId' => $this->params_arr['id']];
		$this->sub_contractors_model->update($update_arr, $where);
		// $update_arr2 = ['iSubContractorId' => null];
		// $where = ['iSubContractorId' => $this->params_arr['id']];
		// $this->db->update('device_master', $update_arr2, $where);
		echo json_encode(['success' => true, 'message' => 'Sub Contractor deleted successfully']);
		exit;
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
		$ret_data = $this->sub_contractors_model->bulk_update_status($status, $selectedIds);
		echo json_encode(['success' => 1, 'message' => 'Sub Contractor status updated successfully']);
		exit;
	}

	// To get the jobsite
	public function get_jobsite()
	{
		$jobsiteids = explode(',', $this->params_arr['jobsite_id']);
		$list = $this->sub_contractors_model->get_jobsite($this->params_arr);
		$formattedList = array_map(function ($item) use ($jobsiteids) {
			$selected = in_array($item['iJobsiteId'], $jobsiteids);
			return ['id' => $item['iJobsiteId'], 'text' => $item['vJobsiteName'], 'selected' => $selected];
		}, $list);

		header('Content-Type: application/json');
		echo json_encode($formattedList);
		exit;
	}

}
