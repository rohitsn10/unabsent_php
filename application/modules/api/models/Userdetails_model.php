<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Userdetails_model extends CI_model
{

    private $table = '';
    private $primary_id;

    public function __construct()
    {
        parent::__construct();
        $this->table = 'user_master';
        $this->primary_id = 'iUserId';
    }

    // Check if a user exists and is active in the database.
    public function check_user($user_id)
    {
        $this->db->from($this->table);
        $this->db->where('iUserId', $user_id);
        $this->db->where('eStatus', 'active');
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get();
        return ($query->num_rows() > 0);
    }

    // Get the role of a user from the database.
    public function get_user_role($user_id)
    {
        $this->db->select('rm.vRoleCode');
        $this->db->join('role_master as rm', 'rm.iRoleId = um.iRoleId', 'left');
        $this->db->where('um.iUserId', $user_id);
        $this->db->where('um.eStatus', 'active');
        $this->db->from('user_master um');
        $query = $this->db->get();
        $result = $query->row_array();

        return isset($result['vRoleCode']) ? $result['vRoleCode'] : '';
    }

    // Get details of a user from the database.
    public function get_details($user_id)
    {
        $this->db->select('um.iUserId,um.vFullName, um.vProfileImage as image, CONCAT(um.vPhoneCode, um.vPhoneNumber) AS phoneNumber, um.vEmailId, um.eStatus, dm.iDeviceId, dm.vDeviceSerial,rm.vRoleName, um.iRoleId');
        $this->db->from('user_master um');
        $this->db->join('device_master dm', 'dm.iDeviceId = um.iTrackingDeviceId', 'left');
        $this->db->join('role_master rm', 'rm.iRoleId = um.iRoleId', 'left');
        $this->db->where('um.iUserId', $user_id);
        $this->db->where('um.eStatus', 'active');
        $this->db->where('um.iRecDeleted <> 1');
        $query = $this->db->get();
        return $query->row_array();
    }

    // Get jobsites supervised by a user from the database.
    public function get_supervisor_jobsites($user_id)
    {
        $this->db->select('j.vJobsiteName, j.vJobsiteCode, j.tJobAddress');
        $this->db->from('jobsite j');
        $this->db->where("FIND_IN_SET('$user_id', j.vSupervisor) > 0");
        $query = $this->db->get();
        return $query->result_array();
    }

    // Get jobsites where a user is working from the database.
    public function get_worker_jobsites($user_id)
    {
        $this->db->select('j.vJobsiteName, j.vJobsiteCode, j.tJobAddress');
        $this->db->from('jobsite j');
        $this->db->where("FIND_IN_SET('$user_id', j.vWorker) > 0");
        $query = $this->db->get();
        return $query->result_array();
    }

}