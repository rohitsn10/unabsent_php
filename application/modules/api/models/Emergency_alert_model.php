<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Emergency_alert_model extends CI_model
{
    public function __construct()
    {
        parent::__construct();
    }

    //  Check if a user exists and is active based on the user ID.
    public function check_user($user_id)
    {
        $this->db->from('user_master');
        $this->db->where('iUserId', $user_id);
        $this->db->where('eStatus', 'active');
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get();
        return ($query->num_rows() > 0);
    }

    // Get the time interval for device responses based on user ID, user role, and admin ID.
    public function get_time_interval($user_id, $user_role, $admin_id)
    {
        $this->db->select('iDeviceResponseInterval');
        $this->db->from('user_master');
        if ($user_role == 'main_contractor') {
            $this->db->where('iUserId', $user_id);
        } else {
            $this->db->where('iAdminId', $admin_id);
        }
        $query=$this->db->get();
        return $query->row_array();
    }

    // Get the users associated with a specific jobsite along with their tracking device details.
    public function get_users($jobsite_id)
    {
        $this->db->select('um.iUserId,um.iTrackingDeviceId,dm.vClientIp');
        $this->db->from('jobsite j');
        $this->db->join('user_master um', 'FIND_IN_SET(um.iUserId, j.vSupervisor) OR FIND_IN_SET(um.iUserId, j.vWorker)', 'left');
        $this->db->join('device_master dm', 'dm.iDeviceId = um.iTrackingDeviceId', 'left');
        $this->db->where('j.iJobsiteId', $jobsite_id);
        $this->db->where('j.iRecDeleted <> 1');
        $this->db->where('um.iTrackingDeviceId IS NOT NULL');
        $query = $this->db->get();
        return $query->result_array();
    }
}
