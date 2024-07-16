<?php defined('BASEPATH') or exit('No direct script access allowed');

class Auth_model extends CI_Model
{

	public function __construct()
	{
		parent::__construct();
	}

	/**
	 * Checks user credentials.
	 *
	 * @param array $data User data (email and password).
	 * @return array|null User data if found, null otherwise.
	 */
	public function checkUser($data = array())
	{

		$query = $this->db->select(" um.iUserId, um.iAddedBy, um.vFullName, um.vEmailId, um.vProfileImage, um.dtLastLogin, um.dtLastLogout, um.vIpAddress, um.eStatus, um.iRoleId, rm.vRoleCode ,  rm.vRoleName ,ur.iUserRightsId ,dExpiryDate ,tExpiryTime, um.tWebAccessToken,um.iForceToChangePassword")
			->from('user_master as um')
			->join('role_master rm', 'rm.iRoleId = um.iRoleId', 'left')
			->join('user_rights ur', 'ur.iRoleId = rm.iRoleId', 'left')
			->join('otp_log ol', 'ol.iUserId = um.iUserId', 'left')
			->where_not_in('rm.vRoleCode', ['worker', 'supervisor','sub_contractor'])
			->where('um.vEmailId', $data['email'])
			->where('um.vPassword', md5($data['password']))
			->where('um.iRecDeleted <> 1')
			->where('um.eStatus', 'active')
			->get();

		return $query->row_array();
	}

