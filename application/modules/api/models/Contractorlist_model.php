<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Contractorlist_model extends CI_model
{

    private $table = '';
    private $primary_id;

    public function __construct()
    {
        parent::__construct();
        $this->table = 'user_master um';
        $this->primary_id = 'um.iUserId';
    }

    // Check if a user with the given ID exists, is active, and not deleted.
    public function check_user($user_id)
    {
        $this->db->from($this->table);
        $this->db->where('um.iUserId', $user_id);
        $this->db->where('um.eStatus', 'active');
        $this->db->where('um.iRecDeleted <> 1');
        $query = $this->db->get();
        return ($query->num_rows() > 0);
    }

    // Get a list of users with specific roles, filtered by user role and admin ID, with pagination support.
    public function get_list($user_id,$user_role,$admin_id,$limit,$offset)
    {
        $this->db->select('um.iUserId,um.vFullName,um.vVendorName,um.vProfileImage as image,CONCAT(um.vPhoneCode, um.vPhoneNumber) AS phoneNumber');
        $this->db->from($this->table);
        $this->db->join('role_master rm', 'rm.iRoleId = um.iRoleId');
        $this->db->where('rm.vRoleCode', 'sub_contractor');
        if ($user_role == 'main_contractor') {
            $this->db->where('um.iAdminId', $user_id);
        } elseif ($user_role == 'admin') {
            $this->db->where('um.iAdminId', $admin_id);
        } elseif ($user_role == 'supervisor') {
            $this->db->where('um.iAdminId', $admin_id);
        }
        $this->db->where('um.iRecDeleted <> 1');
        $this->db->where('um.eStatus', 'active');
        $this->db->order_by('um.iUserId','DESC');
        if ($limit != -1) {
            $this->db->limit($limit, $offset);
        }
        $query = $this->db->get();
        return $query->result_array();
    }
}
