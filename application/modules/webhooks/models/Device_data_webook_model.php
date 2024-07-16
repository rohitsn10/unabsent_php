<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Device_data_webook_model extends CI_model
{
    public function __construct()
    {
        parent::__construct();
    }

    // This function inserts data into the 'device_receive_log' table.
    public function add($data)
    {
        $this->db->insert('device_receive_log', $data);
        return $this->db->insert_id();
    }

    // This function updates data in the 'device_receive_log' table based on the provided condition.
    public function update($data, $where)
    {
        $this->db->update('device_receive_log', $data, $where);
    }
}
