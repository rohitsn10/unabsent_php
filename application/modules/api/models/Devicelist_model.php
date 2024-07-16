<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Devicelist_model extends CI_model
{

    private $table = '';
    private $primary_id;

    public function __construct()
    {
        parent::__construct();
        $this->table = 'user_master';
        $this->primary_id = 'iUserId';
    }

    // Check if a user exists and is active based on the user ID.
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

    // Get the list of unassigned devices based on user ID, role, and who added the devices.
    public function get_unassigned_devices($user_id,$user_role,$added_by)
    {
        $subquery = $this->db->select('iTrackingDeviceId')
            ->from('user_master')
            ->where('iTrackingDeviceId IS NOT NULL', null, false)
            ->where("iRecDeleted <> 1")
            ->get_compiled_select();

        $this->db->select("iDeviceId, vDeviceSerial");
        $this->db->from("device_master");
        if($user_role == 'main_contractor'){
            $this->db->where('iAdminId', $user_id);
        }else{
            $this->db->where('iAdminId',$added_by);
        }

        $this->db->where_not_in('iDeviceId', $subquery, false);

        $query = $this->db->get();
        return $query->result_array();
    }
}
