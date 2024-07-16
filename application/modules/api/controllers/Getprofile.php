<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Getprofile extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('getprofile_model');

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
     * Index function to retrieve and return user profile data.
     * This function validates user input parameters, fetches user data from the database, and returns the profile information in JSON format.
     * If successful, it returns the user profile data along with a success message. If no data found or any exceptions occur, it returns a failure status along with an appropriate error message.
     */
    public function index()
    {
        $response = [];
        try {
            $this->_request_params();
            $user_id = $this->params_arr['token_userid'];
            $user_role = $this->params_arr['token_rolecode'];

            $this->validateInput($user_id, $user_role);
            $user = $this->getprofile_model->get_user_data($user_id, $user_role);
            if (!empty($user)) {

                $user['image'] = get_image('users', $user['image'], '', 'url');

                $data = [
                    'userdata' => $user
                ];

                $response = [
                    'status' => 'success',
                    'message' => 'User profile fetched successfully',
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
        $this->output->set_content_type('application/json')->set_output(json_encode(replaceNullWithEmptyString($response)));
    }

    // Validates input parameters.
    public function validateInput($user_id, $user_role)
    {
        if (empty($user_id) || empty($user_role)) {
            throw new Exception('Token is not valid');
        }

        $userExists = $this->getprofile_model->check_user($user_id);
        if (!$userExists) {
            throw new Exception('User not found');
        }
    }
}
