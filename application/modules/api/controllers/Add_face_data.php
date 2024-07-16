<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Add_face_data extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('add_face_data_model');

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
     * Method: index
     * 
     * Main entry point for adding or updating face data for users.
     */
    public function index()
    {
        $response = [];
        try {
            $this->_request_params();
            $token_user_id = $this->params_arr['token_userid'];
            $user_id = isset($this->params_arr['user_id']) ? $this->params_arr['user_id'] : '';
            $face_feature  = isset($this->params_arr['face_feature']) ? $this->params_arr['face_feature'] : '';

            $this->validateInput($user_id, $face_feature, $token_user_id);

            if (!empty($face_feature)) {
                $data = [
                    'tFaceFeature' => $face_feature,
                    'iModifiedBy' => $token_user_id
                ];

                $this->general->activity_log("ADD", "USER_FACE_DATA", $user_id, '', $data);
                $this->add_face_data_model->update($data, $user_id);

                $response = [
                    'status' => 'success',
                    'message' => 'Face data updated successfully',
                ];
            } else {
                throw new Exception('No Face data available');
            }
        } catch (Exception $e) {
            $response = [
                'status' => 'fail',
                'message' => $e->getMessage(),
            ];
        }
        $this->output->set_content_type('application/json')->set_output(json_encode($response));
    }

    // Validates the input parameters for adding or updating face data.
    public function validateInput($user_id, $face_feature, $token_user_id)
    {

        if (empty($token_user_id)) {
            throw new Exception('Token is not valid');
        }

        if (empty($user_id)) {
            throw new Exception('User id is required');
        }

        if (empty($face_feature)) {
            throw new Exception('Face data is required');
        }

        $userExists = $this->add_face_data_model->check_user($user_id);
        if (!$userExists) {
            throw new Exception('User not found');
        }

        $db_face_data = $this->add_face_data_model->get_face_data();
        $face_feature = explode(',', $face_feature);
        foreach ($db_face_data as $row) {
            $vFullNames = $row['vFullName'];
            $user_features_str = $row['tFaceFeature'];
            $user_features = explode(',', $user_features_str);
            $distance = $this->euclideanDistance($user_features, $face_feature);
            // echo $distance;
            if ($distance < 0.5) {  // Set your threshold for matching
                throw new Exception('Face data already exists for user with ' . $distance . $vFullNames);
            }
        }
    }

    // Calculates the Euclidean distance between two feature sets.
    public function euclideanDistance($features1, $features2)
    {
        if (count($features1) !== count($features2)) {
            return "Feature sets have different dimensions";
        }

        $sum = 0;
        $n = count($features1);

        for ($i = 0; $i < $n; $i++) {
            $sum += pow($features1[$i] - $features2[$i], 2);
        }

        return sqrt($sum);
    }
}
