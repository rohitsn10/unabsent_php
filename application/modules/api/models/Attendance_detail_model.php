<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Attendance_detail_model extends CI_model
{

    public function __construct()
    {
        parent::__construct();
    }

    // Check if a user with the given ID exists, is active, and has a role assigned.
    public function check_user($user_id)
    {
        $this->db->from('user_master um');
        $this->db->join('role_master rm', 'rm.iRoleId = um.iRoleId', 'left');
        $this->db->where('um.iUserId', $user_id);
        $this->db->where('um.eStatus', 'active');
        $this->db->where('um.iRecDeleted <> 1');
        $query = $this->db->get();
        return ($query->num_rows() > 0);
    }

    // Get total hours worked by a user on a specific jobsite within a date range.
    public function get_total_hours($user_id, $jobsite_id, $from_date, $to_date)
    {
        $sql = "SELECT SEC_TO_TIME(SUM(TIME_TO_SEC(fTotalHours))) AS fTotalHours FROM attendance WHERE fTotalHours IS NOT NULL AND iUserId = $user_id AND iInJobsiteId = $jobsite_id AND DATE(dtAddedDate)>= '".$from_date."' AND DATE(dtAddedDate)<= '".$to_date."'";
        $query = $this->db->query($sql);
        return $query->row_array();
    }

    // public function get_attendence_data($user_id, $jobsite_id, $from_date, $to_date)
    // {
    //     $this->db->select("a.tInTime, a.tOutTime, a.dInDate, a.dOutDate,a.fTotalHours,a.iDeviceId, a.vInLatitude, a.vInLongitude, a.vOutLatitude, a.vOutLongitude ");
    //     $this->db->from('attendance a');
    //     $this->db->join('user_master um', 'um.iUserId = a.iUserId', 'left');
    //     $this->db->join('jobsite j', 'j.iJobsiteId = a.iJobsiteId', 'left');
    //     $this->db->where('um.iUserId', $user_id);
    //     $this->db->where('j.iJobsiteId', $jobsite_id);
    //     $this->db->where('a.iRecDeleted <> 1');
    //     $this->db->where('DATE(a.dtAddedDate)>=', $from_date);
    //     $this->db->where('DATE(a.dtAddedDate)<=', $to_date);
    //     $this->db->order_by("iAttendanceId","DESC");
    //     $query = $this->db->get();
    //     return $query->result_array();
    // }

    // Get attendance data of a user on a specific jobsite within a date range.
    public function get_attendence_data($user_id,$jobsite_id,$from_date, $to_date)
    {
        $this->db->select("um.vFullName,a.tInTime, a.tOutTime, a.dInDate, a.dOutDate,a.fTotalHours,a.iDeviceId, a.vInLatitude, a.vInLongitude, a.vOutLatitude, a.vOutLongitude ,j.vJobSiteName as injobsite,j1.vJobSiteName as outjobsite");
        $this->db->from('attendance a');
        $this->db->join('user_master um', 'um.iUserId = a.iUserId', 'left');
        $this->db->join('jobsite j', 'j.iJobsiteId = a.iInJobsiteId', 'left');
        $this->db->join('jobsite j1', 'j1.iJobsiteId = a.iOutJobsiteId', 'left');
        $this->db->where('um.iUserId', $user_id);
        $this->db->where('a.iInJobsiteId',$jobsite_id);
        $this->db->where('a.iRecDeleted <> 1');
        $this->db->where('DATE(a.dtAddedDate)>=', $from_date);
        $this->db->where('DATE(a.dtAddedDate)<=', $to_date);
        $this->db->order_by("iAttendanceId","DESC");
        $query = $this->db->get();
        return $query->result_array();
    }

    public function get_area()
    {
        $this->db->select('vAreaName,tAreaAddress');
        $this->db->from('area');
        $this->db->where('eStatus', 'active');
        $this->db->where('iRecDeleted<>1');
        $query = $this->db->get();
        return $query->result_array();
    }
}
