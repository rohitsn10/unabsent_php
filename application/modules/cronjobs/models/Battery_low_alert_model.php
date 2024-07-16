<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Battery_low_alert_model extends CI_model
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Retrieves device data including notifiers, device serial, user ID, and full name.
     */
    public function get_device_data()
    {
        $this->db->select('CONCAT(ud.iSubContractorId,",",j.vSupervisor,",",j.iAdminId) as notifiers, dm.vDeviceSerial,um.iUserId,um.vFullName');
        // $this->db->select('dm.iDeviceId,um.iUserId,ud.iSubContractorId,j.vSupervisor,j.iAdminId');
        $this->db->from('device_master dm');
        $this->db->join('user_master um', 'um.iTrackingDeviceId = dm.iDeviceId');
        $this->db->join('role_master rm', 'rm.iRoleId = um.iRoleId', 'left');
        $this->db->join('jobsite j', 'FIND_IN_SET(um.iUserId, j.vWorker)', 'left');
        $this->db->join('user_details ud', 'ud.iUserId = um.iUserId');
        $this->db->where('dm.vBatteryPercentage <=', $this->config->item('BATTERYLOWALERT'));
        $this->db->where('rm.vRoleCode', 'worker');
        $query = $this->db->get();
        return $query->result_array();
    }

    /**
     * Retrieves user device data based on provided merged IDs.
     */
    public function get_users_device_data($mergedIds)
    {
        $this->db->select('iUserId,iDeviceId,eDeviceType,tDeviceToken,vDeviceName');
        $this->db->from('user_master');
        $this->db->where_in('iUserId', $mergedIds);
        $query = $this->db->get();
        return $query->result_array();
    }
}
