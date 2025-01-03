<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Forgotpassword_model extends CI_model
{

    private $table = '';
    private $primary_id;

    public function __construct()
    {
        parent::__construct();
        $this->table = 'user_master um';
        $this->primary_id = 'um.iUserId';
    }

    // Check if an email exists and is associated with an active user who is not a worker or superadmin.
    public function check_email_exists($email)
	{
        $this->db->select('um.vFullName,um.iUserId,um.vPassword');
		$this->db->from('user_master um');
        $this->db->join('role_master rm','rm.iRoleId=um.iRoleId','left');
		$this->db->where('um.vEmailId', $email);
        $this->db->where('um.eStatus','active');
        $this->db->where('um.iRecDeleted <> 1');
        $this->db->where_not_in('rm.vRoleCode',['worker','superadmin','sub_contractor']);
		$query = $this->db->get();
		return ($query->num_rows() <= 0) ? false : $query->row_array();
	}

    //  Update user details based on email.
    public function update($details, $email)
    {
        $this->db->where('um.eStatus', 'active');
        $this->db->where('um.vEmailId', $email);
        $this->db->update($this->table, $details);
    }

    // Check if the provided OTP matches the OTP associated with the email.
    public function check_otp($email,$otp)
    {
        $this->db->where('um.vEmailId',$email);
        $this->db->where('um.vOtp',$otp);
        $query = $this->db->get($this->table);
        return ($query->num_rows() <= 0) ? false : true;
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
