<?php defined('BASEPATH') or exit('No direct script access allowed');

class Home_model extends CI_Model
{
	public function __construct()
	{
		parent::__construct();
	}

	// Validates old password for a user.
	public function validate_old_password($user_id, $old_password)
	{
		$this->db->select('iUserId');
		$this->db->from('user_master');
		$this->db->where('iUserId', $user_id);
		$this->db->where('vPassword', md5($old_password));
		$this->db->where('iRecDeleted <> 1');
		$query = $this->db->get();
		return ($query->num_rows() > 0);
	}

	// Updates data in a table.
	public function update($table, $data, $where)
	{
		$this->db->update($table, $data, $where);
	}

	// Retrieves the total number of contractors.
	public function total_contractor()
	{
		$this->db->select('um.iUserId');
		$this->db->from('user_master um');
		$this->db->join('role_master rm', 'rm.iRoleId = um.iRoleId', 'left');
		$this->db->where('rm.vRoleCode', 'main_contractor');
		$this->db->where('um.eStatus', 'active');
		$this->db->where('um.iRecDeleted <> 1');
		if ($this->session->userdata['vRoleCode'] == 'sub_admin') {
            $this->db->where('um.iAddedBy', $this->session->userdata['iUserId']);
        }
		return $this->db->count_all_results();
	}

	// Retrieves the total number of devices based on user role.
	public function total_device()
	{
		$this->db->select('iDeviceId');
		$this->db->where('iRecDeleted <> 1');
		if ($this->session->userdata('vRoleCode') == 'main_contractor') {
			$this->db->where("iAdminId", $this->session->userdata('iUserId'));
		} elseif ($this->session->userdata('vRoleCode') == 'admin') {
			$this->db->where("iAdminId", $this->session->userdata('iAddedBy'));
		}
		$this->db->from('device_master');
		return $this->db->count_all_results();
	}

	// Retrieves the total number of roles.
	public function total_role()
	{
		$this->db->select('iRoleId');
		$this->db->where_in('vRoleCode', ['main_contractor', 'sub_contractor', 'admin']);
		$this->db->where('iRecDeleted <> 1');
		$this->db->from('role_master');
		return $this->db->count_all_results();
	}

	// Retrieves the total number of alerts based on user role.
	public function total_alerts()
	{
		$this->db->select('iAlertId');
		$this->db->where('iRecDeleted <> 1');
		if ($this->session->userdata('vRoleCode') == 'main_contractor') {
			$this->db->where("iAdminId", $this->session->userdata('iUserId'));
		} else if ($this->session->userdata('vRoleCode') == 'sub_contractor') {
			$this->db->where('iAddedBy', $this->session->userdata('iUserId'));
		} elseif ($this->session->userdata('vRoleCode') == 'admin') {
			$this->db->where("iAdminId", $this->session->userdata('iAddedBy'));
		}
		$this->db->from('alert');

		return $this->db->count_all_results();
	}

	// Retrieves the total number of subcontractors.
	public function total_sub_contractor()
	{
		$this->db->select('um.iUserId');
		$this->db->from('user_master um');
		$this->db->join('role_master rm', 'rm.iRoleId = um.iRoleId', 'left');
		if ($this->session->userdata('vRoleCode') == 'main_contractor') {
			$this->db->where("iAdminId", $this->session->userdata('iUserId'));
		} elseif ($this->session->userdata('vRoleCode') == 'admin') {
			$this->db->where("iAdminId", $this->session->userdata('iAddedBy'));
		}
		$this->db->where('rm.vRoleCode', 'sub_contractor');
		$this->db->where('um.eStatus', 'active');
		$this->db->where('um.iRecDeleted <> 1');
		return $this->db->count_all_results();
	}

