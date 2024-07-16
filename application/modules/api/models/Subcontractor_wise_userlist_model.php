<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Subcontractor_wise_userlist_model extends CI_model
{

    private $table = '';
    private $primary_id;

    public function __construct()
    {
        parent::__construct();
        $this->table = 'user_master';
        $this->primary_id = 'iUserId';
    }

    // Get a list of users associated with a subcontractor from the database.
    public function get_userlist($subcontractor_id, $limit, $offset, $search)
    {
        $this->db->select('um.iUserId,um.vFullName,um.vVendorName,um.vProfileImage as image, CONCAT(um.vPhoneCode, um.vPhoneNumber) AS phoneNumber,rm.vRoleName,dm.vDeviceSerial,ud.tFaceFeature');
        $this->db->from('user_master um');
        $this->db->join('device_master dm', 'dm.iDeviceId = um.iTrackingDeviceId', 'left');
        $this->db->join('role_master rm', 'rm.iRoleId = um.iRoleId', 'left');
        $this->db->join('user_details ud', 'ud.iUserId = um.iUserId', 'left');
        $this->db->where('ud.iSubContractorId', $subcontractor_id);

        if (!empty($search)) {
            $this->db->group_start();
            $this->db->like('um.vFullName', $search, 'both');
            $this->db->or_like('dm.vDeviceSerial', $search, 'both');
            $this->db->group_end();
        }
        $this->db->where('um.eStatus', 'active');
        $this->db->where('um.iRecDeleted <> 1');
        $this->db->where_in('rm.vRoleCode', ['worker', 'supervisor']);
        $this->db->order_by('um.vFullName', 'ASC');
        if ($limit != -1) {
            $this->db->limit($limit, $offset);
        }
        $query = $this->db->get();
        return $query->result_array();
    }

    // Get the count of users associated with a subcontractor from the database.
    public function get_userlist_count($subcontractor_id, $search)
    {
        $this->db->select('count(um.iUserId) as total_user');
        $this->db->from('user_master um');
        $this->db->join('device_master dm', 'dm.iDeviceId = um.iTrackingDeviceId', 'left');
        $this->db->join('role_master rm', 'rm.iRoleId = um.iRoleId', 'left');
        $this->db->join('user_details ud', 'ud.iUserId = um.iUserId', 'left');
        $this->db->where('um.eStatus', 'active');
        $this->db->where('um.iRecDeleted <> 1');
        $this->db->where_in('rm.vRoleCode', ['worker', 'supervisor']);
        $this->db->where('ud.iSubContractorId', $subcontractor_id);
     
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
