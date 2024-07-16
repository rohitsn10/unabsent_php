<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Contractorreports_model extends CI_model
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
        $this->db->from('user_master');
        $this->db->where('iUserId', $user_id);
        $this->db->where('eStatus', 'active');
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get();
        return ($query->num_rows() > 0);
    }

    // Get a list of contractors along with the count of jobsites and users they have, filtered by user role, admin ID, and date range, with pagination support.
    public function get_contractor($user_id, $user_role, $admin_id, $start_date, $end_date, $limit, $offset)
    {
        $this->db->select('um.vFullName,um.vVendorName,CONCAT(um.vPhoneCode, um.vPhoneNumber) AS phoneNumber');

        $subquery_jobsite_count = '(SELECT COUNT(j.iJobsiteId) FROM jobsite j 
        WHERE FIND_IN_SET( um.iUserId,j.vSubContractor) > 0 AND j.iRecDeleted <> 1 AND um.iRecDeleted <> 1
        ) as jobsitecount';
        $this->db->select($subquery_jobsite_count, FALSE);

        $subquery_users_count =  '(SELECT COUNT(ud.iUserId) FROM user_details ud
        WHERE ud.iSubContractorId = um.iUserId AND ud.iRecDeleted <> 1) as userscount';

        $this->db->select($subquery_users_count, FALSE);

        if (!empty($start_date) && !empty($end_date)) {
            $this->db->where('DATE(um.dtAddedDate) >=', $start_date);
            $this->db->where('DATE(um.dtAddedDate) <=', $end_date);
        }
        $this->db->from('user_master um');
        $this->db->join('role_master rm', 'rm.iRoleId = um.iRoleId', 'left');
        $this->db->where('rm.vRoleCode', 'sub_contractor');
        if ($user_role == 'main_contractor') {
            $this->db->where('um.iAddedBy', $user_id);
        } elseif ($user_role == 'admin') {
            $this->db->where('um.iAdminId', $admin_id);
        }
        $this->db->order_by('um.iUserId','DESC');
        if ($limit != -1) {
            $this->db->limit($limit, $offset);
        }
        $this->db->where('um.iRecDeleted <> 1');
        $query = $this->db->get();
        return $query->result_array();
    }
}
