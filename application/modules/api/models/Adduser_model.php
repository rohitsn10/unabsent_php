<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Adduser_model extends CI_model
{
    public function __construct()
    {
        parent::__construct();
    }

    // Check if a user with the given ID exists and is active.
    public function check_user($user_id)
    {
        $this->db->from('user_master');
        $this->db->where('iUserId', $user_id);
        $this->db->where('eStatus', 'active');
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get();
        return $query->num_rows() > 0;
    }

    // Check if a user with the given email exists.
    public function check_email($email)
    {
        $this->db->from('user_master');
        $this->db->where('vEmailId', $email);
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get();
        return $query->num_rows() > 0;
    }

    // Check if a user with the given phone number exists.
    public function check_phone_number($phoneNumber)
    {
        $this->db->from('user_master');
        $this->db->where('vPhoneNumber', $phoneNumber);
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get();
        return $query->num_rows() > 0;
    }

    // Insert data into the specified table.
    public function insert($table, $data)
    {
        $this->db->insert($table, $data);
        return $this->db->insert_id();
    }

    //  Get jobsites where the supervisor is associated with the given jobsite ID.
    public function get_jobsites_supervisor($jobsiteId)
    {
        $this->db->select('j.vSupervisor,j.iJobsiteId');
        $this->db->from('jobsite j');
        $this->db->where("FIND_IN_SET(j.iJobsiteId , '$jobsiteId')");
        $query = $this->db->get();
        return $query->result_array();
    }

    // Get jobsites where the worker is associated with the given jobsite ID.
    public function get_jobsites_worker($jobsiteId)
    {
        $this->db->select('j.vWorker,j.iJobsiteId');
        $this->db->from('jobsite j');
        $this->db->where("FIND_IN_SET(j.iJobsiteId , '$jobsiteId')");
        $query = $this->db->get();
        return $query->result_array();
    }

    //  Update multiple rows in the jobsite table using batch update.
    public function update_jobsite_users_batch($jobsite_batch_update_arr)
    {
        $this->db->update_batch('jobsite', $jobsite_batch_update_arr, 'iJobsiteId');
        return true;
    }
}
