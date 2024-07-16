<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Update_time_interval extends MX_Controller
{
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('update_time_interval_model');

        $this->module = 'modules';
    }

    /**
     * This function updates the device response intervals for users. It logs the start of the cron job, fetches the current user time intervals, 
     * checks and updates the intervals if necessary, and sends update notifications via a cURL POST request. It also updates the device and alert 
     * data in the database, logs the result of the cron job, and outputs the final response in JSON format.
     */
    public function index()
    {
        $updatedata = $user_message = $data = $insertdata = $response = [];
        try {
            $id = $this->general->add_cron_log_activity('Update_time_interval', $response);
            $user_time_interval = $this->update_time_interval_model->get_time_interval();

            $timestamp = time();
            if (!empty($user_time_interval)) {
                foreach ($user_time_interval as $user) {
                    if ($user['iDeviceResponseInterval'] != $user['vTimeInterval']) {

                        $data = [
                            "start_of_frame" => "0xAA",
                            "payload_length" => 0,
                            "message_type" => "2",
                            "timestamp" => (int)$timestamp,
                            "sound_feedback" => 0,
                            "sound_duration" => 0,
                            "haptic_feedback" => 0,
                            "haptic_duration" => 0,
                            "time_interval" => $user['iDeviceResponseInterval'],
                            "end_of_frame" => "0x55AA",
                        ];

                        $message = $this->general->generateByteStream($data);
                        $message = bin2hex($message);

                        $insertdata[] = [
                            'vMessageType' => "2",
                            'vTimeStamp' => $timestamp,
                            'vSoundFeedback' => 0,
                            'vSoundDuration' => 0,
                            'vHapticFeedback' => 0,
                            'vHapticDuration' => 0,
                            'iDeviceId' => $user['iDeviceId'],
                            'iUserId' => $user['iUserId'],
                            'vTimeInterval' => $user['iDeviceResponseInterval'],
                            'tMessage' => json_encode($message)
                        ];


                        $updatedata[] = [
                            'iDeviceId' => $user['iDeviceId'],
                            'vTimeInterval' => $user['iDeviceResponseInterval']
                        ];

                        $clientIp = $user['vClientIp'];
                        $user_message[] = [
                            'message' => $message,
                            'clientIp' => $clientIp
                        ];
                    }
                }

                $curl = curl_init();

                curl_setopt_array($curl, array(
                    CURLOPT_URL => $this->config->item('EMERGENCY_ALERT_URL'),
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING => '',
                    CURLOPT_MAXREDIRS => 10,
                    CURLOPT_TIMEOUT => 0,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                    CURLOPT_CUSTOMREQUEST => 'POST',
                    CURLOPT_POSTFIELDS => json_encode(($user_message)),
                    CURLOPT_HTTPHEADER => array(
                        'Content-Type: application/json'
                    ),
                ));

                curl_close($curl);

                if (!empty($updatedata) && !empty($insertdata)) {
                    $this->db->update_batch('device_master', $updatedata, 'iDeviceId');
                    $this->db->insert_batch('emergency_alert', $insertdata);
                }
                $response['status'] = 'success';
                $response['message'] = "Time interval updated succcessfully";
            } else {
                throw new Exception("No users found");
            }
        } catch (Exception $e) {
            $response['status'] = 'fail';
            $response['message'] = $e->getMessage();
        }
        $this->general->update_cron_log_activity($id, $response);
        $this->output->set_content_type('application/json')->set_output(json_encode(replaceNullWithEmptyString(($response))));
    }
}