	/**
	 * Retrieves user permissions based on role.
	 *
	 * @param int $id Role ID.
	 * @return array User permissions.
	 */
	public function userPermission($id)
	{

		$acc_tbl = $this->db->select('*')->from('user_rights')->where('iRoleId', $id)->get()->result_array();

		if ($acc_tbl != NULL) {
			$query = $this->db->select("
			ur.iRoleId, ur.iMenuId, mm.vMenuName, mm.vMenuUrl, mm.vModuleName,
			SUM(CASE WHEN ur.bAdd >= 1 THEN 1 ELSE 0 END) AS 'add',
			SUM(CASE WHEN ur.bView >= 1 THEN 1 ELSE 0 END) AS 'view', 
			SUM(CASE WHEN ur.bUpdate >= 1 THEN 1 ELSE 0 END) AS 'update', 
			SUM(CASE WHEN ur.bDelete >= 1 THEN 1 ELSE 0 END) AS 'delete'
			")
				->from('user_rights as ur')
				->join('menu_master mm', 'mm.iMenuId = ur.iMenuId', 'left')
				->group_by('ur.iMenuId')
				->where('iRoleId', $id)
				->group_start()
				->where('bAdd', 1)
				->or_where('bView', 1)
				->or_where('bUpdate', 1)
				->or_where('bDelete', 1)
				->group_end()
				->get();


			return $query->result_array();
		} else {
			return 0;
		}
	}

	/**
	 * Updates last login timestamp for the current user.
	 *
	 * @return bool True on success, false on failure.
	 */
	public function last_login($tWebAccessToken)
	{
		return $this->db->set('dtLastLogin', date('Y-m-d H:i:s'))
			->set('vIpAddress', $this->input->ip_address())
			->set('tWebAccessToken', $tWebAccessToken)
			->where('iUserId', $this->session->userdata('iUserId'))
			->update('user_master');
	}

	/**
	 * Updates last logout timestamp for the current user.
	 *
	 * @return bool True on success, false on failure.
	 */
	public function last_logout()
	{
		return $this->db->set('dtLastLogout', date('Y-m-d H:i:s'))
			->where('iUserId', $this->session->userdata('iUserId'))
			->update('user_master');
	}

	/**
	 * Retrieves user data based on user ID.
	 *
	 * @param int $user_id User ID.
	 * @return array|null User data if found, null otherwise.
	 */
	public function getUserData($user_id)
	{

		$query = $this->db->select(" um.iUserId, um.iAddedBy, um.vFullName, um.vEmailId, um.vProfileImage, um.dtLastLogin, um.dtLastLogout, um.vIpAddress, um.eStatus, um.iRoleId, rm.vRoleCode, rm.vRoleName, ur.iUserRightsId,, um.tWebAccessToken,um.iForceToChangePassword")
			->from('user_master as um')
			->join('role_master rm', 'rm.iRoleId = um.iRoleId', 'left')
			->join('user_rights ur', 'ur.iRoleId = rm.iRoleId', 'left')
			->where('um.iUserId', $user_id)
			->where('um.iRecDeleted <> 1')
			->where('um.eStatus', 'active')
			->get();

		return $query->row_array();
	}

	/**
	 * Updates data in a table based on given conditions.
	 *
	 * @param string $table Table name.
	 * @param array $data Data to be updated.
	 * @param array $where Conditions to be met.
	 * @return void
	 */
	public function updateData($table, $data, $where)
	{
		$this->db->update($table, $data, $where);
	}

	/**
	 * Checks if an email exists in the user master table.
	 *
	 * @param string $email Email to check.
	 * @return array|null User data if found, null otherwise.
	 */
	public function check_email_exists($email)
	{
		$this->db->select('iUserId,vFullName,vEmailId,vPassword');
		$this->db->from('user_master');
		$this->db->where('iRecDeleted <> 1');
		$this->db->where('vEmailId', $email);
		$query = $this->db->get();
		return $query->row_array();
	}


	/**
	 * Verifies an OTP for a given email.
	 *
	 * @param string $email Email to verify OTP.
	 * @param string $otp OTP to verify.
	 * @return array|null User data if OTP is verified, null otherwise.
	 */
	public function verify_otp($email, $otp)
	{
		$this->db->select('iUserId');
		$this->db->from('user_master');
		$this->db->where('iRecDeleted <> 1');
		$this->db->where('vEmailId', $email);
		$this->db->where('vOtp', $otp);
		$data = $this->db->get()->row_array();
		return $data;
	}

	/**
	 * Retrieves the privacy policy content.
	 *
	 * @return array|null Privacy policy content if found, null otherwise.
	 */
	public function get_privacy_policy()
	{
		$this->db->select("tContent");
		$this->db->where("vPageCode", "privacyandpolicy");
		$this->db->from("static_pages");
		$query = $this->db->get();

		return $query->row_array();
	}

	/**
	 * Retrieves the data consent content.
	 *
	 * @return array|null Data consent content if found, null otherwise.
	 */
	public function get_data_consent()
	{
		$this->db->select("tContent");
		$this->db->where("vPageCode", "dataconsent");
		$this->db->from("static_pages");
		$query = $this->db->get();

		return $query->row_array();
	}

	/**
	 * Inserts data into a table.
	 *
	 * @param string $table Table name.
	 * @param array $data Data to be inserted.
	 * @return int Inserted record ID.
	 */
	public function insert($table, $data)
	{
		$this->db->insert($table, $data);
		return $this->db->insert_id();
	}

	/**
	 * Checks if an OTP has been sent for the given user ID on the current date.
	 *
	 * @param int $iUserId User ID.
	 * @return bool True if OTP has been sent, false otherwise.
	 */
	public function get_sent_otp($iUserId)
	{
		$this->db->select("*");
		$this->db->from("otp_log");
		$this->db->where("iUserId", $iUserId);
		$this->db->where("dSentDate", date("Y-m-d"));
		$this->db->where("dExpiryDate IS NOT NULL");
		$this->db->order_by("iOtpLogId", "DESC");
		$this->db->limit(1);
		$query = $this->db->get();
		return $query->row_array();
	}


	/**
	 * Updates OTP expiry for a given user ID.
	 *
	 * @param int $user_id User ID.
	 * @param int $otp OTP.
	 * @return void
	 */
	public function update_otp_expiry($user_id, $otp)
	{
		// Clear the OTP in the user_master table
		$this->db->update('user_master', ['vOtp' => ''], ['iUserId' => $user_id]);

		// Calculate the expiry date and time by adding one day to the current date and time
		$expiryDateTime = strtotime('+1 day');

		// Format the expiry date and time
		$expiryDate = date('Y-m-d', $expiryDateTime);
		$expiryTime = date('H:i:s', $expiryDateTime);

		// Update the otp_log table with the calculated expiry date and time
		$this->db->update(
			'otp_log',
			['dExpiryDate' => $expiryDate, 'tExpiryTime' => $expiryTime],
			['iUserId' => $user_id, 'vOtp' => $otp]
		);
	}

	public function get_user_id($email)
	{
		$this->db->select('iUserId');
		$this->db->from('user_master');
		$this->db->where('vEmailId', $email);
		$query = $this->db->get();
		return $query->row_array();
	}

	public function get_old_passwords($iUserId)
	{
		$this->db->select('vOldPassword,vNewPassword');
		$this->db->from('password_log');
		$this->db->where('iUserId', $iUserId);
		$this->db->order_by('iPasswordId', 'desc');
		$this->db->limit('5');
		$query = $this->db->get();
		return $query->result_array();
	}
}
