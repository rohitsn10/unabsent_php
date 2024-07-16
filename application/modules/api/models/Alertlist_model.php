<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Alertlist_model extends CI_model
{

    private $table = '';
    private $primary_id;

    // Constructor for the class, sets the default table and primary key for alerts.
    public function __construct()
    {
        parent::__construct();
        $this->table = 'alert a';
        $this->primary_id = 'a.iAlertId';
    }

    // Check if a user with the given ID exists and is active.
    public function check_user($user_id)
    {
        $this->db->from('user_master');
        $this->db->where('iUserId', $user_id);
        $this->db->where('eStatus', 'active');
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get();
        return ($query->num_rows() > 0);
    }

    //  Get alerts based on user role and specified parameters.
    public function get_alert($user_id, $user_role,$admin_id,$limit,$offset)
    {
        $this->db->select('a.iAlertId, atm.vAlertTypeName, a.tDescription, a.eStatus, atm.vTypeColor, DATE_FORMAT(a.dtAddedDate, "%d-%m-%Y") as date, DATE_FORMAT(a.dtAddedDate, \'%H:%i\') AS time,CONCAT(um.vFullName, "(",rm.vRoleName,")") as vFullName');
        $this->db->from($this->table);
        $this->db->join('alert_type_master atm', 'atm.iAlertTypeId = a.iAlertTypeId');
        $this->db->join('user_master um', 'um.iUserId = a.iUserId');
        $this->db->join('role_master rm', 'rm.iRoleId = um.iRoleId');

        if ($user_role == 'main_contractor') {
            $this->db->where('a.iAdminId', $user_id);
        } elseif($user_role == 'admin') {
            $this->db->where('a.iAdminId', $admin_id);
        }else{
            $this->db->where('a.iAddedBy',$user_id);
        }
        $this->db->where('a.iRecDeleted <> 1');
        $this->db->where('atm.iRecDeleted <> 1');
        if ($limit != -1) {
            $this->db->limit($limit, $offset);
        }
        $this->db->order_by('a.iAlertId','DESC');
        $query = $this->db->get();
        return $query->result_array();
    }
}
