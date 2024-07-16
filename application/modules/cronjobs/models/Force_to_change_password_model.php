<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Force_to_change_password_model extends CI_model
{
    public function __construct()
    {
        parent::__construct();
    }

    public function get_user_data()
    {
        // Calculate the date 40 days ago
        $date_45_days_ago = date('Y-m-d', strtotime('-45 days'));

        $this->db->select('iUserId');
        $this->db->from('user_master');
        $this->db->where('dtLastModifiedDate =', $date_45_days_ago);
        $query = $this->db->get();
        return $query->result_array();
    }
}
