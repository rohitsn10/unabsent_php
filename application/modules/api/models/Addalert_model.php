<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Addalert_model extends CI_model
{

    private $table = '';
    private $primary_id;

    /**
     * Functions related to alert management.
     */
    public function __construct()
    {
        parent::__construct();
        $this->table = 'alert a';
        $this->primary_id = 'a.iAlertId';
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

    // Add an alert to the database.
    public function add_alert($data)
    {
        $this->db->insert("alert", $data);
        return $this->db->insert_id();
    }

    //  Get users associated with a jobsite.
    public function get_users($jobsite_id, $user_id)
    {
        $this->db->select('um.iUserId,um.eDeviceType, um.tDeviceToken, um.iDeviceId,um.vDeviceName,j.iJobsiteId');
        $this->db->from('jobsite j');
        $this->db->where_in('j.iJobsiteId', $jobsite_id);
        $this->db->join('user_master um', 'FIND_IN_SET(um.iUserId, j.iAdminId) OR FIND_IN_SET(um.iUserId, j.iAddedBy) OR FIND_IN_SET(um.iUserId, j.vSupervisor) OR FIND_IN_SET(um.iUserId, j.vWorker)OR FIND_IN_SET(um.iUserId, j.vSubContractor)', 'left');
        $this->db->group_by("um.iUserId");
        $this->db->where('um.iRecDeleted <> 1');
        $this->db->where_not_in('um.iUserId', $user_id);
        $query = $this->db->get();
        return $query->result_array();
    }
}
