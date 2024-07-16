<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Mark_attendance_model extends CI_model
{
    public function __construct()
    {
        parent::__construct();
    }

    
    // public function get_user_id($user_id)
    // {
    //     $this->db->select('tFaceFeature');
    //     $this->db->from('user_details');
    //     $this->db->where('iUserId', $user_id);
    //     $query = $this->db->get();
    //     return $query->row_array();
    // }
    
    // Check if a user is associated with a particular jobsite.
    public function check_user($user_id,$jobsite_id)
    {
        $this->db->from('jobsite');
        $this->db->group_start();
        $this->db->or_where("FIND_IN_SET('$user_id', vWorker) > 0", NULL, FALSE);
        $this->db->or_where("FIND_IN_SET('$user_id', vSupervisor) > 0", NULL, FALSE);
        $this->db->group_end();
        $this->db->where('iJobsiteId', $jobsite_id);
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get();
        return ($query->num_rows() > 0);
    }

    // public function check_attendance($user_id, $current_date, $jobsite_id)
    // {
    //     $this->db->select('*');
    //     $this->db->from('attendance');
    //     $this->db->where('iUserId', $user_id);
    //     $this->db->where('iJobsiteId', $jobsite_id);
    //     $this->db->group_start();
    //     $this->db->where('dInDate', $current_date);
    //     $this->db->or_where('dOutDate', $current_date);
    //     $this->db->group_end();
    //     $this->db->order_by('iAttendanceId', 'Desc');
    //     $query = $this->db->get();
    //     return $query->row_array();
    // }

    // public function update($update_data, $id)
    // {
    //     $this->db->where('iAttendanceId', $id);
    //     $this->db->update('attendance', $update_data);
    // }

    // Mark attendance for a user.
    public function mark_attendance($data)
    {
        $this->db->insert('attendance', $data);
        return $this->db->insert_id();
    }

    // Get attendance records for a user on a specific date.
    public function get_attendance($user_id, $current_date,$jobsite_id)
    {
        $this->db->select('*');
        $this->db->from('attendance');
        $this->db->where('iUserId', $user_id);
        $this->db->where('iJobsiteId !=', $jobsite_id);
        $this->db->where('dInDate', $current_date);
        $this->db->where('dOutDate',null);
        $this->db->order_by('iAttendanceId', 'Desc');
        $query = $this->db->get();
        return $query->result_array();
    }

    // Get the name of a user by user ID.
    public function get_name($user_id)
    {
        $this->db->select('vFullName');
        $this->db->from('user_master');
        $this->db->where('iUserId',$user_id);
        $query = $this->db->get();
        return $query->row_array();
    }

    // Check if attendance exists for a user on a specific date.
    public function check_attendance($user_id, $current_date)
    {
        $this->db->select('*');
        $this->db->from('attendance');
        $this->db->where('iUserId', $user_id);
        $this->db->where('dInDate', $current_date);
        $this->db->order_by('iAttendanceId', 'Desc');
        $query = $this->db->get();
        return $query->row_array();
    }

    // Update attendance record for a user on a specific date.
    public function update($update_data, $id,$current_date)
    {
        $this->db->where('iUserId', $id);
        $this->db->where('dInDate', $current_date);
        $this->db->update('attendance', $update_data);
    }

    // Check if attendance has been marked for a user on a specific date.
    public function attendance_marked($user_id, $current_date)
    {
        $this->db->from('attendance');
        $this->db->where('iUserId', $user_id);
        $this->db->where('dOutDate', $current_date);
        $this->db->order_by('iAttendanceId', 'Desc');
        $query = $this->db->get();
        return ($query->num_rows() > 0);
    }
}
