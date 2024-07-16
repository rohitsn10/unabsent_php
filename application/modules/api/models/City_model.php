<?php
defined('BASEPATH') or exit('No direct script access allowed');

class City_model extends CI_model
{
    public function __construct()
    {
        parent::__construct();
    }

    // TO get city based on state id
    public function get_city($state_id)
    {
        $this->db->select('id,name');
        $this->db->from('cities');
        $this->db->where('state_id',$state_id);
        $query = $this->db->get();
        return $query->result_array();
    }
}
