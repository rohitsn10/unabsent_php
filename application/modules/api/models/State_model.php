<?php
defined('BASEPATH') or exit('No direct script access allowed');

class State_model extends CI_model
{
    public function __construct()
    {
        parent::__construct();
    }

    // Get states belonging to a specific country from the database.
    public function get_state($country_id)
    {
        $this->db->select('id,name');
        $this->db->from('states');
        $this->db->where('country_id',$country_id);
        $this->db->order_by('name','ASC');
        $query = $this->db->get();
        return $query->result_array();
    }
}
