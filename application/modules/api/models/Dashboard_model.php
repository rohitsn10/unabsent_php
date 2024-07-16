<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Dashboard_model extends CI_model
{

    private $table = '';
    private $primary_id;

    public function __construct()
    {
        parent::__construct();
        $this->table = 'user_master um';
        $this->primary_id = 'um.iUserId';
    }

    // Get the total number of sub-contractors based on the user's role and admin ID.
    public function total_sub_contractor($user_id, $user_role, $admin_id)
    {
        $this->db->select($this->primary_id);
        $this->db->from($this->table);
        $this->db->join('role_master rm', 'rm.iRoleId = um.iRoleId', 'left');
        $this->db->where('rm.vRoleCode', 'sub_contractor');
        if ($user_role == 'admin') {
            $this->db->where('um.iAdminId', $admin_id);
        } elseif ($user_role == 'main_contractor') {
            $this->db->where('um.iAdminId', $user_id);
        }
        $this->db->where('um.eStatus', 'active');
        $this->db->where('um.iRecDeleted <> 1');
        return $this->db->count_all_results();
    }

    // Get the total number of devices based on the user's role and ID.
    public function total_device($user_id, $user_role, $admin_id)
    {
        $this->db->select('iDeviceId');
        $this->db->where('iRecDeleted <> 1');
        if ($user_role == 'main_contractor') {
            $this->db->where("iAdminId", $user_id);
        } else if ($user_role == 'sub_contractor') {
            $this->db->where("iSubContractorId", $user_id);
        } elseif ($user_role == 'admin') {
            $this->db->where("iAdminId", $admin_id);
        }
        $this->db->from('device_master');
        return $this->db->count_all_results();
    }

    // Get the total number of users (supervisors and workers) based on the user's role and admin ID.
    public function total_user($user_id, $user_role,$admin_id)
    {
        $this->db->select($this->primary_id);
        $this->db->from($this->table);
        $this->db->join('role_master rm', 'rm.iRoleId = um.iRoleId', 'left');
        $this->db->group_start();
        $this->db->where('rm.vRoleCode', 'supervisor');
        $this->db->or_where('rm.vRoleCode', 'worker');
        $this->db->group_end();
        if ($user_role == 'main_contractor') {
            $this->db->where('um.iAdminId', $user_id);
        } else {
            $this->db->where('um.iAdminId', $admin_id);
        }
        $this->db->where('um.eStatus', 'active');
        $this->db->where('um.iRecDeleted <> 1');
        return $this->db->count_all_results();
    }

    // Get the total number of jobsites based on the user's role and admin ID.
    public function total_jobsite($user_id, $user_role, $admin_id)
    {
        $this->db->select('iJobsiteId');
        if ($user_role == 'supervisor') {
            $this->db->where("FIND_IN_SET('$user_id', vSupervisor)");
        } elseif ($user_role == 'sub_contractor') {
            $this->db->where("FIND_IN_SET('$user_id', vSubContractor)");
        } elseif ($user_role == 'admin') {
            $this->db->where('iAdminId', $admin_id);
        } elseif ($user_role == 'main_contractor') {
            $this->db->where('iAdminId', $user_id);
        }
        $this->db->where('iRecDeleted <> 1');
        $this->db->from('jobsite ');
        return $this->db->count_all_results();
    }

    // Get the total number of workers, supervisors, and jobsites for a specific user.
    public function total_jobsite_user($user_id)
    {
        $this->db->select('GROUP_CONCAT(j.vWorker) as total_worker,GROUP_CONCAT(j.vSupervisor) as total_supervisor,GROUP_CONCAT(j.iJobsiteId) as total_jobsite');
        $this->db->from('jobsite j');
        $this->db->where('FIND_IN_SET('.$user_id.',j.vSupervisor) > 0');
        $this->db->where('j.iRecDeleted <>', 1);
        $this->db->group_by('j.iRecDeleted');
        $query = $this->db->get();

        return $query->row_array();
    }
}
