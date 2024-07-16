<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Add_face_data_model extends CI_model
{

    private $table = '';
    private $primary_id;

    /**
     * Functions related to user management.
     */
    public function __construct()
    {
        parent::__construct();
        $this->table = 'user_master';
        $this->primary_id = 'iUserId';
    }

    // Check if a user exists and is active.
    public function check_user($user_id)
    {
        $this->db->from('user_master um');
        $this->db->join('role_master rm', 'rm.iRoleId = um.iRoleId', 'left');
        $this->db->where('um.iUserId', $user_id);
        $this->db->where('um.eStatus', 'active');
        $this->db->where('um.iRecDeleted <> 1');
        $query = $this->db->get();
        return ($query->num_rows() > 0);
    }

    // Update user details.
    public function update($details, $user_id)
    {
        $this->db->where('iUserId', $user_id);
        $this->db->update('user_details', $details);
    }

    //  Get user face data where face features are available.
    public function get_face_data()
    {
        $this->db->select('user_master.vFullName, user_details.tFaceFeature');
        $this->db->from('user_details');
        $this->db->join('user_master', 'user_master.iUserId = user_details.iUserId', 'left');
        $this->db->where('user_details.tFaceFeature IS NOT NULL');
        $this->db->where('user_details.tFaceFeature !=', '');
        $query = $this->db->get();
        return $query->result_array();
    }
}
