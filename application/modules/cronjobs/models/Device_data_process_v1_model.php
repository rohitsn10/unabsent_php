<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Device_data_process_v1_model extends CI_model
{
    public function __construct()
    {
        parent::__construct();
    }

    //Retrieves processing data from the device_receive_log table where the detail has not been processed yet.
    public function get_processing_data()
    {
        $this->db->select('iDeviceDataId, vclientIp, vTimestamp, vDeviceSerial, vIpAddress, vSimNumber, iNetworkStrength, vLatitude, vLongitude, vAccelerometerX, vAccelerometerY, vAccelerometerZ, vGyroscopeX, vGyroscopeY, vGyroscopeZ, vBatteryPercentage, vChargingStatus, vIdleTime');
        $this->db->from('device_receive_log');
        $this->db->where("iDetailProcessed", "0");
        // $this->db->limit(50);
        $processing_query = $this->db->get();
        $processing_data = $processing_query->result_array();
        return $processing_data;
    }

    //  Retrieves device data based on the provided device serial number.
    public function get_device_data($device_serial)
    {
        $this->db->select('dm.iDeviceId, dm.vDeviceCode, dm.vDeviceSerial, dm.vIpAddress, dm.vSimNumber, dm.vPhoneNumber, dm.vClientIp, dm.vTimeInterval, dm.iRecDeleted, dm.vBatteryPercentage, um.iUserId');
        $this->db->from('device_master dm');
        $this->db->join('user_master um', 'um.iTrackingDeviceId = dm.iDeviceId', "left");
        $this->db->where("vDeviceSerial", $device_serial);
        $device_query = $this->db->get();
        $device_data = $device_query->row_array();
        return $device_data;
    }

    // Updates data in the specified table based on the provided where clause and update data.
    public function update($table, $where, $update_data)
    {
        $this->db->update($table, $update_data, $where);
    }

    // Retrieves jobsite data where the device user is either a supervisor or a worker.
    public function get_jobsite_userwise($device_user_id)
    {
        $this->db->select('j.iJobsiteId,j.tJobAddress,j.vWorker,j.vSupervisor');
        $this->db->from('jobsite j');
        $this->db->group_start();
        $this->db->where("FIND_IN_SET($device_user_id, REPLACE(j.vSupervisor, ' ', ''))");
        $this->db->or_where("FIND_IN_SET($device_user_id, REPLACE(j.vWorker, ' ', ''))");
        $this->db->group_end();
        $jobsite_query = $this->db->get();
        $jobsite_data = $jobsite_query->result_array();
        return $jobsite_data;
    }

    // Retrieves attendance data for a specific user.
    public function get_attendace_data($user_id)
    {
        $this->db->select("*");
        $this->db->from("attendance");
        $this->db->where("iUserId", $user_id);
        $this->db->order_by("iAttendanceId", "DESC");
        $query = $this->db->get();
        $result = $query->row_array();

        return $result;
    }

    // Inserts data into the specified table.
    public function insert($table, $data)
    {
        $this->db->insert($table, $data);
        return $this->db->insert_id();
    }

    // Updates multiple rows in a table using batch processing.
    public function update_batch($table, $device_update_array, $primary_key)
    {
        $this->db->update_batch($table, $device_update_array, $primary_key);
        // Check for errors
        $error = $this->db->error();
        if ($error['code'] != 0) {
            throw new Exception('Database error: ' . $table . ": " . $error['message']);
        }

        // If no errors occurred, return true
        return true;
    }

    // Inserts multiple rows into a table using batch processing.
    public function insert_batch($table, $data)
    {
        $this->db->insert_batch($table, $data);
    }
}