	//  Retrieves the total number of jobsites based on user role.
	public function total_jobsite()
	{
		$this->db->select('iJobsiteId');
		$this->db->where('iRecDeleted <> 1');
		if ($this->session->userdata('vRoleCode') == 'main_contractor') {
			$this->db->where("iAdminId", $this->session->userdata('iUserId'));
		} else if ($this->session->userdata('vRoleCode') == 'admin') {
			$this->db->where("iAdminId", $this->session->userdata('iAddedBy'));
		} else if ($this->session->userdata('vRoleCode') == 'sub_contractor') {
			$this->db->where("FIND_IN_SET(" . $this->session->userdata('iUserId') . ",vSubContractor) > 0");
		}
		$this->db->from('jobsite');
		return $this->db->count_all_results();
	}

	// Retrieves the total number of active users based on user role.
	public function total_active_users()
	{
		$this->db->select('um.iUserId');
		$this->db->from('user_master um');
		$this->db->join('role_master rm', 'rm.iRoleId = um.iRoleId', 'left');
		$this->db->join('attendance a', 'a.iUserId = um.iUserId', 'left');
		$this->db->where('rm.vRoleCode', 'worker');
		$this->db->where('a.dInDate', date('Y-m-d'));
		if ($this->session->userdata('vRoleCode') == 'main_contractor') {
			$this->db->where("um.iAdminId", $this->session->userdata('iUserId'));
		} else if ($this->session->userdata('vRoleCode') == 'admin') {
			$this->db->where("um.iAdminId", $this->session->userdata('iAddedBy'));
		} else if ($this->session->userdata('vRoleCode') == 'sub_contractor') {
			$this->db->join('user_details ud', 'ud.iUserId = um.iUserId', 'left');
			$this->db->where('ud.iSubContractorId', $this->session->userdata('iUserId'));
		}
		$this->db->where('um.eStatus', 'active');
		$this->db->where('um.iRecDeleted <> 1');
		return $this->db->count_all_results();
	}

	// Retrieves the total number of unread notifications based on user role.
	public function total_unread_notification()
	{
		$this->db->select('iNotificationLogId');
		$this->db->where('eIsRead', 'no');
		$this->db->where('eStatus', 'sent');
		if ($this->session->userdata('vRoleCode') == 'main_contractor') {
			$this->db->where("iRecieverId", $this->session->userdata('iUserId'));
		} else {
			$this->db->group_start();
			$this->db->or_where("iRecieverId", $this->session->userdata('iAddedBy'));
			$this->db->or_where("iRecieverId", $this->session->userdata('iUserId'));
			$this->db->group_end();
		}
		$this->db->from('notification_log');
		return $this->db->count_all_results();
	}

	// Retrieves the total number of users based on user role.
	public function total_user()
	{
		$this->db->select('um.iUserId');
		$this->db->from('user_master um');
		$this->db->join('role_master rm', 'rm.iRoleId = um.iRoleId', 'left');
		$this->db->group_start();
		$this->db->where('rm.vRoleCode', 'worker');
		$this->db->or_where('rm.vRoleCode', 'supervisor');
		$this->db->group_end();
		if ($this->session->userdata('vRoleCode') == 'main_contractor') {
			$this->db->where("um.iAdminId", $this->session->userdata('iUserId'));
		} else if ($this->session->userdata('vRoleCode') == 'sub_contractor') {
			$this->db->join('user_details ud', 'ud.iUserId = um.iUserId', 'left');
			$this->db->where('ud.iSubContractorId', $this->session->userdata('iUserId'));
		} else if ($this->session->userdata('vRoleCode') == 'admin') {
			$this->db->where("um.iAdminId", $this->session->userdata('iAddedBy'));
		}
		$this->db->where('um.iRecDeleted <> 1');
		return $this->db->count_all_results();
	}

	// Retrieves the total number of employees.
	public function total_employees()
	{
		$this->db->select('um.iUserId');
		$this->db->from('user_master um');
		$this->db->join('role_master rm', 'rm.iRoleId = um.iRoleId', 'left');
		$this->db->where('rm.vRoleCode', 'admin');
		$this->db->where("um.iAddedBy", $this->session->userdata('iUserId'));
		$this->db->where('um.eStatus', 'active');
		$this->db->where('um.iRecDeleted <> 1');
		return $this->db->count_all_results();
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
