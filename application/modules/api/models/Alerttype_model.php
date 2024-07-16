<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Alerttype_model extends CI_model
{

    private $table = '';
    private $primary_id;

    // Constructor for the class, sets the default table and primary key for alert types.
    public function __construct()
    {
        parent::__construct();
        $this->table = 'alert_type_master atm';
        $this->primary_id = 'atm.iAlertTypeId';
    }

    // Get alert types based on user role and specified parameters.
    public function get_alert_type($user_id,$user_role,$admin_id)
    {
        $this->db->select('atm.iAlertTypeId, atm.vAlertTypeName');
        $this->db->from($this->table);
        if ($user_role == 'main_contractor') {
            $this->db->group_start();
            $this->db->or_where("iAddedBy", $user_id);
            $this->db->or_where("iAddedBy", 0);
            $this->db->group_end();
        } else {
            $this->db->group_start();
            $this->db->or_where("iAddedBy", $admin_id);
            $this->db->or_where("iAddedBy", $user_id);
            $this->db->or_where("iAddedBy", 0);
            $this->db->group_end();
        }
        $this->db->where('atm.iRecDeleted <> 1');
        $this->db->where('atm.eStatus','active');
        $query = $this->db->get();
        return $query->result_array();
    }
}
