<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Logout_model extends CI_model
{

    private $table = '';
    private $primary_id;

    public function __construct()
    {
        parent::__construct();
        $this->table = 'user_master';
        $this->primary_id = 'iUserId';
    }

    // Check if a user with the specified user ID exists and is active.
    public function check_user($user_id)
    {
        $this->db->from($this->table);
        $this->db->where('iUserId', $user_id);
        $this->db->where('eStatus','active');
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get();
        return ($query->num_rows() > 0);
    }

    // Update the access token and device token to null for a user based on user ID.
    public function update_token($user_id)
    {
        $this->db->set('tAccessToken', null);
        $this->db->set('tDeviceToken', null);
        $this->db->where('iUserId', $user_id);
        $this->db->update($this->table);
    }
}
