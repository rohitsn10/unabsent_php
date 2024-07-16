<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Subcontractor_wise_attendance_reports_model extends CI_model
{
    public function __construct()
    {
        parent::__construct();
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
    public function get_working_hours_details($user_id, $user_role, $admin_id, $subcontractor_id, $start_date, $end_date, $working_hours_range, $limit, $offset)
    {
        $this->db->select('um.iUserId, um.vFullName,um.vVendorName,rm.vRoleName, CONCAT(um.vPhoneCode, um.vPhoneNumber) AS phoneNumber, um.vEmailId');
        $this->db->from('user_master um');

        $subquery = '(SELECT SEC_TO_TIME(SUM(TIME_TO_SEC(fTotalHours))) 
                  FROM attendance at 
                  WHERE at.iUserId = um.iUserId 
                  AND at.iRecDeleted <> 1';

        if (!empty($start_date) && !empty($end_date)) {
            $subquery .= " AND DATE(at.dInDate) >= '$start_date'";
            $subquery .= " AND DATE(at.dInDate) <= '$end_date'";
        }
        $subquery .= ') as Hours';

        $this->db->select($subquery, FALSE);
        $this->db->join('role_master rm', 'rm.iRoleId = um.iRoleId', 'left');
        $this->db->join('user_details ud', "ud.iUserId = um.iUserId AND ud.iSubContractorId = $subcontractor_id", 'left');

        if ($user_role == 'main_contractor') {
            $this->db->where('um.iAdminId', $user_id);
        } elseif ($user_role == 'admin') {
            $this->db->where('um.iAdminId', $admin_id);
        }

        if (!empty($working_hours_range)) {
            if ($working_hours_range == '>10_hours') {
                $this->db->having('Hours >', '10:00:00');
            } elseif ($working_hours_range == '10-8_hours') {
                $this->db->having('(Hours <= "10:00:00" AND Hours >= "08:00:00")');
            } else {
                $this->db->having('Hours <', '08:00:00');
            }
        }

        $this->db->group_start();
        $this->db->where('rm.vRoleCode', 'worker');
        $this->db->or_where('rm.vRoleCode', 'supervisor');
        $this->db->group_end();
        $this->db->where('um.iRecDeleted <> 1');
        $this->db->where('ud.iSubContractorId', $subcontractor_id);

        // Ordering by Hours (descending), null values will be last
        // $this->db->order_by("ISNULL(Hours), Hours DESC", FALSE);
        $this->db->order_by('um.vFullName','ASC');

        if ($limit != -1) {
            $this->db->limit($limit, $offset);
        }

        $query = $this->db->get();
        return $query->result_array();
    }
}
