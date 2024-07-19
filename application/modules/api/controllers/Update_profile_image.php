<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Update_profile_image extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('update_profile_image_model');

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
     * Updates the profile image of a user.
     * Retrieves the user ID from the request parameters.
     * Validates the user ID.
     * Checks if an image file is uploaded.
     * If an image is uploaded successfully, it is saved to the specified upload path.
     */

    public function index()
    {
        $response = [];
        try {
            $this->_request_params();
            $user_id = $this->params_arr['token_userid'];

            $this->validateInput($user_id);

            $image = !empty($_FILES) ? $_FILES['profile'] : '';
            if (!empty($image) && $image['error'] == UPLOAD_ERR_OK) {
                $uploadPath = $this->config->item('UPLOAD_PATH') . 'users/';
                $inputName = 'profile';
                $imageFileName = upload_image($inputName, $uploadPath);

                if ($imageFileName !== false) {
                    $profile = $imageFileName;
                } else {
                    throw new Exception('Image upload failed');
                }
            }

            $this->update_profile_image_model->update($user_id, $profile);
            $image_url = get_image('users', $imageFileName, '', 'url');

            $response = [
                'status' => 'success',
                'message' => 'Profile image updated successfully',
                'imageUrl' => $image_url
            ];
        } catch (Exception $e) {
            $response = [
                'status' => 'fail',
                'message' => $e->getMessage(),
            ];
        }
        $this->output->set_content_type('application/json')->set_output(json_encode(replaceNullWithEmptyString(($response))));
    }

    // Validates input parameters.
    public function validateInput($user_id)
    {
        if (empty($user_id)) {
            throw new Exception('Token is not valid');
        }

        $userExists = $this->update_profile_image_model->check_user($user_id);
        if (!$userExists) {
            throw new Exception('User not found');
        }
    }
}
