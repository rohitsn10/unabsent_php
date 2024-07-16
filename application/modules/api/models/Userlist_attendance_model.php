<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Userlist_attendance_model extends CI_model
{

    private $table = '';
    private $primary_id;

    public function __construct()
    {
        parent::__construct();
        $this->table = 'user_master';
        $this->primary_id = 'iUserId';
    }


    // Check if a jobsite exists and is not logically deleted in the database.
    public function check_jobsite($jobsite_id)
    {
        $this->db->from('jobsite');
        $this->db->where('iJobSiteId', $jobsite_id);
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get();
        return ($query->num_rows() > 0);
    }

    // Get a list of users associated with a jobsite from the database.
    public function get_userlist($jobsite_id, $subcontractor_id, $limit, $offset, $search)
    {
        $this->db->select('um.iUserId,um.vFullName,um.vProfileImage as image, CONCAT(um.vPhoneCode, um.vPhoneNumber) AS phoneNumber,rm.vRoleName,dm.vDeviceSerial,ud.tFaceFeature');
        // $this->db->select('um.iUserId,um.vFullName,um.vProfileImage as image, CONCAT(um.vPhoneCode, um.vPhoneNumber) AS phoneNumber,rm.vRoleName,dm.vDeviceSerial');
        $this->db->from('user_master um');
        $this->db->join('jobsite j', "FIND_IN_SET(um.iUserId, REPLACE(j.vWorker, ' ', '')) OR FIND_IN_SET(um.iUserId, REPLACE(j.vSupervisor, ' ', ''))");
        $this->db->join('device_master dm', 'dm.iDeviceId = um.iTrackingDeviceId', 'left');
        $this->db->join('role_master rm', 'rm.iRoleId = um.iRoleId', 'left');
        $this->db->join('user_details ud', 'ud.iUserId = um.iUserId', 'left');
        $this->db->where('j.iJobsiteId', $jobsite_id);
        $this->db->where('ud.iSubContractorId', $subcontractor_id);
        if (!empty($search)) {
            $this->db->group_start();
            $this->db->like('um.vFullName', $search, 'both');
            $this->db->or_like('dm.vDeviceSerial', $search, 'both');
            $this->db->group_end();
        }
        $this->db->where('um.eStatus', 'active');
        $this->db->where('um.iRecDeleted <> 1');
        $this->db->where('ud.tFaceFeature IS NOT NULL');
        $this->db->where('ud.tFaceFeature !=', '');

        $this->db->order_by('um.vFullName', 'ASC');
        if ($limit != -1) {
            $this->db->limit($limit, $offset);
        }

        $query = $this->db->get();
        return $query->result_array();
    }

    //  Get the count of users associated with a jobsite from the database.
    public function get_userlist_count($jobsite_id,$subcontractor_id,$search)
    {
        $this->db->select('count(um.iUserId) as total_user');
        $this->db->from('user_master um');
        $this->db->join('jobsite j', "FIND_IN_SET(um.iUserId, REPLACE(j.vWorker, ' ', '')) OR FIND_IN_SET(um.iUserId, REPLACE(j.vSupervisor, ' ', ''))");
        $this->db->join('device_master dm', 'dm.iDeviceId = um.iTrackingDeviceId', 'left');
        $this->db->join('role_master rm', 'rm.iRoleId = um.iRoleId', 'left');
        $this->db->join('user_details ud', 'ud.iUserId = um.iUserId', 'left');
        $this->db->where('j.iJobsiteId', $jobsite_id);
        $this->db->where('ud.iSubContractorId', $subcontractor_id);
        $this->db->where('um.eStatus', 'active');
        $this->db->where('um.iRecDeleted <> 1');
        $this->db->where('ud.tFaceFeature IS NOT NULL');
        $this->db->where('ud.tFaceFeature !=', '');
        if (!empty($search)) {
            $this->db->group_start();
            $this->db->like('um.vFullName', $search, 'both');
            $this->db->or_like('dm.vDeviceSerial', $search, 'both');
            $this->db->group_end();
        }
        $query = $this->db->get();
        $result =  $query->row_array();
        return !empty($result) ? $result['total_user'] : 0;
    }
}
