<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Update_profile_image_model extends CI_model
{

    private $table = '';
    private $primary_id;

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

    // Update the profile image of a user.
    public function update($user_id,$profile)
    {
        $this->db->set('vProfileImage', $profile);
        $this->db->where_in('iUserId', $user_id);
        $this->db->update('user_master');
    }
}
