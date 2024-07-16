<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Battery_low_alert extends MX_Controller
{
    /**
     * Constructor for the class, loads the Battery_low_alert and sets the module name.
     */
    public function __construct()
    {
        parent::__construct();
        $this->load->model('battery_low_alert_model');
    }

    /**
     * Handles the process of sending low battery alerts for devices.
     * It retrieves the device data, determines the notifiers, sends push notifications, and logs the activity.
     */
    public function index()
    {

        $push_notification_key = $this->config->item('PUSH_NOTIFICATION_KEY');
        $title = 'Device Low Battery Alert';
        $notificationResponse = "Device type or token not found";
        $notificationstatus = 'failed';
        $det = $notificationData = $response = [];

        try {
            $id = $this->general->add_cron_log_activity('Battery_low_alert', $response);
            $devices = $this->battery_low_alert_model->get_device_data();
            if (!empty($devices)) {
                $notifiersIds = array_column($devices, 'notifiers');
                $notifiersIds = explode(",", implode(',', $notifiersIds));
                $notifiersIds = array_map('trim', $notifiersIds);
                $notifiersIds = array_unique($notifiersIds);

                if (!empty($notifiersIds)) {
                    $notifier_data = $this->battery_low_alert_model->get_users_device_data($notifiersIds);
                    $notifier_data = array_combine(array_column($notifier_data, 'iUserId'), $notifier_data);

                    foreach ($devices as &$val) {
                        $val_notifiers = array_flip(explode(",", $val['notifiers']));
                        $val['notifiers'] = [];
                        foreach ($val_notifiers as $key => $value) {
                            if ($notifier_data[trim($key)]['tDeviceToken'] != '') {
                                $val['notifiers'][] = $notifier_data[trim($key)];
                            }
                        }
                    }

                    foreach ($devices as $val) {
                        $body = "Device: " . $val['vDeviceSerial'] . " has low battery weared by " . $val['vFullName'] . "(Worker)";
                        if (!empty($val['notifiers'])) {
                            foreach ($val['notifiers'] as $value) {
                                $tDeviceToken = $value['tDeviceToken'];
                                $eDeviceType = $value['eDeviceType'];
                                if ($eDeviceType == 'android') {
                                    $notificationResponse = android_pushnotification($tDeviceToken, $title, $body, $push_notification_key, $det);
                                } elseif ($eDeviceType == 'ios') {
                                    $notificationResponse = iphonePushNotification($tDeviceToken, $title, $body, $push_notification_key, $det);
                                }
                                if (!empty($notificationResponse)) {
                                    $notificationstatus = json_decode($notificationResponse);
                                }

                                $notificationData[] = [
                                    'iRecieverId' => $value['iUserId'],
                                    'vNotificationTitle' => $title,
                                    'tNotification' => $body,
                                    'vEntityType' => 'lowbatteryalert',
                                    'iDeviceId' => $value['iDeviceId'],
                                    'vDeviceName' => $value['vDeviceName'],
                                    'eDeviceType' => $value['eDeviceType'],
                                    'tDeviceToken' => $value['tDeviceToken'],
                                    'eIsRead' => 'no',
                                    'dtAddedDate' => date("Y-m-d H:i:s"),
                                    'tNotificationResponse' => $notificationResponse,
                                    'eStatus' => ($notificationstatus == null || $notificationstatus->failure == 1)  ? 'failed' : 'sent'
                                ];
                            }
                        }
                    }

                    if (!empty($notificationData)) {
                        $this->db->insert_batch('notification_log', $notificationData);
                    }

                    $response['status'] = 'success';
                    $response['message'] = "Battery low alert sent";
                } else {
                    throw new Exception("No notifier found");
                }
            } else {
                throw new Exception("No low battery device found");
            }
        } catch (Exception $e) {
            $response['status'] = 'fail';
            $response['message'] = $e->getMessage();
        }
        $this->general->update_cron_log_activity($id, $response);
        $this->output->set_content_type('application/json')->set_output(json_encode(replaceNullWithEmptyString(($response))));
    }
}
