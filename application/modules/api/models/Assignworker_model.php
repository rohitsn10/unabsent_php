<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Assignworker_model extends CI_model
{

    private $table = '';
    private $primary_id;

    public function __construct()
    {
        parent::__construct();
    }

    // Check if a supervisor with the given ID exists and is active.
    public function check_user($supervisor_id)
    {
        $this->db->from('user_master');
        $this->db->where('iUserId', $supervisor_id);
        $this->db->where('eStatus', 'active');
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get();
        return ($query->num_rows() > 0);
    }

    // Check if a worker with the given ID exists and is assigned to a supervisor.
    public function check_worker($worker_id)
    {
        $this->db->from('user_details');
        $this->db->where_in('iUserId', $worker_id);
        $this->db->where('iSupervisorId IS NOT NULL');
        $this->db->where('iRecDeleted <>', 1);
        $query = $this->db->get();
        return $query->num_rows() > 0;
    }

    // Assign a supervisor to one or more workers.
    public function assign_worker($supervisor_id, $worker_id)
    {
        $this->db->set('iSupervisorId', $supervisor_id);
        $this->db->where_in('iUserId', $worker_id);
        $this->db->update('user_details');
    }
}
