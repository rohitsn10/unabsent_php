<?php
defined('BASEPATH') or exit('No direct script access allowed');

class State extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('state_model');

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
     * Retrieves states based on the provided country ID.
     * Checks if the country ID is provided, otherwise defaults to empty.
     * Fetches states from the database using the country ID.
     * Returns the list of states if found.
     * Throws an exception if no state is found.
     */

    public function index()
    {
        $response = [];
        try {
            $this->_request_params();

            $country_id = isset($this->params_arr['country_id']) ? $this->params_arr['country_id'] : '';

            $state = $this->state_model->get_state($country_id);
            if (!empty($state)) {
                $data = [
                    'states' => $state
                ];

                $response = [
                    'status' => 'success',
                    'message' => 'State fetched successfully',
                    'data' => $data
                ];
            } else {
                throw new Exception('No state found');
            }
        } catch (Exception $e) {
            $response = [
                'status' => 'fail',
                'message' => $e->getMessage(),
            ];
        }
        $this->output->set_content_type('application/json')->set_output(replaceNullWithEmptyString(json_encode($response)));
    }
}
