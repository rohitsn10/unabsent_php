<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Jobsitelist_model extends CI_model
{

    private $table = '';
    private $primary_id;

    public function __construct()
    {
        parent::__construct();
        $this->table = 'jobsite j';
        $this->primary_id = 'j.iJobsiteId';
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

    // Get the jobsites based on the user's role and ID.
    public function get_jobsite($user_id, $user_role, $admin_id, $limit, $offset)
    {
        $this->db->select('j.iJobsiteId, j.vJobsiteName, j.vJobsiteCode,js.vJobName as jobstatus,j.tJobAddress,l.vLocationName');
        $this->db->from('jobsite j');
        $this->db->join('job_status js', 'js.iJobStatusId = j.iJobStatusId');
        $this->db->join('location l','l.iLocationId = j.iLocationId','left');
        if ($user_role == 'supervisor') {
            $this->db->where("FIND_IN_SET('$user_id', j.vSupervisor)");
        } elseif ($user_role == 'sub_contractor') {
            $this->db->where("FIND_IN_SET('$user_id', j.vSubContractor)");
        } elseif ($user_role == 'admin') {
            $this->db->where('j.iAdminId', $admin_id);
        } elseif ($user_role == 'main_contractor') {
            $this->db->where('j.iAdminId', $user_id);
        }
        $this->db->where('j.iRecDeleted <> 1');
        $this->db->where('js.iRecDeleted <> 1');
        if ($limit != -1) {
            $this->db->limit($limit, $offset);
        }
        $this->db->order_by('j.iJobsiteId','DESC');
        $query = $this->db->get();
        return $query->result_array();
    }
}
