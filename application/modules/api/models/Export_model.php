<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Export_model extends CI_model
{
    public function __construct()
    {
        parent::__construct();
    }

    // Check if a user exists and is active based on the user ID.
    public function check_user($user_id)
    {
        $this->db->from('user_master');
        $this->db->where('iUserId', $user_id);
        $this->db->where('eStatus', 'active');
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get();
        return ($query->num_rows() > 0);
    }

    // Get the list of contractors along with their details within a specified date range.
    public function get_contractor($user_id, $user_role, $admin_id, $start_date, $end_date, $limit, $offset)
    {
        $this->db->select('um.vFullName,CONCAT(um.vPhoneCode, um.vPhoneNumber) AS phoneNumber');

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
        $this->db->order_by('um.iUserId', 'DESC');
        if ($limit != -1) {
            $this->db->limit($limit, $offset);
        }
        $this->db->where('um.iRecDeleted <> 1');
        $query = $this->db->get();
        return $query->result_array();
    }

    // Get working hours details of users within a specified date range
    public function get_working_hours_details($user_id, $user_role, $admin_id, $start_date, $end_date, $limit, $offset)
    {
        $this->db->select('um.vFullName,rm.vRoleName,CONCAT(um.vPhoneCode, um.vPhoneNumber) AS phoneNumber');
        $this->db->from('user_master um');

        $subquery = '( SELECT SEC_TO_TIME(SUM(TIME_TO_SEC(fTotalHours)))  FROM attendance at WHERE at.iUserId = um.iUserId  AND at.iRecDeleted <> 1 AND 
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
        $this->db->order_by('um.iUserId', 'DESC');
        if ($limit != -1) {
            $this->db->limit($limit, $offset);
        }
        $query = $this->db->get();
        return $query->result_array();
    }

    //  Check if a jobsite exists based on the jobsite ID.
    public function check_jobsite($jobsite_id)
    {
        $this->db->from('jobsite');
        $this->db->where('iJobsiteId', $jobsite_id);
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get();
        return ($query->num_rows() > 0);
    }


    // Get users associated with a specific jobsite within a specified date range.
    public function get_jobsite_user($user_id, $user_role, $admin_id, $jobsite_id, $start_date, $end_date, $limit, $offset)
    {
        $this->db->select('um.vFullName, rm.vRoleName, CONCAT(um.vPhoneCode, um.vPhoneNumber) AS phoneNumber');
        $this->db->from('user_master um');
        $this->db->join('role_master rm', 'rm.iRoleId = um.iRoleId', 'left');
        if (!empty($jobsite_id)) {
            $this->db->join('jobsite j', "FIND_IN_SET(um.iUserId, REPLACE(j.vSupervisor, ' ', '')) OR FIND_IN_SET(um.iUserId, REPLACE(j.vWorker, ' ', ''))", "LEFT");
            $this->db->where('j.iJobsiteId', $jobsite_id);
        }

        if (!empty($start_date) && !empty($end_date)) {
            $this->db->where('DATE(um.dtAddedDate) >=', $start_date);
            $this->db->where('DATE(um.dtAddedDate) <=', $end_date);
        }
        if ($user_role == 'main_contractor') {
            $this->db->where('um.iAdminId', $user_id);
        } elseif ($user_role == 'sub_contractor') {
            $this->db->join('user_details ud', 'ud.iUserId = um.iUserId', 'left');
            $this->db->where('ud.iSubContractorId', $user_id);
        } elseif ($user_role == 'admin') {
            $this->db->where('um.iAdminId', $admin_id);
        }

        $this->db->where('um.iRecDeleted <> 1');
        $this->db->group_start();
        $this->db->where('rm.vRoleCode', 'worker');
        $this->db->or_where('rm.vRoleCode', 'supervisor');
        $this->db->group_end();
        $this->db->order_by('um.iUserId', 'DESC');
        if ($limit != -1) {
            $this->db->limit($limit, $offset);
        }

        $query = $this->db->get();
        return $query->result_array();
    }

    // Get details of devices within a specified date range.
    public function get_device_details($user_id, $user_role, $admin_id, $start_date, $end_date, $limit, $offset)
    {
        $this->db->select('dm.vDeviceCode,dm.vDeviceSerial,um.vFullName,dm.vBatteryPercentage');
        $this->db->from('device_master dm');
        $this->db->join('user_master um', 'um.iTrackingDeviceId = dm.iDeviceId', 'left');
        if (!empty($start_date) && !empty($end_date)) {
            $this->db->where('DATE(dm.dtAddedDate) >=', $start_date);
            $this->db->where('DATE(dm.dtAddedDate) <=', $end_date);
        }
        if ($user_role == 'main_contractor') {
            $this->db->where('dm.iAdminId', $user_id);
        } elseif ($user_role == 'admin') {
            $this->db->where('dm.iAdminId', $admin_id);
        }
        $this->db->order_by('dm.iDeviceId', 'DESC');
        if ($limit != -1) {
            $this->db->limit($limit, $offset);
        }
        $query = $this->db->get();
        return $query->result_array();
    }

    // Get attendance details of a user for the current month.
    public function get_attendence($iUserId)
    {
        $currentMonth = date('m');

        $this->db->select('j.vJobsiteName,at.iUserId,at.dInDate,at.tInTime, at.tOutTime,at.fTotalHours,at.fIdleHourse,at.iDeviceId, at.vInLatitude, at.vInLongitude, at.vOutLatitude, at.vOutLongitude ');
        $this->db->from('attendance at');
        $this->db->join('jobsite j', 'j.iJobsiteId = at.iJobsiteId', 'left');
        $this->db->where('at.iRecDeleted <> 1');
        $this->db->where('at.iUserId', $iUserId);
        $this->db->where('MONTH(at.dInDate)', $currentMonth);

        $query = $this->db->get();
        $result = $query->result_array();
        return $result;
    }

    // get subcontractorwise attendance reports.
    public function get_sub_contractor_wise_attendance_reports($user_id, $user_role, $admin_id)
    {
        $this->db->select('u.iUserId, u.vFullName, rm.vRoleName, a.dInDate, a.tInTime, a.vInLatitude, a.vInLongitude, a.tOutTime, a.vOutLatitude, a.vOutLongitude, a.fTotalHours, a.iDeviceId, a.iInJobsiteId, js.vJobSiteName as Injobsite, js1.vJobSiteName as Outjobsite');

        $this->db->select("(SELECT GROUP_CONCAT(j2.vJobSiteName) FROM jobsite j2 WHERE FIND_IN_SET(u.iUserId, j2.vSupervisor) OR FIND_IN_SET(u.iUserId, j2.vWorker)) as jobsite_names", FALSE);

        $this->db->select("(SELECT COUNT(DISTINCT j2.iJobsiteId) FROM jobsite j2 WHERE FIND_IN_SET(u.iUserId, REPLACE(j2.vSupervisor, ' ', '')) OR FIND_IN_SET(u.iUserId, REPLACE(j2.vWorker, ' ', ''))) as jobsiteCount", FALSE);

        $this->db->select("(SELECT SEC_TO_TIME(SUM(TIME_TO_SEC(fTotalHours))) FROM attendance at WHERE at.iUserId = u.iUserId AND at.iRecDeleted <> 1) as total_hours", FALSE);

        $this->db->from('user_master u');
        $this->db->join('role_master rm', 'rm.iRoleId = u.iRoleId', 'left');
        $this->db->join('attendance a', 'a.iUserId = u.iUserId', 'left');
        $this->db->join('jobsite js', 'js.iJobsiteId = a.iInJobsiteId', 'left');
        $this->db->join('jobsite js1', 'js1.iJobsiteId = a.iOutJobsiteId', 'left');

        $this->db->where('u.iRecDeleted <> 1');
        $this->db->group_start();
        $this->db->where('rm.vRoleCode', 'worker');
        $this->db->or_where('rm.vRoleCode', 'supervisor');
        $this->db->group_end();

        if ($user_role == 'main_contractor') {
            $this->db->where('u.iAdminId', $user_id);
        } elseif ($user_role == 'admin') {
            $this->db->where('u.iAdminId', $admin_id);
        }
        $this->db->order_by('a.dInDate','DESC');

        $query = $this->db->get();
        return $query->result_array();
    }

    // Get the list of active areas based on user role.
    public function get_area($user_id, $user_role, $admin_id)
    {
        $this->db->select('vAreaName,tAreaAddress');
        $this->db->from('area');
        $this->db->where('eStatus', 'active');
        $this->db->where('iRecDeleted<>1');
        if ($user_role == 'main_contractor') {
            $this->db->where('iAdminId', $user_id);
        } elseif ($user_role == 'admin') {
            $this->db->where('iAdminId', $admin_id);
        }
        $query = $this->db->get();
        return $query->result_array();
    }
}
