<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Notificationupdate extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('notificationupdate_model');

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

    /**
     * Index function to handle updating the status of a notification.
     * This function validates input parameters such as notification ID.
     * It updates the status of the specified notification in the database.
     * If the update is successful, it returns a success status along with an appropriate message.
     */
    public function index()
    {
        $response = [];
        try {
            $this->_request_params();
            $notification_id = isset($this->params_arr['notification_id']) ? $this->params_arr['notification_id'] : '';

            $this->notificationupdate_model->update_notification($notification_id);

            $response = [
                'status' => 'success',
                'message' => 'Notification updated successfully'
            ];
        } catch (Exception $e) {
            $response = [
                'status' => 'fail',
                'message' => $e->getMessage(),
            ];
        }
        $this->output->set_content_type('application/json')->set_output(json_encode(replaceNullWithEmptyString(($response))));
    }
}
