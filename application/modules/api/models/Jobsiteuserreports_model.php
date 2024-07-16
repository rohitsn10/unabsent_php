<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Jobsiteuserreports_model extends CI_model
{

    private $table = '';
    private $primary_id;

    public function __construct()
    {
        parent::__construct();
        $this->table = 'user_master um';
        $this->primary_id = 'um.iUserId';
    }

    // Check if a user with the given ID exists, is active, and is not deleted.
    public function check_user($user_id)
    {
        $this->db->from('user_master');
        $this->db->where('iUserId', $user_id);
        $this->db->where('eStatus', 'active');
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get();
        return ($query->num_rows() > 0);
    }

    // Get the users associated with a specific jobsite based on the user's role and ID.
    public function get_jobsite_user($user_id, $user_role, $admin_id, $jobsite_id, $start_date, $end_date, $limit, $offset)
    {
        $this->db->select('um.vFullName, rm.vRoleName, CONCAT(um.vPhoneCode, um.vPhoneNumber) AS phoneNumber');
        $this->db->from('user_master um');
        $this->db->join('role_master rm', 'rm.iRoleId = um.iRoleId', 'left');
        if (!empty($jobsite_id)) {
            $this->db->join('jobsite j', "FIND_IN_SET(um.iUserId, REPLACE(j.vSupervisor, ' ', '')) OR FIND_IN_SET(um.iUserId, REPLACE(j.vWorker, ' ', ''))", "LEFT");
            $this->db->where('j.iJobsiteId', $jobsite_id);
        }

        if (!empty($start_date) && !empty($end_date)) {
            $this->db->where('DATE(um.dtAddedDate) >=', $start_date);
            $this->db->where('DATE(um.dtAddedDate) <=', $end_date);
        }
        if ($user_role == 'main_contractor') {
            $this->db->where('um.iAdminId', $user_id);
        } elseif ($user_role == 'sub_contractor') {
            $this->db->join('user_details ud', 'ud.iUserId = um.iUserId', 'left');
            $this->db->where('ud.iSubContractorId', $user_id);
        } elseif ($user_role == 'admin') {
            $this->db->where('um.iAdminId', $admin_id);
        }

        $this->db->where('um.iRecDeleted <> 1');
        $this->db->group_start();
        $this->db->where('rm.vRoleCode', 'worker');
        $this->db->or_where('rm.vRoleCode', 'supervisor');
        $this->db->group_end();
        $this->db->order_by('um.iUserId','DESC');
        if ($limit != -1) {
            $this->db->limit($limit, $offset);
        }

        $query = $this->db->get();
        return $query->result_array();
    }
}
