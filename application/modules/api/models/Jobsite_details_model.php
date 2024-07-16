<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Jobsite_details_model extends CI_model
{

    private $table = '';
    private $primary_id;

    public function __construct()
    {
        parent::__construct();
        $this->table = 'jobsite';
        $this->primary_id = 'iJobsiteId';
    }

    //  Check if a user with the given ID exists, is active, and is not deleted.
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

    // Check if a jobsite with the given ID exists and is not deleted.
    public function check_jobsite($jobsite_id)
    {
        $this->db->from($this->table);
        $this->db->where('iJobsiteId', $jobsite_id);
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get();
        return ($query->num_rows() > 0);
    }

    //  Get the list of subcontractors associated with the given jobsite.
    public function get_subcontractorlist($jobsite_id)
    {
        $this->db->select('um.iUserId,um.vFullName,um.vVendorName');
        $this->db->from('user_master um');
        $this->db->join('jobsite j', "FIND_IN_SET(um.iUserId, REPLACE(j.vSubContractor, ' ', ''))");
        $this->db->where('j.iJobsiteId', $jobsite_id);
        $this->db->where('um.iRecDeleted <> 1');
        $this->db->where('um.eStatus','active');
        $query = $this->db->get();
        return $query->result_array();
    }

    // Get the list of supervisors associated with the given jobsite.
    public function get_supervisorlist($jobsite_id)
    {
        $this->db->select('um.iUserId,um.vFullName');
        $this->db->from('user_master um');
        $this->db->join('jobsite j', "FIND_IN_SET(um.iUserId, REPLACE(j.vSupervisor, ' ', ''))");
        $this->db->where('j.iJobsiteId', $jobsite_id);
        $this->db->where('um.eStatus','active');
        $this->db->where('um.iRecDeleted <> 1');
        $query = $this->db->get();
        return $query->result_array();
    }

    // Get the list of workers associated with the given jobsite.
    public function get_workerlist($jobsite_id)
    {
        $this->db->select('um.iUserId,um.vFullName');
        $this->db->from('user_master um');
        $this->db->join('jobsite j', "FIND_IN_SET(um.iUserId, REPLACE(j.vWorker, ' ', ''))");
        $this->db->where('j.iJobsiteId', $jobsite_id);
        $this->db->where('um.iRecDeleted <> 1');
        $this->db->where('um.eStatus','active');
        $query = $this->db->get();
        return $query->result_array();
    }

   
}
