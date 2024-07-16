<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Adduser extends MX_Controller
{
    private $params_arr = [];
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('adduser_model');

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

    // This function handles the addition of a new user, either a supervisor or a worker, along with their details.
    public function index()
    {
        $response = [];
        try {
            $this->_request_params();
            $added_id = $this->params_arr['token_userid'];
            $admin_id = $this->params_arr['token_admin_id'];
            $user_role_code = $this->params_arr['token_rolecode'];

            $fullName = isset($this->params_arr['fullName']) ? $this->params_arr['fullName'] : '';
            $email = isset($this->params_arr['email']) ? $this->params_arr['email'] : '';
            $phoneCode = isset($this->params_arr['phoneCode']) ? $this->params_arr['phoneCode'] : '';
            $phoneNumber = isset($this->params_arr['phoneNumber']) ? $this->params_arr['phoneNumber'] : '';
            $deviceId = isset($this->params_arr['deviceId']) ? $this->params_arr['deviceId'] : '';
            $address = isset($this->params_arr['address']) ? $this->params_arr['address'] : '';
            $aadharNumber = isset($this->params_arr['aadharNumber']) ? $this->general->encrypt($this->params_arr['aadharNumber']) : '';
            $dob = isset($this->params_arr['dob']) ? $this->params_arr['dob'] : '';
            $gender = isset($this->params_arr['gender']) ? $this->params_arr['gender'] : '';
            $bloodGroup = isset($this->params_arr['bloodGroup']) ? $this->params_arr['bloodGroup'] : '';
            $country = isset($this->params_arr['country']) ? $this->params_arr['country'] : '';
            $state = isset($this->params_arr['state']) ? $this->params_arr['state'] : '';
            $city = isset($this->params_arr['city']) ? $this->params_arr['city'] : '';
            $roleCode = isset($this->params_arr['roleCode']) ? $this->params_arr['roleCode'] : '';
            $roleId = $this->general->get_role_id($roleCode);
            $subcontractorId = isset($this->params_arr['subcontractorId']) ? $this->params_arr['subcontractorId'] : '';
            $status = isset($this->params_arr['status']) ? $this->params_arr['status'] : '';
            $face_feature = isset($this->params_arr['face_feature']) ? $this->params_arr['face_feature'] : '';
            $jobsite_id = isset($this->params_arr['jobsite_id']) ? $this->params_arr['jobsite_id'] : '';


            if ($roleCode == 'supervisor') {
                if (!$email) {
                    throw new Exception('Email is required');
                }
            }

            $this->validateInput($added_id, $fullName, $email, $phoneCode, $phoneNumber, $aadharNumber, $bloodGroup, $status, $dob);


            $profileImage = '';
            if (!empty($_FILES['profile']) && $_FILES['profile']['error'] == UPLOAD_ERR_OK) {
                $uploadPath = $this->config->item('UPLOAD_PATH') . 'users/';
                $inputName = 'profile';
                $imageFileName = upload_image($inputName, $uploadPath);
                if ($imageFileName !== false) {
                    $profileImage = $imageFileName;
                } else {
                    throw new Exception('profile upload failed');
                }
            }

            $aadharImage = '';
            if (!empty($_FILES['aadharcard']) && $_FILES['aadharcard']['error'] == UPLOAD_ERR_OK) {
                $uploadPath = $this->config->item('UPLOAD_PATH') . 'aadhaar_card/';
                $inputName = 'aadharcard';
                $imageFileName = upload_image($inputName, $uploadPath);
                if ($imageFileName !== false) {
                    $aadharImage = $imageFileName;
                } else {
                    throw new Exception('AadhaarCard upload failed');
                }
            }


            $insert_arr = [
                'iRoleId' => $roleId,
                'vFullName' => $fullName,
                'vEmailId' => $email,
                'vPhoneCode' => $phoneCode,
                'vPhoneNumber' => $phoneNumber,
                'iTrackingDeviceId' => $deviceId,
                'iAddedBy' => $added_id,
                'iAdminId' => ($user_role_code == 'main_contractor') ? $added_id : $admin_id,
                'vProfileImage' => $profileImage,
                'eStatus' => $status
            ];

            $user_data = [
                'vAadharNumber' => $aadharNumber,
                'dtDateOfBirth' => DateTime::createFromFormat('d/m/Y', $dob)->format('Y-m-d'),
                'eGender' => $gender,
                'eBloodGroup' => $bloodGroup,
                'tAddress' => $address,
                'iCountry' => $country,
                'iState' => $state,
                'iCity' => $city,
                'iAddedBy' => $added_id,
                'vAadharImage' => $aadharImage,
                'iSubContractorId' => $subcontractorId,
                'tFaceFeature' => $face_feature
            ];

            if ($roleCode == 'supervisor') {
                $password = $this->general->generatePassword();
                $insert_arr['vPassword'] = md5($password);
            }

            $userId = $this->adduser_model->insert('user_master', $insert_arr);
            $this->general->activity_log("ADD", "USER", $userId, '', $insert_arr);

            if (!empty($userId)) {
                $user_data['iUserId'] = $userId;
                $this->adduser_model->insert('user_details', $user_data);

                if ($roleCode == 'supervisor') {
                    $emailData = [
                        'email' => $email,
                        'Email' => $email,
                        'Link' => base_url(),
                        'vName' => $fullName,
                        'Password' => $password,
                        'iReceiverId' => $userId,
                        'iEntityId' => $userId,
                        'vEntityType' => 'supervisor',
                        'email_template' => 'SUPERVISOR_LOGIN'
                    ];

                    $this->general->curlCall($emailData);
                }


                $resuserId = $userId;
                if (!empty($jobsite_id)) {
                    $jobsite_batch_update_arr = [];
                    $userId = explode(',', $userId);
                    if ($roleCode == 'supervisor') {
                        $jobsite_users = $this->adduser_model->get_jobsites_supervisor($jobsite_id);
                        foreach ($jobsite_users as $value) {
                            $vSupervisor = !empty($value['vSupervisor']) ? explode(',', $value['vSupervisor']) : [];
                            if (!empty($vSupervisor)) {
                                $jobsite_batch_update_arr[] = [
                                    'iJobsiteId' => $value['iJobsiteId'],
                                    'vSupervisor' => implode(',', array_unique(array_merge($userId, $vSupervisor)))
                                ];
                            } else {
                                $jobsite_batch_update_arr[] = [
                                    'iJobsiteId' => $value['iJobsiteId'],
                                    'vSupervisor' => implode(',', $userId)
                                ];
                            }
                        }
                    } else {
                        $jobsite_users = $this->adduser_model->get_jobsites_worker($jobsite_id);
                        foreach ($jobsite_users as $value) {
                            $vWorker = !empty($value['vWorker']) ? explode(',', $value['vWorker']) : [];
                            if (!empty($vWorker)) {
                                $jobsite_batch_update_arr[] = [
                                    'iJobsiteId' => $value['iJobsiteId'],
                                    'vWorker' => implode(',', array_unique(array_merge($userId, $vWorker)))
                                ];
                            } else {
                                $jobsite_batch_update_arr[] = [
                                    'iJobsiteId' => $value['iJobsiteId'],
                                    'vWorker' => implode(',', $userId)
                                ];
                            }
                        }
                    }
                    if (!empty($jobsite_batch_update_arr)) {
                        $this->adduser_model->update_jobsite_users_batch($jobsite_batch_update_arr);
                    }
                }
            } else {
                throw new Exception('User not inserted');
            }

            $response = [
                'status' => 'success',
                'message' => ($roleCode == 'worker') ? 'Worker added successfully' : 'Supervisor added successfully',
                'user_id' => (string)$resuserId,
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
    public function validateInput($user_id, $fullName, $email, $phoneCode, $phoneNumber, $aadharNumber, $bloodGroup, $status, $dob)
    {
        if (empty($user_id)) {
            throw new Exception('Token is not valid');
        }

        $userExists = $this->adduser_model->check_user($user_id);
        if (!$userExists) {
            throw new Exception('User not found');
        }

        if (empty($fullName) || empty($phoneCode) || empty($phoneNumber) || empty($aadharNumber) || empty($status) || empty($dob)) {
            throw new Exception('All fields are required');
        }

        if (!empty($email)) {
            $emailExists = $this->adduser_model->check_email($email);
            if ($emailExists > 0) {
                throw new Exception('Email already exists');
            }
        }

        if (!preg_match('/^[0-9]{10}$/', $phoneNumber)) {
            throw new Exception('Invalid phone number format.');
        }

        $phoneNumberExists = $this->adduser_model->check_phone_number($phoneNumber);
        if ($phoneNumberExists > 0) {
            throw new Exception('Phone number already exists');
        }

        if (!empty($bloodGroup)) {
            $validBloodGroups = $this->config->item('BLOOD_GROUP');
            if (!in_array($bloodGroup, $validBloodGroups)) {
                throw new Exception('Invalid blood group');
            }
        }

        $age = get_age(db_date($dob));
        if ($age < 18) {
            throw new Exception('User must be at least 18 years old');
        }
    }
}
