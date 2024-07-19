<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Addalert extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('addalert_model');

        $this->module = 'api';
    }

    /**
     * Method: _request_params
     * 
     * Retrieves and merges request parameters from both GET and POST methods.
     * Verifies JWT token for authentication.
     */
    public function _request_params()
    {
        $this->params_arr = array_merge($this->input->get(NULL, TRUE) ?? [], $this->input->post(NULL, TRUE) ?? []);
        $key = $this->jwt->getRequestJWTToken();
        $result = $this->jwt->verifyJWTToken('', $key);
        if ($result['success'] != 1) {
            $response['status'] = 'logout';
            $response['message'] = $result['message'];
            $response['token_status'] = $result['token_status'];
            echo json_encode($response);
            header("Content-Type:application/json");
            exit;
        }
        $this->params_arr = array_merge($this->params_arr, $result['payload']);
    }

    // This function handles the process of creating and sending alerts.
    public function index()
    {
        $response = [];
        try {
            $this->_request_params();
            $user_id = $this->params_arr['token_userid'];
            $user_role = $this->params_arr['token_rolecode'];
            $admin_id = $this->params_arr['token_admin_id'];

            $alerttype  = isset($this->params_arr['alerttype']) ? $this->params_arr['alerttype'] : '';
            $jobsite_id  = isset($this->params_arr['jobsite_id']) ? $this->params_arr['jobsite_id'] : '';
            $description  = isset($this->params_arr['description']) ? $this->params_arr['description'] : '';
            $status  = isset($this->params_arr['status']) ? $this->params_arr['status'] : '';

            $this->validateInput($user_id, $user_role);

            $data = [
                'iAlertTypeId'  => $alerttype,
                'vJobsiteId'    => $jobsite_id,
                'tDescription'  => $description,
                'eStatus'       => $status,
                'iUserId'       => $user_id,
                'iAddedBy'       => $user_id,
                'iAdminId'      => ($user_role == 'main_contractor') ? $user_id : $admin_id,
            ];

            $alertId = $this->addalert_model->add_alert($data);
            $users = $this->addalert_model->get_users($jobsite_id,$user_id);

            foreach ($users as $user) {

                $key = $this->config->item('PUSH_NOTIFICATION_KEY');
                $title = 'Alert Raised';
                $body = $description;
                $det = [];
                $deviceToken = $user['tDeviceToken'];
                $deviceType = $user['eDeviceType'];
                $notificationResponse = "Device type or token not found";
                $notificationstatus = 'failed';
                if ($deviceType == 'android') {
                    $notificationResponse = android_pushnotification($deviceToken, $title, $body, $key, $det);
                } elseif ($deviceType == 'ios') {
                    $notificationResponse = iphonePushNotification($deviceToken, $title, $body, $key, $det);
                }
                if (!empty($notificationResponse)) {
                    $notificationstatus = json_decode($notificationResponse);
                }

                $notificationData[] = [
                    'iRecieverId' => $user['iUserId'],
                    'vNotificationTitle' => 'alert',
                    'tNotification' => $description,
                    'vEntityType' => 'alert',
                    'iEntityId' => $alertId,
                    'iDeviceId' => $user['iDeviceId'],
                    'vDeviceName' => $user['vDeviceName'],
                    'eDeviceType' => $user['eDeviceType'],
                    'tDeviceToken' => $user['tDeviceToken'],
                    'eIsRead' => 'no',
                    'dtAddedDate' => date("Y-m-d H:i:s"),
                    'tNotificationResponse' => $notificationResponse,
                    'eStatus' => ($notificationstatus == null || $notificationstatus->failure == 1)  ? 'failed' : 'sent'
                ];
            }
            $this->db->insert_batch('notification_log', $notificationData);

            $response = [
                'status' => 'success',
                'message' => 'Alert sent successfully',
            ];
        } catch (Exception $e) {
            $response = [
                'status' => 'fail',
                'message' => $e->getMessage(),
            ];
        }
        $this->output->set_content_type('application/json')->set_output(json_encode($response));
    }

    // Validates the input parameters 
    public function validateInput($user_id, $user_role)
    {
        if (empty($user_id) || empty($user_role)) {
            throw new Exception('Token is not valid');
        }

        $userExists = $this->addalert_model->check_user($user_id);
        if (!$userExists) {
            throw new Exception('User not found');
        }
    }
}
