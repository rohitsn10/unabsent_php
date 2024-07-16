<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Jobsiteusers_model extends CI_model
{

    private $table = '';
    private $primary_id;

    public function __construct()
    {
        parent::__construct();
        $this->table = 'jobsite';
        $this->primary_id = 'iJobsiteId';
    }

    // Check if a jobsite with the given ID exists and is not deleted.
    public function check_jobsite($jobsite_id)
    {
        $this->db->from($this->table);
        $this->db->where('iJobsiteId', $jobsite_id);
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get();
        return ($query->num_rows() > 0);
    }

    // Get the subcontractors associated with a specific jobsite.
    public function get_jobsite_subcontractors($jobsite_id)
    {
        $this->db->select('um.iUserId,um.vFullName');
        $this->db->from('user_master um');
        $this->db->join('jobsite j', "FIND_IN_SET(um.iUserId, REPLACE(j.vSubContractor, ' ', ''))");
        $this->db->where('j.iJobsiteId', $jobsite_id);
        $this->db->where('um.iRecDeleted <> 1');
        $query = $this->db->get();
        return $query->result_array();
    }

    // Get the supervisors associated with a specific jobsite and subcontractor.
    public function get_jobsite_supervisors($jobsite_id, $subcontractor_id)
    {
        $this->db->select('um.iUserId,um.vFullName,CONCAT(um.vPhoneCode, um.vPhoneNumber) AS phoneNumber,dm.vDeviceSerial,j.vJobSiteName,tl.vLatitude as latititude,tl.vLongitude as longitude');
        $this->db->from('user_master um');
        $this->db->join('jobsite j', "FIND_IN_SET(um.iUserId, REPLACE(j.vSupervisor, ' ', ''))");
        $this->db->join('device_master dm','dm.iDeviceId = um.iTrackingDeviceId','left');
        $this->db->join('tracking_log tl','tl.iUserId = um.iUserId AND tl.iJobsiteId = '.$jobsite_id,'left');
        $this->db->where('j.iJobsiteId', $jobsite_id);
        // $this->db->where('tl.iJobsiteId',$jobsite_id);
        if (!empty($subcontractor_id)) {
            $this->db->join('user_details ud','ud.iUserId = um.iUserId','left');
            $this->db->where('ud.iSubContractorId',$subcontractor_id);
        }
        $this->db->where('um.iRecDeleted <> 1');
        $query = $this->db->get();
        return $query->result_array();
    }

    // Get the workers associated with a specific jobsite and subcontractor.
    public function get_jobsite_workers($jobsite_id,$subcontractor_id)
    {
        $this->db->select('um.iUserId,um.vFullName,CONCAT(um.vPhoneCode, um.vPhoneNumber) AS phoneNumber,dm.vDeviceSerial,j.vJobSiteName,tl.vLatitude as latititude,tl.vLongitude as longitude');
        $this->db->from('user_master um');
        $this->db->join('jobsite j', "FIND_IN_SET(um.iUserId, REPLACE(j.vWorker, ' ', ''))");
        $this->db->join('device_master dm','dm.iDeviceId = um.iTrackingDeviceId','left');
        // $this->db->join('tracking_log tl','tl.iUserId = um.iUserId','left');
        $this->db->join('tracking_log tl','tl.iUserId = um.iUserId AND tl.iJobsiteId = '.$jobsite_id,'left');
        $this->db->where('j.iJobsiteId', $jobsite_id);
        // $this->db->where('tl.iJobsiteId',$jobsite_id);
        if (!empty($subcontractor_id)) {
            $this->db->join('user_details ud','ud.iUserId = um.iUserId','left');
            $this->db->where('ud.iSubContractorId',$subcontractor_id);
        }
        $this->db->where('um.iRecDeleted <> 1');
        $query = $this->db->get();
        return $query->result_array();
    }
}
