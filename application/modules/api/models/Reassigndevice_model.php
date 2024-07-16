<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Reassigndevice_model extends CI_model
{

    private $table = '';
    private $primary_id;

    public function __construct()
    {
        parent::__construct();
    }

    // Check if a user with the given user ID exists and is active.
    public function check_user($user_id)
    {
        $this->db->from('user_master');
        $this->db->where('iUserId', $user_id);
        $this->db->where('eStatus', 'active');
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get();
        return ($query->num_rows() > 0);
    }

    // Check if a device with the given device ID exists.
    public function check_device($device_id)
    {
        $this->db->from('user_master');
        $this->db->where('iTrackingDeviceId', $device_id);
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get();
        return ($query->num_rows() > 0);
    }

    // Reassign a device to a user.
    public function reassign_device($user_id,$device_id)
    {
        $this->db->set('iTrackingDeviceId', $device_id);
        $this->db->where('iUserId', $user_id);
        $this->db->update('user_master');
    }
}
