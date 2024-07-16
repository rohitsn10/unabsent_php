<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Config_model extends CI_Model {

    // Fetch configuration values from the database
    public function get_config_values()
    {
        $query = $this->db->get('setting');
        return $query->row_array();
    }
}