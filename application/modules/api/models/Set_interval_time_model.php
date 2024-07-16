<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Set_interval_time_model extends CI_model
{
    public function __construct()
    {
        parent::__construct();
    }

    // Check if a user exists and is active in the database.
    public function check_user($user_id)
    {
        $this->db->from('user_master');
        $this->db->where('iUserId', $user_id);
        $this->db->where('eStatus', 'active');
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get();
        return ($query->num_rows() > 0);
    }

    // Retrieve user details including tracking device ID and client IP.
    public function get_user_details($user_id)
    {
        $this->db->select('um.iTrackingDeviceId,dm.vClientIp');
        $this->db->from('user_master um');
        $this->db->join('device_master dm', 'dm.iDeviceId = um.iTrackingDeviceId', 'left');
        $this->db->where('um.iUserId',$user_id);
        $query = $this->db->get();
        return $query->row_array();
    }

    // Insert emergency alert data into the 'emergency_alert' table.
    public function insert($data)
    {
        $this->db->insert("emergency_alert", $data);
        return $this->db->insert_id();
    }
}
