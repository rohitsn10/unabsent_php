<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Alerts extends MX_Controller
{
	private $params_arr = [];
	private $module = '';
	private $list_config = '';

	public function __construct()
	{
		parent::__construct();
		$this->load->model('alerts_model');
		$this->_request_params();
		$this->module = 'alerts_management';
		$this->list_config = $this->alerts_model->get_list_config();
		$this->permission->module($this->module)->access();

		// $this->permission->check_label($this->router->class)->redirect();
		if (!$this->session->userdata('isLogIn'))
			redirect('login');
	}

	/**
	 * Merges GET and POST request parameters into a single array.
	 * Assigns the merged result to $this->params_arr.
	 */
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
			'title' => "Alerts",
			'module' => $this->module,
			'page' => "alerts/list_alerts",
			'list_config' => $this->list_config
		];
		echo Modules::run('template/layout', $data);
	}

	/* 
		To fetch the data for listing
	*/
	public function getAjaxData()
	{
		$list = $this->alerts_model->get_datatables($this->params_arr);
		$data = $this->formatDataTableData($list);

		$output = [
			"draw" => $this->params_arr['draw'],
			"recordsTotal" => $this->alerts_model->count_all(),
			"recordsFiltered" => $this->alerts_model->count_filtered($this->params_arr),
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

		foreach ($list as $alerts) {
			$no++;
			$edit_url = base_url('alerts_management/alerts/add/') . $this->general->encrypt($alerts->iAlertId);
			$jobsite_url = base_url('alerts_management/alerts/getJobsitePopup/') . $this->general->encrypt($alerts->iAlertId);
			$alert_log_url = base_url('alerts_management/alert_log/index/') . $this->general->encrypt($alerts->iAlertId);

			$jobsite_popup = '';
			if (!empty($alerts->vJobsiteId)) {
				$jobsite_popup = '<span class="btn btn-primary" onclick="openFancyBox(\'' . $jobsite_url . '\', \'50%\', \'600px\')"  data-id="' . $this->general->encrypt($alerts->iAlertId) . '" title="View JobSites">View JobSites</button>';
			}

			$row = [
				'serial' => $i,
				'username' => $alerts->vFullName . ' (' . $alerts->vRoleName . ')',
				'vAlertTypeName' => $alerts->vAlertTypeName,
				'vJobsiteId' => $jobsite_popup,
				'eStatus' => ucfirst($alerts->eStatus),
				'dtAddedDate' => display_date($alerts->dtAddedDate),
				'action' => '<span class="text-primary fs-15" onclick="openpopup(this)"  data-id="' . $this->general->encrypt($alerts->iAlertId) . '" title="View Description"><i class="icon-eye"></i></span>
				<a href="' . $alert_log_url . '" title="View Alert Log" class="text-primary mr-3 fs-15"><i class="icon-menu"></i></a>'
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
		$list = $this->alerts_model->get_datatables($this->params_arr);
		$data = $this->formatExportData($list);
		$csvContent = $this->generateCSV($data);

		header('Content-Type: text/csv');
		header('Content-Disposition: attachment; filename="alerts_' . time() . '.csv"');
		echo $csvContent;
		exit();
	}

	/* 
		To format the export data
	*/
	private function formatExportData($list)
	{
		$data = [];
		foreach ($list as $alerts) {
			$row = [
				'User' => $alerts->fullname,
				'Alert Type' => $alerts->vAlertTypeName,
				'Job sites' => $alerts->vStageName,
				'Status' => ucfirst($alerts->eStatus),
				'Added By' => ucfirst($alerts->role_name),
				'Added Date' => display_date($alerts->dtAddedDate),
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
		fputcsv($output, ['Alert Type', 'Job sites', 'Status', 'Added Date']);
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
		$title = 'Add Alerts';
		$btn_label = 'Send';
		$id = $this->general->decrypt($id);

		if (!empty($id)) {
			$title = 'Edit Alerts';
			$list = $this->alerts_model->get_data($id);
		}
		$data = [
			'data' => !empty($list) ? $list : [],
			'btn_label' => $btn_label,
			'title' => $title,
			'module' => $this->module,
			'page' => "alerts/add_alerts"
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
			$alertData = [
				'iAlertTypeId'  => isset($this->params_arr['iAlertTypeId']) ? $this->params_arr['iAlertTypeId'] : '',
				'vJobsiteId'    => $this->params_arr['vJobsiteId'] ? implode(',', $this->params_arr['vJobsiteId']) : '',
				'tDescription'  => $this->params_arr['tDescription'],
				'eStatus'       => $this->params_arr['eStatus'],
				'iUserId'       => $this->params_arr['iUserId'],
				'iAddedBy'       => $this->params_arr['iAddedBy'],
				'iAdminId'      => $this->params_arr['iAdminId'],
			];

			$alertData['iAddedBy'] = $this->params_arr['iAddedBy'];
			$alertId = $this->alerts_model->add($alertData);
			$message = 'Alerts added successfully';


			$jobSiteIds = $this->params_arr['vJobsiteId'];
			$users = $this->alerts_model->get_users($jobSiteIds);
			// pr($users,1);
			foreach ($users as $user) {
				// Add notification entry for each user

				$key = $this->config->item('PUSH_NOTIFICATION_KEY');
				$title = 'Alert Raised';
				$body = $this->params_arr['tDescription'];
				$det = [];
				$deviceToken = $user['tDeviceToken'];
				$deviceType = $user['eDeviceType'];
				$notificationResponse = "Device type or token not found";
				$notificationstatus = 'failed';
				if ($deviceType == 'android') {
					$notificationResponse = android_pushnotification($deviceToken, $title, $body, $key, $det);
				} elseif ($deviceType == 'ios') {
					$notificationResponse = iphonePushNotification($deviceToken, $title, $body, $key, $det);
				}
				if (!empty($notificationResponse)) {
					$notificationstatus = json_decode($notificationResponse);
				}
				$notificationData[] = [
					'iRecieverId' => $user['iUserId'],
					'vNotificationTitle' => 'alert',
					'tNotification' => $this->params_arr['tDescription'],
					'vEntityType' => 'alert',
					'iEntityId' => $alertId,
					'iDeviceId' => $user['iDeviceId'],
					'vDeviceName' => $user['vDeviceName'],
					'eDeviceType' => $user['eDeviceType'],
					'tDeviceToken' => $user['tDeviceToken'],
					'eIsRead' => 'no',
					'dtAddedDate' => date("Y-m-d H:i:s"),
					'tNotificationResponse' => $notificationResponse,
					'eStatus' => ($notificationstatus == null || $notificationstatus->failure == 1)  ? 'failed' : 'sent'
				];
			}
			$this->db->insert_batch('notification_log', $notificationData);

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
	//  Retrieves the list of alert types and formats them for display.
	public function get_alert_type($iAlertTypeId)
	{
		$list = $this->alerts_model->get_alert_type($this->params_arr);
		$formattedList = array_map(function ($item) use ($iAlertTypeId) {
			$selected = ($iAlertTypeId == $item['iAlertTypeId']);
			return ['id' => $item['iAlertTypeId'], 'text' => $item['vAlertTypeName'], 'selected' => $selected];
		}, $list);

		header('Content-Type: application/json');
		echo json_encode($formattedList);
		exit;
	}

	// Retrieves jobsite data and formats it for display.
	public function get_jobsite_data()
	{
		$list = $this->alerts_model->get_job_site($this->params_arr);
		$req_arr  = $this->params_arr;
		$formattedList = array_map(function ($item)  use ($req_arr) {
			$selected = false;
			$iJobSiteId = explode(',', $req_arr['id']);
			if (is_valid_array($iJobSiteId) && count($iJobSiteId) > 0) {
				$selected = in_array($item['iJobsiteId'], $iJobSiteId);
			}
			return ['id' => $item['iJobsiteId'], 'text' => $item['vJobSiteName'], 'selected' => $selected];
		}, $list);

		header('Content-Type: application/json');
		echo json_encode($formattedList);
		exit;
	}

	// Retrieves jobsite popup data for the specified alert ID.
	public function getJobsitePopup($iAlertId)
	{
		// $iAlertId = isset($this->params_arr['iAlertId']) ? $this->params_arr['iAlertId'] : '';
		$popupData = $this->alerts_model->get_alert_jobsite($this->general->decrypt($iAlertId));
		$data = [
			'popupData' => !empty($popupData) ? $popupData : [],
			'title' => "Jobsite Details",
			'module' => $this->module,
			'iframe' => isset($this->params_arr['iframe']) ? $this->params_arr['iframe'] : false,
			'page' => "alerts/view_alert_jobsite_details"
		];
		echo Modules::run('template/layout', $data);
	}

	// Retrieves alert popup data for the specified alert ID.
	public function getalertpopup()
	{
		$iAlertId = isset($this->params_arr['iAlertId']) ? $this->general->decrypt($this->params_arr['iAlertId']) : '';
		if (!empty($iAlertId)) {
			$popupData = $this->alerts_model->getalertpopup($iAlertId);

			$response = ['status' => 'success', 'message' => 'Data Found', 'data' => $popupData];
		} else {
			$response = ['status' => 'fail', 'message' => 'No Data Found'];
		}
		header('Content-Type: application/json');
		echo json_encode($response);
	}
}
