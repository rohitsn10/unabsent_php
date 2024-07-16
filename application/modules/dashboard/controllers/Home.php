<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Home extends MX_Controller
{
	private $params_arr = [];
	private $module = '';

	/**
	 * Constructor method.
	 */
	public function __construct()
	{
		parent::__construct();
		$this->load->model('home_model');
		$this->_request_params();
		$this->module = 'dashboard';

		if (!$this->session->userdata('isLogIn'))
			redirect('login');
	}

	/**
	 * Retrieves request parameters.
	 */
	public function _request_params()
	{
		$this->params_arr = array_merge($this->input->get(NULL, TRUE) ?? [], $this->input->post(NULL, TRUE) ?? []);
	}

	/**
	 * Displays the dashboard page.
	 */
	function index()
	{
		$total_contractor = $this->home_model->total_contractor();
		$total_device = $this->home_model->total_device();
		$total_role = $this->home_model->total_role();
		$total_alerts = $this->home_model->total_alerts();
		$total_sub_contractor = $this->home_model->total_sub_contractor();
		$total_jobsite = $this->home_model->total_jobsite();
		$total_active_users = $this->home_model->total_active_users();
		$total_unread_notification = $this->home_model->total_unread_notification();
		$total_user = $this->home_model->total_user();
		$total_employee = $this->home_model->total_employees();

		$data = [
			'title' => 'Dashboard',
			'module' => $this->module,
			'page' => 'home/dashboard',
			'total_contractor' => $total_contractor,
			'total_device' => $total_device,
			'total_role' => $total_role,
			'total_alerts' => $total_alerts,
			'total_sub_contractor' => $total_sub_contractor,
			'total_jobsite' => $total_jobsite,
			'total_active_users' => $total_active_users,
			'total_unread_notification' => $total_unread_notification,
			'total_user' => $total_user,
			'total_employee' => $total_employee
		];

		echo Modules::run('template/layout', $data);
	}

	/**
	 * Displays the change password page.
	 */
	public function changepassword()
	{
		$data = [
			'title' => 'Change Password',
			'module' => $this->module,
			'page' => 'home/changepassword',
		];

		echo Modules::run('template/layout', $data);
	}

	/**
	 * Handles the action of changing the password.
	 */
	public function change_password_action()
	{
		$response = $data = [];
		$message = '';

		$user_id = $this->session->userdata('iUserId');
		$old_password = $this->params_arr['old_password'];
		$new_password = $this->params_arr['new_password'];
		$confirm_password = $this->params_arr['confirm_password'];


		try {

			$old_passwords_data = $this->home_model->get_old_passwords($user_id);

			// Check if new password and confirm password match
			if ($new_password != $confirm_password) {
				throw new Exception('New password and confirm password does not match.');
			}

			$passwordValidated = $this->home_model->validate_old_password($user_id, $old_password);
			if (!$passwordValidated) {
				throw new Exception('Old password is incorrect.');
			}

			// Check if new password already exists in the old passwords array
			$new_password_hashed = md5($new_password);
			foreach ($old_passwords_data as $password_entry) {
				if (in_array($new_password_hashed, $password_entry)) {
					throw new Exception('You can\'t use your previous passwords');
				}
			}

			$where = ['iUserId' => $user_id];
			$data = [
				'vPassword' => md5($new_password),
				'iForceToChangePassword' => 1,
				'dtLastModifiedDate' => date('Y-m-d')
			];
			$this->home_model->update('user_master', $data, $where);

			$this->general->password_log($user_id, md5($old_password), $new_password_hashed);

			$data = [
				'email' => $this->session->userdata('vEmailId'),
				'vName' => $this->session->userdata('vFullName'),
				'iReceiverId' => $this->session->userdata('iUserId'),
				'iEntityId' => $this->session->userdata('iUserId'),
				'vEntityType' => 'password_changed',
				'email_template' => 'CHANGE_PASSWORD'
			];

			$email_result = $this->general->curlCall($data);

			$this->session->set_userdata('iForceToChangePassword', 1);

			if ($email_result) {
				$message = 'Password changed successfully';
			} else {
				$message = 'Failed to send email.';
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
}
