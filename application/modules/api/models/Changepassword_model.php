<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Changepassword_model extends CI_model
{
    public function __construct()
    {
        parent::__construct();
    }

    // Check if a user with the given ID exists, is active, and not deleted.
    public function check_user($user_id)
    {
        $this->db->from('user_master');
        $this->db->where('iUserId', $user_id);
        $this->db->where('eStatus', 'active');
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get();
        return ($query->num_rows() > 0);
    }

    // Check if the provided old password matches the password of the user with the given ID. Also checks if the user is not a worker or superadmin.
    public function check_password($user_id,$old_password)
	{
        $this->db->select('um.vEmailId,um.vFullName');
		$this->db->from('user_master um');
        $this->db->join('role_master rm','rm.iRoleId=um.iRoleId','left');
		$this->db->where('um.iUserId', $user_id);
        $this->db->where('um.vPassword',$old_password);
        $this->db->where('um.eStatus','active');
        $this->db->where('um.iRecDeleted <> 1');
        $this->db->where_not_in('rm.vRoleCode',['worker','superadmin']);
		$query = $this->db->get();
		return ($query->num_rows() <= 0) ? false : $query->row_array();
	}

    // Update user details for the user with the given ID.
    public function update($details, $user_id)
    {
        $this->db->where('eStatus', 'active');
        $this->db->where('iUserId', $user_id);
        $this->db->update('user_master', $details);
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
