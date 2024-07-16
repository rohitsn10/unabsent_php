<?php
// date_default_timezone_set('Asia/Kolkata');
defined('BASEPATH') or exit('No direct script access allowed');

class Device_data_process_v1 extends MX_Controller
{
    /**
     * Constructor for the class, loads the Device_data_process_v1 and sets the module name.
     */
    public function __construct()
    {
        parent::__construct();
        $this->load->model('device_data_process_v1_model');
        $this->module = 'cronjobs';
    }

    /**
     * Processes device data, updates device status, and handles jobsite attendance tracking.
     */
    public function index()
    {
        $response = $insert_track_log = [];
        try {
            $croin_log_id = $this->general->add_cron_log_activity('Device_data_process', $response);
            $processing_data = $this->device_data_process_v1_model->get_processing_data();

            if (empty($processing_data)) {
                throw new Exception("No Data to process");
            } else {
                $update_cron_status_arr = array_map(function ($row) {
                    return array(
                        'iDetailProcessed' => 1,
                        'iDeviceDataId' => $row['iDeviceDataId']
                    );
                }, $processing_data);
                $this->device_data_process_v1_model->update_batch("device_receive_log", $update_cron_status_arr, 'iDeviceDataId');

                foreach ($processing_data as $new_device_data) {
                    $vclientIp = $new_device_data['vclientIp'];
                    $vTimestamp = $new_device_data['vTimestamp'];
                    // $date = new \DateTime($vTimestamp.' +00'); 
                    // $date->setTimezone(new \DateTimeZone('Asia/Kolkata')); 
                    $vTimestampDate =  date("Y-m-d");
                    $vTimestampTime =  date("H:i:s");
                    // $vTimestampTime =  $date->format("H:i:s");
                    // $vTimestamp =  strtotime($date->format("Y-m-d H:i:s"));

                    $vDeviceSerial = $new_device_data['vDeviceSerial'];
                    $vIpAddress = $new_device_data['vIpAddress'];
                    $vSimNumber = $new_device_data['vSimNumber'];
                    $vLatitude = $new_device_data['vLatitude'];
                    $vLongitude = $new_device_data['vLongitude'];
                    $vBatteryPercentage = $new_device_data['vBatteryPercentage'];
                    /* not used variable yet */
                    $vIdleTime = $new_device_data['vIdleTime'];
                    $iNetworkStrength = $new_device_data['iNetworkStrength'];
                    $vAccelerometerX = $new_device_data['vAccelerometerX'];
                    $vAccelerometerY = $new_device_data['vAccelerometerY'];
                    $vAccelerometerZ = $new_device_data['vAccelerometerZ'];
                    $vGyroscopeX = $new_device_data['vGyroscopeX'];
                    $vGyroscopeY = $new_device_data['vGyroscopeY'];
                    $vGyroscopeZ = $new_device_data['vGyroscopeZ'];
                    $vChargingStatus = $new_device_data['vChargingStatus'];

                    $old_device_data = $this->device_data_process_v1_model->get_device_data($vDeviceSerial);

                    if (!empty($old_device_data)) {
                        $this->general->device_log_activity($old_device_data['iDeviceId'], 'update', $new_device_data, $old_device_data);
                        $device_update_array = [
                            'vclientIp' => $vclientIp,
                            'vIpAddress' => $vIpAddress,
                            'vSimNumber' => $vSimNumber,
                            'vBatteryPercentage' => $vBatteryPercentage,
                        ];
                        $device_where = ['vDeviceSerial' => $vDeviceSerial];
                        $this->device_data_process_v1_model->update('device_master', $device_where, $device_update_array);

                        $device_id = $old_device_data['iDeviceId']; // current device primary id
                        $device_user_id = $old_device_data['iUserId']; // current assigned user
                        if (!empty($device_user_id) && !empty($vLongitude) && !empty($vLatitude)) {
                            $jobsite_data_arr = $this->device_data_process_v1_model->get_jobsite_userwise($device_user_id);
                            if (!empty($jobsite_data_arr)) {
                                foreach ($jobsite_data_arr as $jobsite_data) {
                                    if (isset($jobsite_data['vWorker']) && strpos($jobsite_data['vWorker'], $device_user_id) !== false) {
                                        $jobsite_cordinates =  json_decode($jobsite_data['tJobAddress'], true)['coordinates'][0];
                                        $device_cord = [
                                            'latitude' => $vLatitude,
                                            'longitude' => $vLongitude
                                        ];
                                        $result = $this->general->pointInPolygon($device_cord, $jobsite_cordinates);
                                        $attendance_data = $this->device_data_process_v1_model->get_attendace_data($device_user_id);

                                        if ($result) {
                                            if (empty($attendance_data)) {
                                                // attendence in for that jobsite if attendace not available 
                                                $insert_attendance = [
                                                    'iUserId' => $device_user_id,
                                                    'tInTime' => $vTimestampTime,
                                                    'dInDate' => $vTimestampDate,
                                                    'iJobsiteId' => $jobsite_data['iJobsiteId'],
                                                    'vInLatitude' => $vLatitude,
                                                    'vInLongitude' => $vLongitude,
                                                    'vDeviceId' => $device_id
                                                ];
                                                $this->device_data_process_v1_model->insert('attendance_device', $insert_attendance);
                                            } else {
                                                if ($attendance_data['iJobsiteId'] != $jobsite_data['iJobsiteId']) {
                                                    if ($attendance_data['tOutTime'] == '') {
                                                        $datetime1 = new DateTime($attendance_data['tInTime']);
                                                        $datetime2 = new DateTime($vTimestampTime);
                                                        // Calculate the difference between the two DateTime objects
                                                        $interval = $datetime1->diff($datetime2);

                                                        $update_attendance = [
                                                            'tOutTime' => $vTimestampTime,
                                                            'dOutDate' => $vTimestampDate,
                                                            'vOutLatitude' => $vLatitude,
                                                            'vOutLongitude' => $vLongitude,
                                                            'fTotalHours' => $interval->format('%H:%I:%S')
                                                        ];
                                                        $attendance_where = ['iAttendanceId' => $attendance_data['iAttendanceId']];
                                                        $this->device_data_process_v1_model->update('attendance_device', $attendance_where, $update_attendance);
                                                    }

                                                    $insert_attendance = [
                                                        'iUserId' => $device_user_id,
                                                        'tInTime' => $vTimestampTime,
                                                        'dInDate' => $vTimestampDate,
                                                        'iJobsiteId' => $jobsite_data['iJobsiteId'],
                                                        'vInLatitude' => $vLatitude,
                                                        'vInLongitude' => $vLongitude,
                                                        'vDeviceId' => $device_id
                                                    ];

                                                    $this->device_data_process_v1_model->insert('attendance_device', $insert_attendance);
                                                }
                                            }

                                            $insert_track_log[] = [
                                                'iUserId' => $device_user_id,
                                                'iDeviceId' => $device_id,
                                                'iJobsiteId' => $jobsite_data['iJobsiteId'],
                                                'vLatitude' => $vLatitude,
                                                'vLongitude' => $vLongitude,
                                            ];
                                        } else {
                                            if (!empty($attendance_data)) {
                                                if ($attendance_data['tOutTime'] == '') {
                                                    // update outtime if attendance is available
                                                    $in_time = strtotime($attendance_data['tInTime']);
                                                    $out_time = strtotime(date("Y-m-d"));

                                                    // Calculate the time difference in seconds
                                                    $ideal_time = $out_time - $in_time;

                                                    // Convert seconds to hours with fractional hours
                                                    $ideal_time_hours = number_format($ideal_time / 3600, 2);
                                                    $update_attendance = [
                                                        // 'iAttendanceId' => $attendance_data['iAttendanceId'],
                                                        'tOutTime' => date('h:i:s'),
                                                        'dOutDate' => date("Y-m-d"),
                                                        'vOutLatitude' => $new_device_data['vLatitude'],
                                                        'vOutLongitude' => $new_device_data['vLongitude'],
                                                        'fTotalHours' => $ideal_time_hours
                                                    ];

                                                    $attendance_where = ['iAttendanceId' => $attendance_data['iAttendanceId']];
                                                    $this->device_data_process_v1_model->update('attendance_device', $attendance_where, $update_attendance);
                                                }
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                }

                if (!empty($insert_track_log)) {
                    $this->device_data_process_v1_model->insert_batch('tracking_log', $insert_track_log);
                }

                $response = [
                    'status' => 'success',
                    'message' => 'Device data processed successfully'
                ];
            }
        } catch (Exception $e) {
            $response['status'] = 'fail';
            $response['message'] = $e->getMessage();
        }
        $this->general->update_cron_log_activity($croin_log_id, $response);

        $this->output->set_content_type('application/json')->set_output(json_encode(replaceNullWithEmptyString(($response))));
    }
}
