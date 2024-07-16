<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Attendance_auto_out_model extends CI_model
{
    public function __construct()
    {
        parent::__construct();
    }

    // TO get the user who's Out time is null
    public function get_users()
    {
        $this->db->select('*');
        $this->db->from('attendance');
        $this->db->where('tOutTime',null);
        $query=$this->db->get();
        return $query->result_array();
    }
}
