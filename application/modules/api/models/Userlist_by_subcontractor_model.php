<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Userlist_by_subcontractor_model extends CI_model
{
    public function __construct()
    {
        parent::__construct();
    }

    // Check if a user exists and is active in the database.
    public function check_user($user_id)
    {
        $this->db->from('user_master');
        $this->db->where('iUserId', $user_id);
        $this->db->where('eStatus', 'active');
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get();
        return ($query->num_rows() > 0);
    }

    //  Get a list of workers associated with a subcontractor from the database.
    public function get_userlist($subcontractor_id, $limit, $offset)
    {
        $this->db->select('um.iUserId, um.vFullName');
        $this->db->from('user_master um');
        $this->db->join('role_master rm', 'rm.iRoleId = um.iRoleId', 'left');
        $this->db->join('user_details ud', 'ud.iUserId = um.iUserId', 'left');
        $this->db->where("FIND_IN_SET(ud.iSubContractorId,'$subcontractor_id') > 0");
        $this->db->where('rm.vRoleCode', 'worker');
        $this->db->where('um.iRecDeleted <> 1');
        $this->db->order_by('um.iUserId','DESC');
        if ($limit != -1) {
            $this->db->limit($limit, $offset);
        }
        $query = $this->db->get();
        return $query->result_array();
    }

    //  Get a list of supervisors associated with a subcontractor from the database.
    public function get_supervisorlist($subcontractor_id, $limit, $offset)
    {
        $this->db->select('um.iUserId,um.vFullName');
        $this->db->from('user_master um');
        $this->db->join('role_master rm', 'rm.iRoleId = um.iRoleId', 'left');
        $this->db->join('user_details ud', 'ud.iUserId = um.iUserId', 'left');
        $this->db->where("FIND_IN_SET(ud.iSubContractorId,'$subcontractor_id') > 0");
        $this->db->where('um.iRecDeleted <> 1');
        $this->db->where('rm.vRoleCode', 'supervisor');
        $this->db->order_by('um.iUserId','DESC');
        if ($limit != -1) {
            $this->db->limit($limit, $offset);
        }
        $query = $this->db->get();
        return $query->result_array();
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
