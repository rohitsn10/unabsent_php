<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Add_update_jobsite_model extends CI_model
{

    private $table = '';
    private $primary_id;

    /**
     * Functions related to jobsite management.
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

    // Update jobsite details.
    public function update($details, $jobsite_id)
    {
        $this->db->where('iJobsiteId', $jobsite_id);
        $this->db->update('jobsite', $details);
    }

    // Get details of a specific jobsite.
    public function get_jobsite_details($jobsite_id)
    {
        $this->db->select('vSubContractor,vSupervisor,vWorker');
        $this->db->from('jobsite');
        $this->db->where('iJobsiteId', $jobsite_id);
        $query = $this->db->get();
        return $query->row_array();
    }
}
