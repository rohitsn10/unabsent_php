<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Otp_expiry_model extends CI_model
{
    public function __construct()
    {
        parent::__construct();
    }

    public function get_otp_details()
    {
        $this->db->select('iUserId,tSentTime,dSentDate');
        $this->db->from('otp_log');
        $query = $this->db->get();
        $result = $query->result_array();
        return $result;
    }

    public function update_vOtp_to_null($iUserId)
    {
        $this->db->where_in('iUserId', $iUserId);
        $this->db->update('user_master', array('vOtp' => NULL, 'vMobileOtp' => NULL));
    }
}
