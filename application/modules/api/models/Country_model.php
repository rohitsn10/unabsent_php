<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Country_model extends CI_model
{
    public function __construct()
    {
        parent::__construct();
    }

    // To get the countries
    public function get_country()
    {
        $this->db->select('id,name');
        $this->db->from('countries');
        $query = $this->db->get();
        return $query->result_array();
    }
}
