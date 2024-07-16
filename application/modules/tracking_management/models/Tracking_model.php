<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Tracking_model extends CI_Model
{

    public function __construct()
    {
        parent::__construct();
    }

    // Get the list of job sites.
    public function get_job_site($searh_arr = [])
    {
        $this->db->select('iJobsiteId,vJobSiteName');
        $this->db->from('jobsite');
        $this->db->group_start();
        $this->db->or_where('iAdminId', $this->session->userdata('iUserId'));
        $this->db->or_where('iAdminId IS NOT NULL');
        $this->db->group_end();
        if ($this->session->userdata('vRoleCode') == 'main_contractor') {
            $this->db->where('iAdminId', $this->session->userdata('iUserId'));
        } elseif ($this->session->userdata('vRoleCode') == 'admin') {
            $this->db->where('iAdminId', $this->session->userdata('iAddedBy'));
        }
        $this->db->where('iRecDeleted <> 1');
        if (isset($searh_arr['q']) && !empty($searh_arr['q'])) {
            $this->db->like("vJobSiteName", $searh_arr['q'], "both");
        }

        $query = $this->db->get();
        $result = $query->result_array();

        return $result;
    }

    //  Get the users associated with a specific job site.
    public function get_users($iJobSiteId,$userid='')
    {
        $today_date = date("Y-m-d");
 
        if(!empty($userid)){
            $query = $this->db->query("SELECT um.iUserId, um.vFullName, CONCAT(um.vPhoneCode, um.vPhoneNumber) AS phoneNumber, dm.vDeviceSerial, j.vJobSiteName, tl.vLatitude, tl.vLongitude, j.tJobAddress, a.dOutDate , a.dInDate FROM user_master um JOIN jobsite j ON FIND_IN_SET( um.iUserId, REPLACE (j.vSupervisor, ' ', '') ) OR FIND_IN_SET( um.iUserId, REPLACE (j.vWorker, ' ', '') ) LEFT JOIN device_master dm ON dm.iDeviceId = um.iTrackingDeviceId LEFT JOIN( SELECT tl1.iUserId, MAX(tl1.iTrackingLogId) AS maxTrackingLogId FROM tracking_log tl1 GROUP BY tl1.iUserId ) AS max_tl ON max_tl.iUserId = um.iUserId LEFT JOIN tracking_log tl ON tl.iUserId = um.iUserId AND tl.iTrackingLogId = max_tl.maxTrackingLogId LEFT JOIN( SELECT a1.iUserId, MAX(a1.iAttendanceId) AS maxAttendanceId FROM attendance a1 GROUP BY a1.iUserId ) AS max_a ON max_a.iUserId = um.iUserId LEFT JOIN attendance a ON a.iUserId = um.iUserId AND a.iAttendanceId = max_a.maxAttendanceId AND a.iInJobsiteId = j.iJobsiteId AND a.dInDate = '".$today_date."' WHERE j.iJobsiteId = '".$iJobSiteId."' AND um.iRecDeleted <> 1 AND um.iUserId = ".$userid.";");

        }else{
            $query = $this->db->query("SELECT um.iUserId, um.vFullName, CONCAT(um.vPhoneCode, um.vPhoneNumber) AS phoneNumber, dm.vDeviceSerial, j.vJobSiteName, tl.vLatitude, tl.vLongitude, j.tJobAddress, a.dOutDate , a.dInDate FROM user_master um JOIN jobsite j ON FIND_IN_SET( um.iUserId, REPLACE (j.vSupervisor, ' ', '') ) OR FIND_IN_SET( um.iUserId, REPLACE (j.vWorker, ' ', '') ) LEFT JOIN device_master dm ON dm.iDeviceId = um.iTrackingDeviceId LEFT JOIN( SELECT tl1.iUserId, MAX(tl1.iTrackingLogId) AS maxTrackingLogId FROM tracking_log tl1 GROUP BY tl1.iUserId ) AS max_tl ON max_tl.iUserId = um.iUserId LEFT JOIN tracking_log tl ON tl.iUserId = um.iUserId AND tl.iTrackingLogId = max_tl.maxTrackingLogId LEFT JOIN( SELECT a1.iUserId, MAX(a1.iAttendanceId) AS maxAttendanceId FROM attendance a1 GROUP BY a1.iUserId ) AS max_a ON max_a.iUserId = um.iUserId LEFT JOIN attendance a ON a.iUserId = um.iUserId AND a.iAttendanceId = max_a.maxAttendanceId AND a.iInJobsiteId = j.iJobsiteId AND a.dInDate = '".$today_date."' WHERE j.iJobsiteId = '".$iJobSiteId."' AND um.iRecDeleted <> 1; ");
        }
        return $query->result_array();
    }

    // Get the address of a job site.
    public function get_jobsite_address($iJobSiteId)
    {
        $this->db->select('tJobAddress');
        $this->db->from('jobsite');
        $this->db->where('iJobsiteId', $iJobSiteId);
        $query = $this->db->get();
        $result = $query->row_array();

        return $result;
    }
}
