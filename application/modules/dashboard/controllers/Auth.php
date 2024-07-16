<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Auth extends MX_Controller
{

	private $params_arr = [];

	public function __construct()
	{
		parent::__construct();
		$this->load->model('auth_model');
		$this->load->library('general');
		$this->_request_params();
	}

	/**
	 * Merges GET and POST parameters and stores them in the class variable $params_arr.
	 */
	public function _request_params()
	{
		$this->params_arr = array_merge($this->input->get(NULL, TRUE) ?? [], $this->input->post(NULL, TRUE) ?? []);
	}

	/**
	 * Handles user login functionality. Redirects the user to the dashboard if already logged in.
	 */
	public function index()
	{
		// Check if the user is already logged in, then redirect to the dashboard

		if ($this->session->userdata('isLogIn')) {
			if ($this->session->userdata('iForceToChangePassword') == 0) {
				redirect('dashboard/auth/changepassword');
			} else {
				redirect('dashboard/home');
			}
		}

		// Set the title for the login page
		$data['title'] = "Login";
		$redirect_url = $message = '';


		#-------------------------------------#
		// Set form validation rules
		$this->form_validation->set_rules('email', "Email", 'required|valid_email|max_length[100]|trim');
		$this->form_validation->set_rules('password', "Password", 'required|max_length[32]|md5|trim');
		$this->form_validation->set_rules('terms', "Terms", 'required');

		#-------------------------------------#
		// Check if form validation is successful
		if ($this->form_validation->run()) {

			#-------------------------------------#
			// Prepare user data from input
			$userData = array(
				'email' => $this->params_arr['email'],
				'password' => $this->params_arr['password'],
			);

			// Check user credentials in the database
			$user = $this->auth_model->checkUser($userData);
			// If user credentials are valid
			if (!empty($user)) {
				$data = [
					'iWebDataConsent' => 1,
					'iWebDataConsentDateTime' => date('Y-m-d H:i:S'),
				];

				$where = ['iUserId' => $user['iUserId'], 'iWebDataConsent' => 0];
				$this->auth_model->updateData('user_master', $data, $where);

				$is_otp_sent = $this->auth_model->get_sent_otp($user['iUserId']);
				$currentTimestamp = time();
				$expiryDateTime = 0;
				$secure_cookie = get_cookie('dlkfjsjsdjlkdjskljfsdlk');
				
				if (!empty($is_otp_sent)) {
					$expiryDateTime = strtotime($is_otp_sent['dExpiryDate'] . ' ' . $is_otp_sent['tExpiryTime']);
				}
				
				if (($currentTimestamp > $expiryDateTime) || $this->general->decrypt($secure_cookie) != $user['iUserId']) {
					$otp = generateOTP();
					$data = ['vOtp' => $otp];
					$where = ['iUserId' => $user['iUserId']];

					$details = [
						'iUserId' => $user['iUserId'],
						'vOtp' => $otp,
						'dSentDate' => date('Y-m-d'),
						'tSentTime' => date('H:i:s'),
						'vPlatform' => 'website'
					];


					$this->auth_model->updateData('user_master', $data, $where);
					$this->auth_model->insert('otp_log', $details);

					$emailData = [
						'email' => $this->params_arr['email'],
						'Email' => $this->params_arr['email'],
						'vName' => $user['vFullName'],
						'Otp' => $otp,
						'iReceiverId' => $user['iUserId'],
						'iEntityId' => $user['iUserId'],
						'vEntityType' => 'login_website',
						'email_template' => 'LOGIN_OTP'
					];

					$email_result = $this->general->curlCall($emailData);

					if ($email_result) {
						$message = 'OTP is successfully sent to your registered email.';
					} else {
						$message = 'Failed to send email.';
					}


					$redirect_url =  base_url('dashboard/auth/otp_page/') . $this->general->encrypt($this->params_arr['email']);
				} else {
					$checkPermission = $this->auth_model->userPermission($user['iRoleId']);
					$permission = $permission1 = [];
					if ($checkPermission != NULL) {
						if (!empty($checkPermission)) {
							foreach ($checkPermission as $value) {
								if (isset($value['vMenuName'])) {
									$permission1[$value['vMenuName']] = array(
										'add' => $value['add'],
										'view' => $value['view'],
										'update' => $value['update'],
										'delete' => $value['delete']
									);
								}

								if (isset($value['vModuleName'])) {
									$permission[$value['vModuleName']] = array(
										'add' => $value['add'],
										'view' => $value['view'],
										'update' => $value['update'],
										'delete' => $value['delete']
									);
								}
							}
						}
					}

					$sessionData = $user;
					$sessionData['tWebAccessToken'] = $this->general->encrypt($user['iUserId']);
					$sessionData['isLogIn'] = true;
					$sessionData['permission'] = json_encode(@$permission);
					$sessionData['label_permission'] = json_encode(@$permission1);
					$this->session->unset_userdata('old_session');
					// Store date to session 
					$this->session->set_userdata($sessionData);

					$this->auth_model->last_login($sessionData['tWebAccessToken']);

					if ($this->session->userdata('iForceToChangePassword') == 0) {
						$redirect_url = base_url('dashboard/auth/changepassword');
					} else {
						$redirect_url =  base_url('dashboard/home');
					}
					$message = 'Login Successful';
				}

				// Return a JSON response for AJAX requests
				if ($this->input->is_ajax_request()) {
					$response = [
						'status' => 'success',
						'message' => $message,
						'redirect' => $redirect_url
					];
					echo json_encode($response);
					return;
				}

				// For non-AJAX requests, perform the redirect
				redirect('dashboard/home');
			} else {
				// Return a JSON response for AJAX requests
				if ($this->input->is_ajax_request()) {
					$response = [
						'status' => 'error',
						'message' => 'Incorrect Email or Password',
					];
					echo json_encode($response);
					return;
				}
			}
		} else {

			// Return a JSON response for AJAX requests
			if ($this->input->is_ajax_request()) {
				$response = [
					'status' => 'error',
					'message' => validation_errors(), // Include validation errors in the response
				];
				echo json_encode($response);
				return;
			}

			echo Modules::run('template/login', $data);
		}
	}

	/**
	 * Displays the OTP page for login.
	 */
	public function otp_page($email)
	{
		$data = [
			'title' => 'Enter OTP',
			'module' => 'dashboard',
			'page' => 'home/login_otp',
			'email' => $email,
		];

		echo Modules::run('template/front', $data);
	}

	/**
	 * Verifies the OTP entered by the user for login.
	 */
	public function verify_otp()
	{
		$email = $this->general->decrypt($this->params_arr['vEmailId']);
		$otp = $this->params_arr['vOtp'];

		$check_otp = $this->auth_model->verify_otp($email, $otp);

		if ($check_otp) {
			$user_id = $check_otp['iUserId'];

			$this->auth_model->update_otp_expiry($user_id, $otp);
			$user = $this->auth_model->getUserData($user_id);
			// Check user permissions
			$checkPermission = $this->auth_model->userPermission($user['iRoleId']);
			$permission = $permission1 = [];
			if ($checkPermission != NULL) {
				if (!empty($checkPermission)) {
					foreach ($checkPermission as $value) {
						if (isset($value['vMenuName'])) {
							$permission1[$value['vMenuName']] = array(
								'add' => $value['add'],
								'view' => $value['view'],
								'update' => $value['update'],
								'delete' => $value['delete']
							);
						}

						if (isset($value['vModuleName'])) {
							$permission[$value['vModuleName']] = array(
								'add' => $value['add'],
								'view' => $value['view'],
								'update' => $value['update'],
								'delete' => $value['delete']
							);
						}
					}
				}
			}

			$sessionData = $user;
			$sessionData['tWebAccessToken'] = $this->general->encrypt($user_id);
			$sessionData['isLogIn'] = true;
			$sessionData['permission'] = json_encode(@$permission);
			$sessionData['label_permission'] = json_encode(@$permission1);
			$this->session->unset_userdata('old_session');
			// Store date to session 
			$this->session->set_userdata($sessionData);

			// Update database status
			$this->auth_model->last_login($sessionData['tWebAccessToken']);
			$cookie = array(
				'name'   => 'dlkfjsjsdjlkdjskljfsdlk',
				'value'  => $this->general->encrypt($user_id),
				'expire' => '86400',
				'secure' => true,
			);

			set_cookie($cookie);


			// Welcome message
			$this->session->set_flashdata('message', 'Welcome Back ! ' . $user['vFullName']);

			if ($this->session->userdata('iForceToChangePassword') == 0) {
				$response = [
					'status' => 'success',
					'message' => 'Please Change Password',
					'redirect' => base_url('dashboard/auth/changepassword'),
				];
			} else {
				$response = [
					'status' => 'success',
					'message' => 'Login successful',
					'redirect' => base_url('dashboard/home'),
				];
			}
		} else {
			$response = [
				'status' => 'fail',
				'message' => 'Invalid OTP',
			];
		}

		echo json_encode($response);
		exit;
	}

	/**
	 * To resend otp
	 */
	public function resend_otp()
	{
		try {
			$email_id = $this->general->decrypt($this->params_arr['vEmailId']);
			$user_details = $this->auth_model->check_email_exists($email_id);

			$otp = generateOTP();
			$data = ['vOtp' => $otp];
			$where = ['iUserId' => $user_details['iUserId']];

			$details = [
				'iUserId' => $user_details['iUserId'],
				'vOtp' => $otp,
				'dSentDate' => date('Y-m-d'),
				'tSentTime' => date('H:i:s'),
				'vPlatform' => 'website',
				'iResendOtp' => 1
			];

			$this->auth_model->updateData('user_master', $data, $where);
			$this->auth_model->insert('otp_log', $details);

			$emailData = [
				'email' => $email_id,
				'Email' => $email_id,
				'vName' => $user_details['vFullName'],
				'Otp' => $otp,
				'iReceiverId' => $user_details['iUserId'],
				'iEntityId' => $user_details['iUserId'],
				'vEntityType' => 'login_website',
				'email_template' => 'LOGIN_OTP'
			];

			$email_result = $this->general->curlCall($emailData);

			if ($email_result) {
				$message = 'OTP is successfully resent to your registered email.';
			} else {
				throw new Exception('Failed to send email');
			}

			$response = [
				'status' => 'success',
				'message' => $message,
			];
		} catch (Exception $e) {
			$response = [
				'status' => 'fail',
				'message' => $e->getMessage(),
			];
		}

		// Output response as JSON
		echo json_encode($response);
	}

	/**
	 * Automatically logs in a user using the provided user ID.
	 */
	public function autologin($user_id)
	{
		$user = $this->auth_model->getUserData($this->general->decrypt($user_id));
		// If user credentials are valid
		if (count($user) > 0) {
			// Check user permissions
			$checkPermission = $this->auth_model->userPermission($user['iRoleId']);
			$permission = $permission1 = [];
			if ($checkPermission != NULL) {
				if (!empty($checkPermission)) {
					foreach ($checkPermission as $value) {
						if (isset($value['vMenuName'])) {
							$permission1[$value['vMenuName']] = array(
								'add' => $value['add'],
								'view' => $value['view'],
								'update' => $value['update'],
								'delete' => $value['delete']
							);
						}

						if (isset($value['vModuleName'])) {
							$permission[$value['vModuleName']] = array(
								'add' => $value['add'],
								'view' => $value['view'],
								'update' => $value['update'],
								'delete' => $value['delete']
							);
						}
					}
				}
			}

			$sessionData = $user;
			$sessionData['isLogIn'] = true;
			$sessionData['permission'] = json_encode(@$permission);
			$sessionData['label_permission'] = json_encode(@$permission1);
			$sessionData['previous_role'] = $this->session->userdata('vRoleName');

			if (!empty($this->session->userdata('old_session'))) {
				$sessionData['old_session'] = $this->session->userdata('old_session');
				$sessionData['old_admin_session'] = $this->session->userdata();
			} else {
				$sessionData['old_session'] = $this->session->userdata();
			}

			$this->session->set_userdata($sessionData);

			// Welcome message
			$this->session->set_flashdata('message', 'Welcome Back ! ' . $user['vFullName']);

			// Return a JSON response for AJAX requests
			if ($this->input->is_ajax_request()) {
				$response = [
					'status' => 'success',
					'message' => 'Login successful',
					'redirect' => base_url('dashboard/home'),
				];
				echo json_encode($response);
				return;
			}

			// For non-AJAX requests, perform the redirect
			redirect('dashboard/home');
		} else {
			$this->session->set_flashdata('exception', "No User Found");
			redirect('login');
		}
	}

	/**
	 * Redirects the user back to the superadmin dashboard.
	 */
	public function backtosuperadmin()
	{
		$sessionData = !empty($this->session->userdata('old_admin_session')) ? $this->session->userdata('old_admin_session') : $this->session->userdata('old_session');
		if (!empty($sessionData)) {
			if (!empty($this->session->userdata('old_admin_session'))) {
				$sessionData['old_admin_session'] = '';
			} else {
				$sessionData['old_session'] = '';
			}
			$this->session->set_userdata($sessionData);
			redirect('dashboard/home');
		}
	}

	/* 
	* To logout the user from admin panel
	*/
	public function logout()
	{
		$this->auth_model->last_logout();
		$this->session->sess_destroy();
		redirect('login');
	}

	/**
	 * Displays the forgot password page.
	 */
	public function forgot_password()
	{
		$data = [
			'title' => 'Forgot Password',
			'module' => "dashboard",
			'page' => 'home/forgotpassword',
		];

		echo Modules::run('template/front', $data);
	}

	/**
	 * Handles the action of requesting a password reset.
	 */
	public function forgot_password_action()
	{
		$message = '';
		$response = [];
		$params_arr = array_merge($this->input->get(NULL, TRUE) ?? [], $this->input->post(NULL, TRUE) ?? []);
		$email = isset($params_arr['email']) ? $params_arr['email'] : '';
		$otp_sent = isset($params_arr['otp_sent']) ? $params_arr['otp_sent'] : '';
		try {
			$email_exists = $this->auth_model->check_email_exists($email);

			$iUserId = $this->auth_model->get_user_id($email);
			$old_passwords_data = $this->auth_model->get_old_passwords($iUserId['iUserId']);

			if ($otp_sent == 1) {
				if ($email_exists) {
					$otp = generateOTP();
					$email = $email_exists['vEmailId'];

					$where = ['vEmailId' => $email];
					$data = ['vOtp' => $otp];

					$this->auth_model->updateData('user_master', $data, $where);

					$data = [
						'email' => $email,
						'vName' => $email_exists['vFullName'],
						'RESET_CODE' => $otp,
						'iReceiverId' => $email_exists['iUserId'],
						'iEntityId' => $email_exists['iUserId'],
						'email_template' => 'FORGOT_PASSWORD'
					];

					$email_result = $this->general->curlCall($data);
					if ($email_result) {
						$message = 'OTP is successfully sent to your registered email.';
					} else {
						throw new Exception('Failed to send email.');
					}
				} else {
					throw new Exception('Email does not exist.');
				}
			} else {
				$password = isset($params_arr['password']) ? $params_arr['password'] : '';
				$confirmPassword = isset($params_arr['confirmpassword']) ? $params_arr['confirmpassword'] : '';
				$otp = isset($params_arr['otp']) ? $params_arr['otp'] : '';

				// Check if new password already exists in the old passwords array
				$new_password_hashed = md5($password);
				foreach ($old_passwords_data as $password_entry) {
					if (in_array($new_password_hashed, $password_entry)) {
						throw new Exception('You can\'t use your previous passwords');
					}
				}

				// Verify OTP
				$verify_otp = $this->auth_model->verify_otp($email, $otp);

				if ($verify_otp) {
					if ($password != $confirmPassword) {
						throw new Exception('New password and confirm password do not match.');
					} else {
						$where = ['vEmailId' => $email];
						$data = [
							'vPassword' => md5($password),
							'iForceToChangePassword' => 1,
							'dtLastModifiedDate' => date('Y-m-d')
						];
						$this->auth_model->updateData('user_master', $data, $where);

						// Set OTP to null in the database
						$data = ['vOtp' => null];
						$this->auth_model->updateData('user_master', $data, $where);
						$this->general->password_log($email_exists['iUserId'], $email_exists['vPassword'], $new_password_hashed);

						$message = 'Password changed Successfully.';

						$data = [
							'email' => $email,
							'vName' => $email_exists['vFullName'],
							'iReceiverId' => $email_exists['iUserId'],
							'iEntityId' => $email_exists['iUserId'],
							'vEntityType' => 'password_changed'
						];

						// Call the send_email method from the General library and get the result
						$email_result = $this->general->sendMail($data, "CHANGE_PASSWORD", $this->params_arr);
					}
				} else {
					throw new Exception('OTP verification failed.');
				}
			}

			$response = [
				'status' => 'success',
				'message' => $message,
				'otp_sent' => $otp_sent
			];
		} catch (Exception $e) {
			$response = [
				'status' => 'fail',
				'message' => $e->getMessage(),
			];
		}

		echo json_encode($response);
		exit;
	}

	/**
	 * Displays the privacy policy page.
	 */
	public function privacy_policy()
	{

		$privacy_policy = $this->auth_model->get_privacy_policy();
		$data      = array(
			'title' => "Privacy Policy",
			'module' => "dashboard",
			'page'   => "home/privacy_policy",
			'data'   => $privacy_policy
		);
		echo Modules::run('template/front', $data);
	}

	/**
	 * Displays the data consent page.
	 */
	public function data_consent()
	{

		$data_consent = $this->auth_model->get_data_consent();
		$data      = array(
			'title' => "Data Consent",
			'module' => "dashboard",
			'page'   => "home/privacy_policy",
			'data'   => $data_consent
		);
		echo Modules::run('template/front', $data);
	}

	/**
	 * Displays the change password page.
	 */
	public function changepassword()
	{
		$data = [
			'title' => 'Change Password',
			'module' => 'dashboard',
			'page' => 'home/force_to_change_password',
		];

		echo Modules::run('template/front', $data);
	}
}
