<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Staticpage extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('staticpage_model');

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
     * Retrieves page details based on the provided page code.
     * Validates the input page code.
     * Fetches page details from the database using the page code.
     * Returns the page details if found.
     * Throws an exception if no page is found.
     */

    public function index()
    {
        $response = [];

        try {
            $this->_request_params();
            $vpagecode = isset($this->params_arr['pagecode']) ? $this->params_arr['pagecode'] : '';

            $this->validate_input($vpagecode);

            $pageDetails = $this->staticpage_model->get_page($vpagecode);

            if (!empty($pageDetails)) {
                $response = [
                    'status' => 'success',
                    'message' => 'Page fetched successfully.',
                    'data' => $pageDetails
                ];
            } else {
                throw new Exception('No page found');
            }
        } catch (Exception $e) {
            $response = [
                'status' => 'fail',
                'message' => $e->getMessage()
            ];
        }

        $this->output->set_content_type('application/json')->set_output(json_encode($response));
    }

    // Validates input parameters.
    private function validate_input($vpagecode)
    {
        if (empty($vpagecode)) {
            throw new Exception('Page code is required');
        }

        $codeExists = $this->staticpage_model->check_page($vpagecode);

        if (!$codeExists) {
            throw new Exception('Page code does not exist.');
        }
    }
}
