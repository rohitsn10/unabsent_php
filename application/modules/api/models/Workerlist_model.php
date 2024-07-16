<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Workerlist_model extends CI_model
{
    public function __construct()
    {
        parent::__construct();
    }

    // Check if a user exists and is active.
    public function check_user($user_id)
    {
        $this->db->from('user_master');
        $this->db->where('iUserId', $user_id);
        $this->db->where('eStatus', 'active');
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get();
        return ($query->num_rows() > 0);
    }

    // Get unassigned workers for a specific user.
    public function get_unassigned_worker($user_id)
    {
        $this->db->select('um.iUserId,um.vFullName');
        $this->db->from('user_master um');
        $this->db->join('role_master rm','rm.iRoleId = um.iRoleId','left');
        $this->db->join('user_details ud','ud.iUserId = um.iUserId','left');
        $this->db->where('rm.vRoleCode','worker');
        $this->db->where('ud.iSupervisorId',null);
        $this->db->where('um.iAddedBy',$user_id);
        $this->db->where('um.iRecDeleted <> 1');
        $this->db->where('um.eStatus','active');
        $this->db->order_by('um.iUserId','DESC');
        $query = $this->db->get();
        return $query->result_array();
    }
}
