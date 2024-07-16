<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Tracking_users_model extends CI_model
{

    private $table = '';
    private $primary_id;

    // Constructor method for the Jobsite model.
    public function __construct()
    {
        parent::__construct();
        $this->table = 'jobsite';
        $this->primary_id = 'iJobsiteId';
    }

    //  Check if a jobsite exists in the database and is not logically deleted.
    public function check_jobsite($jobsite_id)
    {
        $this->db->from($this->table);
        $this->db->where('iJobsiteId', $jobsite_id);
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get();
        return ($query->num_rows() > 0);
    }

    // Get the address of a jobsite from the database.
    public function get_jobsite_address($jobsite_id)
    {
        $this->db->select('tJobAddress');
        $this->db->from('jobsite');
        $this->db->where('iJobSiteId',$jobsite_id);
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get();
        return $query->row_array();
    }

    //  Get users associated with a jobsite along with their details.
    public function get_users($jobsite_id)
    {
        $today_date = date("Y-m-d");
        $query = $this->db->query("SELECT um.iUserId, um.vFullName, CONCAT(um.vPhoneCode, um.vPhoneNumber) AS phoneNumber, dm.vDeviceSerial, j.vJobSiteName, tl.vLatitude, tl.vLongitude, j.tJobAddress, a.dOutDate , a.dInDate FROM user_master um JOIN jobsite j ON FIND_IN_SET( um.iUserId, REPLACE (j.vSupervisor, ' ', '') ) OR FIND_IN_SET( um.iUserId, REPLACE (j.vWorker, ' ', '') ) LEFT JOIN device_master dm ON dm.iDeviceId = um.iTrackingDeviceId LEFT JOIN( SELECT tl1.iUserId, MAX(tl1.iTrackingLogId) AS maxTrackingLogId FROM tracking_log tl1 GROUP BY tl1.iUserId ) AS max_tl ON max_tl.iUserId = um.iUserId LEFT JOIN tracking_log tl ON tl.iUserId = um.iUserId AND tl.iTrackingLogId = max_tl.maxTrackingLogId LEFT JOIN( SELECT a1.iUserId, MAX(a1.iAttendanceId) AS maxAttendanceId FROM attendance a1 GROUP BY a1.iUserId ) AS max_a ON max_a.iUserId = um.iUserId LEFT JOIN attendance a ON a.iUserId = um.iUserId AND a.iAttendanceId = max_a.maxAttendanceId AND a.iInJobsiteId = j.iJobsiteId AND a.dInDate = '".$today_date."' WHERE j.iJobsiteId = '".$jobsite_id."' AND um.iRecDeleted <> 1; ");
        return $query->result_array();
    }
}
