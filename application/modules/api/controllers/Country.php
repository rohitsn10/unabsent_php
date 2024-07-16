<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Country extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('country_model');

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

    // Retrieves countries.
    public function index()
    {
        $response = [];
        try {
            $this->_request_params();

            $country = $this->country_model->get_country();
            if (!empty($country)) {
                $data = [
                    'countries' => $country
                ];

                $response = [
                    'status' => 'success',
                    'message' => 'Country fetched successfully',
                    'data' => $data
                ];
            } else {
                throw new Exception('No country found');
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
