<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Removeworker_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
    }

    // Check if a worker exists and is active in the database.
    public function check_user($worker_id)
    {
        $this->db->from('user_master');
        $this->db->where('iUserId', $worker_id);
        $this->db->where('eStatus', 'active');
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get();
        return ($query->num_rows() > 0);
    }

    // Remove the supervisor ID associated with a worker.
    public function remove_device($worker_id)
    {
        $this->db->set('iSupervisorId',null);
        $this->db->where('iUserId', $worker_id);
        $this->db->update('user_details');
    }
}
