<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Devicereports_model extends CI_model
{

    private $table = '';
    private $primary_id;

    public function __construct()
    {
        parent::__construct();
        $this->table = 'user_master um';
        $this->primary_id = 'um.iUserId';
    }

    // Check if a user exists and is active based on the user ID.
    public function check_user($user_id)
    {
        $this->db->from('user_master');
        $this->db->where('iUserId', $user_id);
        $this->db->where('eStatus', 'active');
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get();
        return ($query->num_rows() > 0);
    }

    // Get the device details based on user ID, role, admin ID, start date, end date, limit, and offset.
    public function get_device_details($user_id, $user_role, $admin_id, $start_date, $end_date,$limit,$offset)
    {
        $this->db->select('dm.vDeviceCode,dm.vDeviceSerial,um.vFullName,dm.vBatteryPercentage');
        $this->db->from('device_master dm');
        $this->db->join('user_master um', 'um.iTrackingDeviceId = dm.iDeviceId', 'left');
        if (!empty($start_date) && !empty($end_date)) {
            $this->db->where('DATE(dm.dtAddedDate) >=', $start_date);
            $this->db->where('DATE(dm.dtAddedDate) <=', $end_date);
        }
        if ($user_role == 'main_contractor') {
            $this->db->where('dm.iAdminId', $user_id);
        } elseif ($user_role == 'admin') {
            $this->db->where('dm.iAdminId', $admin_id);
        }
        $this->db->order_by('dm.iDeviceId','DESC');
        if ($limit != -1) {
            $this->db->limit($limit, $offset);
        }
        $query = $this->db->get();
        return $query->result_array();
    }
}
