<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Trackingdevicelist_model extends CI_model
{

    private $table = '';
    private $primary_id;

    public function __construct()
    {
        parent::__construct();
        $this->table = 'device_master dm';
        $this->primary_id = 'dm.IdeviceId';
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

    // Get a list of devices associated with a user.
    public function get_device_list($user_id, $user_role, $admin_id,$limit,$offset)
    {
        $this->db->select('dm.iDeviceId, dm.vDeviceCode, vDeviceSerial,vBatteryPercentage');
        $this->db->from($this->table);
        if ($user_role == 'main_contractor') {
            $this->db->where('dm.iAdminId', $user_id);
        } elseif ($user_role == 'admin') {
            $this->db->where('dm.iAdminId', $admin_id);
        } elseif ($user_role == 'sub_contractor') {
            $this->db->where('dm.iSubContractorId', $user_id);
        }
        $this->db->where('dm.iRecDeleted <> 1');
        if ($limit != -1) {
            $this->db->limit($limit, $offset);
        }
        $this->db->order_by('dm.iDeviceId','DESC');
        $query = $this->db->get();
        return $query->result_array();
    }
}
