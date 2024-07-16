<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Removedevice_model extends CI_Model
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

    // Remove the tracking device associated with a user.
    public function remove_device($user_id)
    {
        $this->db->set('iTrackingDeviceId', null);
        $this->db->where('iUserId', $user_id);
        $this->db->update('user_master');
    }
}
