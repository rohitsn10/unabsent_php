<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Userlist_model extends CI_model
{

    private $table = '';
    private $primary_id;

    public function __construct()
    {
        parent::__construct();
        $this->table = 'user_master';
        $this->primary_id = 'iUserId';
    }


    // Check if a jobsite exists and is active in the database.
    public function check_jobsite($jobsite_id)
    {
        $this->db->from('jobsite');
        $this->db->where('iJobSiteId', $jobsite_id);
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get();
        return ($query->num_rows() > 0);
    }

    // Get a list of users associated with a jobsite from the database.
    public function get_userlist($jobsite_id, $limit, $offset , $search)
    {
        $this->db->select('um.iUserId,um.vFullName,um.vProfileImage as image, CONCAT(um.vPhoneCode, um.vPhoneNumber) AS phoneNumber,rm.vRoleName,dm.vDeviceSerial,ud.tFaceFeature');
        $this->db->from('user_master um');
        $this->db->join('jobsite j', "FIND_IN_SET(um.iUserId, REPLACE(j.vWorker, ' ', '')) OR FIND_IN_SET(um.iUserId, REPLACE(j.vSupervisor, ' ', ''))");
        $this->db->join('device_master dm','dm.iDeviceId = um.iTrackingDeviceId','left');
        $this->db->join('role_master rm','rm.iRoleId = um.iRoleId','left');
        $this->db->join('user_details ud','ud.iUserId = um.iUserId','left');
        $this->db->where('j.iJobsiteId', $jobsite_id);
        if(!empty($search)) {
            $this->db->group_start();
            $this->db->like('um.vFullName', $search, 'both');
            $this->db->or_like('dm.vDeviceSerial', $search, 'both');
            $this->db->group_end();
        }
        $this->db->where('um.eStatus', 'active');
        $this->db->where('um.iRecDeleted <> 1');
        $this->db->order_by('um.vFullName', 'ASC');
        if ($limit != -1) {
            $this->db->limit($limit, $offset);
        }

        $query = $this->db->get();
        return $query->result_array();
    }

    // Get the count of users associated with a jobsite from the database.
    public function get_userlist_count($jobsite_id, $search)
    {
        $this->db->select('count(um.iUserId) as total_user');
        $this->db->from('user_master um');
        $this->db->join('jobsite j', "FIND_IN_SET(um.iUserId, REPLACE(j.vWorker, ' ', '')) OR FIND_IN_SET(um.iUserId, REPLACE(j.vSupervisor, ' ', ''))");
        $this->db->join('device_master dm','dm.iDeviceId = um.iTrackingDeviceId','left');
        $this->db->join('role_master rm','rm.iRoleId = um.iRoleId','left');
        $this->db->join('user_details ud','ud.iUserId = um.iUserId','left');
        $this->db->where('j.iJobsiteId', $jobsite_id);
        $this->db->where('um.eStatus', 'active');
        $this->db->where('um.iRecDeleted <> 1');
        if(!empty($search)) {
            $this->db->group_start();
            $this->db->like('um.vFullName', $search, 'both');
            $this->db->or_like('dm.vDeviceSerial', $search, 'both');
            $this->db->group_end();
        }
        $query = $this->db->get();
        $result =  $query->row_array();
        return !empty($result)?$result['total_user']:0;
    }

    /* public function get_userlist($user_id, $user_role, $admin_id, $limit, $offset)
    {
        $this->db->select('um.iUserId,um.vFullName,um.vProfileImage as image, CONCAT(um.vPhoneCode, um.vPhoneNumber) AS phoneNumber,rm.vRoleName,dm.vDeviceSerial,ud.tFaceFeature');
        $this->db->from('user_master um');
        $this->db->join('role_master rm', 'rm.iRoleId = um.iRoleId', 'left');
        $this->db->join('device_master dm', 'dm.iDeviceId = um.iTrackingDeviceId', 'left');
        $this->db->join('user_details ud','ud.iUserId = um.iUserId','left');
        $this->db->where_in('rm.vRoleCode', ['worker', 'supervisor']);
        if ($user_role == 'sub_contractor') {
            $this->db->where('um.iAddedBy', $user_id);
        } elseif ($user_role == 'main_contractor') {
            $this->db->where('um.iAdminId', $user_id);
        } elseif ($user_role == 'admin') {
            $this->db->where('um.iAdminId', $admin_id);
        }
        $this->db->where('um.eStatus', 'active');
        $this->db->where('um.iRecDeleted <> 1');
        $this->db->limit($limit, $offset);
        $query = $this->db->get();
        return $query->result_array();
    }
 */

    /*  public function get_workerlist($user_id, $limit, $offset)
    {
        $this->db->select('um.iUserId, um.vFullName, um.vProfileImage as image, CONCAT(um.vPhoneCode, um.vPhoneNumber) AS phoneNumber, rm.vRoleName,dm.vDeviceSerial,,ud.tFaceFeature');
        $this->db->from('user_master um');
        // $this->db->join('jobsite j', "FIND_IN_SET(um.iUserId, REPLACE(j.vWorker, ' ', ''))");
        $this->db->join('role_master rm', 'rm.iRoleId = um.iRoleId');
        $this->db->join('device_master dm', 'dm.iDeviceId = um.iTrackingDeviceId', 'left');
        $this->db->join('user_details ud','ud.iUserId = um.iUserId','left');
        $this->db->where('ud.iSupervisorId',$user_id);
        // $this->db->where("FIND_IN_SET($user_id, REPLACE(j.vSupervisor, ' ', ''))", NULL, FALSE);
        $this->db->group_by('um.iUserId');
        if ($limit != -1) {
            $this->db->limit($limit, $offset);
        }
        $this->db->order_by("um.iUserId","DESC");
        $query = $this->db->get();
        // pr($this->db->last_query(),1);
        return $query->result_array();
    } */
}
