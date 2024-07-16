<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Notificationlist extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('notificationlist_model');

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
     * Index function to retrieve and return a list of notifications for a user.
     * This function validates input parameters such as user ID, page number, and limit.
     * It fetches the list of notifications from the database based on the provided parameters and returns them in a paginated format.
     * If successful, it returns the notification list along with a success message. If no data found or any exceptions occur, it returns a failure status along with an appropriate error message.
     */
    public function index()
    {
        $response = [];
        try {
            $this->_request_params();
            $user_id = $this->params_arr['token_userid'];
            $page = isset($this->params_arr['page']) ? intval($this->params_arr['page']) : 1;
            $limit = isset($this->params_arr['limit']) ? intval($this->params_arr['limit']) : $this->config->item('RECORD_PER_PAGE');

            $this->validateInput($user_id);

            $offset = ($page - 1) * $limit;

            $notificationlist = $this->notificationlist_model->get_notifications($user_id, $limit, $offset);
            if (!empty($notificationlist)) {
                foreach ($notificationlist as $key => $value) {
                    $notificationlist[$key]['date'] = display_date($value['date']);
                    $notificationlist[$key]['time'] = display_time($value['time']);
                }


                $data = [
                    'notificationlist' => $notificationlist
                ];

                $response = [
                    'status' => 'success',
                    'message' => 'Notification list fetched successfully',
                    'data' => $data
                ];
            } else {
                throw new Exception('No data found');
            }
        } catch (Exception $e) {
            $response = [
                'status' => 'fail',
                'message' => $e->getMessage(),
            ];
        }
        $this->output->set_content_type('application/json')->set_output(json_encode($response));
    }

    // Validates input parameters.
    public function validateInput($user_id)
    {
        if (empty($user_id)) {
            throw new Exception('Token is not valid');
        }

        $userExists = $this->notificationlist_model->check_user($user_id);
        if (!$userExists) {
            throw new Exception('User not found');
        }
    }
}
