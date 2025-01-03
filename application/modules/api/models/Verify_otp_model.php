<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Verify_otp_model extends CI_model
{

    private $table = '';
    private $primary_id;

    public function __construct()
    {
        parent::__construct();
        $this->table = 'user_master';
        $this->primary_id = 'iUserId';
    }

    // Get user details based on email and OTP from the database.
    public function get_user($email, $otp)
    {
        $this->db->select('um.iUserId as token_userid, um.vFullName as token_username, um.vProfileImage as token_image, CONCAT(um.vPhoneCode, um.vPhoneNumber) token_phonenumber, um.vEmailId as token_emailid, um.eStatus as token_status, rm.vRoleCode as token_rolecode, um.iAdminId as token_admin_id, um.iAddedBy as token_added_by, um.iIsDataConsentAgreed as token_is_data_consent_agreed');
        $this->db->from('user_master um');
        $this->db->join('role_master rm', 'um.iRoleId = rm.iRoleId', 'right');
        $this->db->group_start();
        $this->db->where('um.vEmailId', $email);
        $this->db->where('um.eStatus', 'active');
        $this->db->or_where('um.vPhoneNumber', $email);
        $this->db->group_end();
        $this->db->where('um.vMobileOtp', $otp);
        $this->db->where('um.iRecDeleted <> 1');
        $this->db->where_not_in('rm.vRoleCode',['worker','superadmin','sub_contractor']);
        $query = $this->db->get();
        return ($query->num_rows() <= 0) ? false : $query->row_array();
    }

    // Update user details in the database.
    public function update($email, $details)
    {
        $this->db->where('vEmailId', $email);
        $this->db->update($this->table, $details);
    }
}
