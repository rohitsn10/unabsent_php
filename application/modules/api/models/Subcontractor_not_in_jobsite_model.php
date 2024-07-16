<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Subcontractor_not_in_jobsite_model extends CI_model
{

    public function __construct()
    {
        parent::__construct();
    }

    // Check if a jobsite exists in the database and is not logically deleted.
    public function check_jobsite($jobsite_id)
    {
        $this->db->from('jobsite');
        $this->db->where('iJobsiteId', $jobsite_id);
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get();
        return ($query->num_rows() > 0);
    }

    // Get subcontractors associated with a jobsite based on user role and permissions.
    public function get_subcontractor($user_role,$user_id,$admin_id,$jobsite_id)
    {
        $this->db->select('um.iUserId, um.vFullName,um.vVendorName');
        $this->db->from('user_master um');
        $this->db->join('role_master rm', 'rm.iRoleId = um.iRoleId', 'left');
        $this->db->join('jobsite j', '!FIND_IN_SET(um.iUserId, j.vSubContractor) > 0','right');
        $this->db->where('rm.vRoleCode', 'sub_contractor');
        $this->db->where('um.eStatus','active');
        $this->db->where('j.iJobsiteId',$jobsite_id);
        if ($user_role == 'main_contractor') {
            $this->db->where('um.iAdminId', $user_id);
        } elseif ($user_role == 'admin') {
            $this->db->where('um.iAdminId', $admin_id);
        } elseif ($user_role == 'supervisor') {
            $this->db->where('um.iAdminId', $admin_id);
        }
        $this->db->where('um.iRecDeleted <> 1');
        $this->db->order_by('um.iUserId','DESC');
        $query = $this->db->get();
        return $query->result_array();
    }
}
