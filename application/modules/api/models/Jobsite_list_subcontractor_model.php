<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Jobsite_list_subcontractor_model extends CI_model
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

    // Get the jobsites associated with the given subcontractor ID.
    public function get_jobsite($subcontractor_id)
    {
        $this->db->select('j.iJobsiteId, j.vJobsiteName');
        $this->db->from('jobsite j');
        $this->db->join('job_status js', 'js.iJobStatusId = j.iJobStatusId');
        $this->db->where("FIND_IN_SET('$subcontractor_id', j.vSubContractor)");
        $this->db->where('js.iRecDeleted <> 1');
        $query = $this->db->get();
        return $query->result_array();
    }
}
