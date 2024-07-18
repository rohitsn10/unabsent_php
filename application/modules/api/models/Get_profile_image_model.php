<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Get_profile_image_model extends CI_model
{

    public function __construct()
    {
        parent::__construct();
    }

    // Check user and give profile image if exists.
    public function get_user_image($email)
    {
        $this->db->select('um.vProfileImage');
        $this->db->from('user_master um');
        $this->db->join('role_master rm','rm.iRoleId = um.iRoleId','left');
        $this->db->where_not_in('rm.vRoleCode','worker');
        $this->db->where('um.vEmailId', $email);
        $this->db->where('um.eStatus', 'active');
        $this->db->where('um.iRecDeleted <> 1');
        $query = $this->db->get();
        return $query->row_array();
    }
}
