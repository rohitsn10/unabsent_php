<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Getprofile_model extends CI_model
{

    private $table = '';
    private $primary_id;

    public function __construct()
    {
        parent::__construct();
        $this->table = 'user_master';
        $this->primary_id = 'iUserId';
    }

    // Check if a user with the given ID exists and is active.
    public function check_user($user_id)
    {
        $this->db->from($this->table);
        $this->db->where('iUserId', $user_id);
        $this->db->where('eStatus', 'active');
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get();
        return ($query->num_rows() > 0);
    }

    // Get user data based on user ID and role.
    public function get_user_data($user_id, $user_role)
    {
        $this->db->select('um.iUserId, um.vFullName, um.vProfileImage as image, CONCAT(um.vPhoneCode, um.vPhoneNumber) AS phoneNumber, um.vEmailId');
        $this->db->from('user_master um');
        if($user_role == 'supervisor'){
            $this->db->select('um1.vFullName as subcontractorName');
            $this->db->join('user_details ud','ud.iUserId=um.iUserId','left');
            $this->db->join('user_master um1','um1.iUserId = ud.iSubContractorId','left');
            $this->db->where('ud.iUserId',$user_id);
        }
        $this->db->where('um.iUserId', $user_id);
        $this->db->where('um.iRecDeleted <> 1');
        $query = $this->db->get();
        return $query->row_array();
    }
}
