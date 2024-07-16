<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Update_time_interval_model extends CI_model
{
    public function __construct()
    {
        parent::__construct();
    }

    // Retrieves user time intervals along with device client IP, device ID, and device time interval.
    public function get_time_interval()
    {
        $this->db->select('um.iUserId,um.iDeviceResponseInterval,dm.vClientIp,dm.iDeviceId,dm.vTimeInterval');
        $this->db->from('user_master um');
        $this->db->join('device_master dm','dm.iAdminId = um.iUserId','left');
        $this->db->where('dm.vClientIp IS NOT NULL');
        $this->db->where('um.iRecDeleted <> 1');
        $query = $this->db->get();
        return $query->result_array();
    }
}
