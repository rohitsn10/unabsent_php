<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Workinghoursreports_model extends CI_model
{

    private $table = '';
    private $primary_id;

    public function __construct()
    {
        parent::__construct();
        $this->table = 'user_master um';
        $this->primary_id = 'um.iUserId';
    }

    // Check if a user exists and is active.
    public function check_user($user_id)
    {
        $this->db->from('user_master');
        $this->db->where('iUserId', $user_id);
        $this->db->where('eStatus', 'active');
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get();
        return ($query->num_rows() > 0);
    }

    // Get working hours details for users based on their role and other parameters.
    public function get_working_hours_details($user_id, $user_role, $admin_id, $start_date, $end_date,$limit, $offset)
    {
        $this->db->select('um.vFullName,rm.vRoleName,CONCAT(um.vPhoneCode, um.vPhoneNumber) AS phoneNumber');
        $this->db->from('user_master um');

        $subquery = '( SELECT SEC_TO_TIME(SUM(TIME_TO_SEC(fTotalHours))) FROM attendance at WHERE at.iUserId = um.iUserId  AND at.iRecDeleted <> 1 AND 
        MONTH(at.dtAddedDate) = MONTH(CURRENT_DATE())
        ) as WorkingHoursCount';

        $this->db->select($subquery, FALSE);

        $this->db->join('role_master rm', 'rm.iRoleId = um.iRoleId', 'left');
        if (!empty($start_date) && !empty($end_date)) {
            $this->db->where('DATE(um.dtAddedDate) >=', $start_date);
            $this->db->where('DATE(um.dtAddedDate) <=', $end_date);
        }
        if ($user_role == 'main_contractor') {
            $this->db->where('um.iAdminId', $user_id);
        } elseif ($user_role == 'admin') {
            $this->db->where('um.iAdminId', $admin_id);
        } elseif ($user_role == 'sub_contractor') {
            $this->db->join('user_details ud', 'ud.iUserId = um.iUserId', 'left');
            $this->db->where('ud.iSubContractorId', $user_id);
        }
        $this->db->group_start();
        $this->db->where('rm.vRoleCode', 'worker');
        $this->db->or_where('rm.vRoleCode', 'supervisor');
        $this->db->group_end();
        $this->db->where('um.iRecDeleted <> 1');
        $this->db->order_by('um.iUserId','DESC');
        if ($limit != -1) {
            $this->db->limit($limit, $offset);
        }
        $query = $this->db->get();
        return $query->result_array();
    }
}
