<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Users extends MX_Controller
{
    private $params_arr = [];
    private $module = '';
    private $list_config = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('users_model');
        $this->_request_params();
        $this->module = 'user_management';
        $this->list_config = $this->users_model->get_list_config();

        $this->permission->check_label($this->router->class)->redirect();
        if (!$this->session->userdata('isLogIn'))
            redirect('login');
    }

    public function _request_params()
    {
        $this->params_arr = array_merge($this->input->get(NULL, TRUE) ?? [], $this->input->post(NULL, TRUE) ?? []);
    }

    /*
		To display the list page
	 */
    public function index()
    {
        $data = [
            'title'         => "Users",
            'module'        => $this->module,
            'page'          => "users/list_users",
            'list_config'   => $this->list_config
        ];
        echo Modules::run('template/layout', $data);
    }

    /*
		To fetch the data for listing
	*/
    public function getAjaxData()
    {
        $list = $this->users_model->get_datatables($this->params_arr);
        $data = $this->formatDataTableData($list);
        $output = [
            "draw" => $this->params_arr['draw'],
            "recordsTotal" => $this->users_model->count_all($this->params_arr),
            "recordsFiltered" => $this->users_model->count_filtered($this->params_arr),
            "data" => $data,
        ];
        echo json_encode($output);
    }

    /*
		Convert the raw data in to required format needed in listing view
	*/
    private function formatDataTableData($list)
    {
        $data = [];
        $no = $this->params_arr['start'] ?? 0;
        $i = 1;
        $roleCode = $this->session->userdata('vRoleCode');

        foreach ($list as $users) {
            $no++;
            if ($roleCode == 'sub_contractor') {
                $action = '';
            } else {
                $edit_url = base_url('user_management/users/add_user/') . $this->general->encrypt($users->iUserId);
                $log_url = base_url('user_management/users/add_user/') . $this->general->encrypt($users->iUserId);

                // $action = '<a href="' . $edit_url . '" title="Edit" class="text-primary fs-15 mr-3"><i class="icon-pencil"></i></a> <span class="text-danger fs-15 delete_users" data-id="' . $users->iUserId . '" title="Delete"><i class="icon-trash"></i></span>';
                $action = '<a href="' . $edit_url . '" title="Edit" class="text-primary fs-15 mr-3"><i class="icon-pencil"></i></a> <span class="text-primary mr-3" onclick="go_to_location(this)" data-id="1" data-href="' . $log_url . '"title="View log" ><i class="icon-book-open"></i></span>';
            }

            $row = [
                'checkbox' => '<input type="checkbox" class="bulk-checkbox" value="' . $users->iUserId . '">',
                'serial' => $no,
                'vFullName' => fill_empty(ucfirst($users->vFullName)),
                'vPhoneNumber' => formatPhoneNumber($users->vPhoneNumber),
                'vEmailId' => fill_empty($users->vEmailId),
                'vRoleName' => $users->vRoleName,
                // 'vDeviceSerial' => $users->vDeviceSerial,
                // 'vBatteryPercentage' => isset($users->vBatteryPercentage) ? $users->vBatteryPercentage . "%" : '',
                'eStatus' => ucfirst($users->eStatus),
                'action' => $action
            ];
            $data[] = $row;
            $i++;
        }
        return $data;
    }

    /*
		To export the csv file
	*/
    public function exportData()
    {
        ob_start();
        $list = $this->users_model->get_datatables($this->params_arr);
        $data = $this->formatExportData($list);
        $csvContent = $this->generateCSV($data);

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="users_' . time() . '.csv"');
        echo $csvContent;
        exit();
    }

    /* 
		To format the export data
	*/
    private function formatExportData($list)
    {
        $data = [];
        foreach ($list as $users) {
            $row = [
                'vFullName' => fill_empty(ucfirst($users->vFullName)),
                'vPhoneNumber' => formatPhoneNumber($users->vPhoneNumber),
                'vEmailId' => fill_empty($users->vEmailId),
                'vRoleName' => $users->vRoleName,
                'vDeviceSerial' => $users->vDeviceSerial,
                // 'vBatteryPercentage' => isset($users->vBatteryPercentage) ? $users->vBatteryPercentage . "%" : '',
                'eStatus' => ucfirst($users->eStatus),
            ];
            $data[] = $row;
        }
        return $data;
    }

    /* 
		To insert the formated data into CSV with headings
	*/
    private function generateCSV($data)
    {
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Full Name', 'Phone Number', 'Email', 'Role', 'Device Serial', 'Battery Percentage', 'Status']);
        foreach ($data as $row) {
            fputcsv($output, $row);
        }
        fclose($output);
    }

    /* 
		To display the add/update form
	*/
    public function add($id = '')
    {
        if (!empty($id)) {
            $list = $this->users_model->get_data($this->general->decrypt($id));
        }
        $data = [
            'data' => !empty($list) ? $list : [],
            'btn_label' => !empty($id) ? "Update" : "Add",
            'title' => !empty($id) ? "Edit users" : "Add users",
            'page' => "users/add_users",
            'module' => $this->module,
        ];

        echo Modules::run('template/layout_blank', $data);
    }

    public function add_user($id = '')
    {
        $data = [
            'id' =>  isset($id) ? $id : '',
            'data' => !empty($list) ? $list : [],
            'title' => isset($id) && $id == 0 ? 'Add users' : 'Edit users',
            'page' => "users/users_tabs",
            'module' => $this->module,
        ];

        echo Modules::run('template/layout', $data);
    }

    /* 
		To perform the add/update operation
	*/
    public function add_action()
    {

        $response = $emailData = [];
        $message = $usersId = '';

        $user_arr = [
            'iRoleId' => isset($this->params_arr['iRoleId']) ? $this->general->get_role_id($this->params_arr['iRoleId']) : '',
            'vFullName' => isset($this->params_arr['vFullName']) ? $this->params_arr['vFullName'] : '',
            'vPhoneCode' => isset($this->params_arr['vPhoneCode']) ? $this->params_arr['vPhoneCode'] : '',
            'vPhoneNumber' => isset($this->params_arr['vPhoneNumber']) ? $this->params_arr['vPhoneNumber'] : '',
            'iTrackingDeviceId' => !empty($this->params_arr['iTrackingDeviceId']) ? $this->params_arr['iTrackingDeviceId'] : "0",
            'eStatus' => isset($this->params_arr['eStatus']) ? $this->params_arr['eStatus'] : '',
            'iAdminId' => isset($this->params_arr['iAdminId']) ? $this->params_arr['iAdminId'] : '',
            'iAddedBy' => isset($this->params_arr['iAddedBy']) ? $this->params_arr['iAddedBy'] : '',
        ];

        $user_data = [
            'vAadharNumber' => isset($this->params_arr['vAadharNumber']) ? $this->general->encrypt($this->params_arr['vAadharNumber']) : '',
            'dtDateOfBirth' => isset($this->params_arr['dtDateOfBirth']) ? $this->params_arr['dtDateOfBirth'] : '',
            'eGender' => isset($this->params_arr['eGender']) ? $this->params_arr['eGender'] : '',
            'iCountry' => !empty($this->params_arr['iCountry']) ? $this->params_arr['iCountry'] : '0',
            'eBloodGroup' => isset($this->params_arr['eBloodGroup']) ? $this->params_arr['eBloodGroup'] : '',
            'iState' => !empty($this->params_arr['iState']) ? $this->params_arr['iState'] : '0',
            'iCity' => !empty($this->params_arr['iCity']) ? $this->params_arr['iCity'] : '0',
            'tAddress' => isset($this->params_arr['tAddress']) ? $this->params_arr['tAddress'] : '',
            'iSubContractorId' => isset($this->params_arr['iSubContractorId']) ? $this->params_arr['iSubContractorId'] : '',
            'iAddedBy' => isset($this->params_arr['iAddedBy']) ? $this->params_arr['iAddedBy'] : '',
        ];

        try {

            $vProfileImage = !empty($_FILES) ? $_FILES['vProfileImage'] : '';
            if (!empty($vProfileImage) && $vProfileImage['error'] == UPLOAD_ERR_OK) {
                $uploadPath = $this->config->item('UPLOAD_PATH') . 'users/';
                $inputName = 'vProfileImage';
                $imageFileName = upload_image($inputName, $uploadPath);

                if ($imageFileName !== false) {
                    $user_arr['vProfileImage'] = $imageFileName;
                } else {
                    throw new Exception('Profile image upload failed');
                }
            }

            $vAadharImage = !empty($_FILES) ? $_FILES['vAadharImage'] : '';
            if (!empty($vAadharImage) && $vAadharImage['error'] == UPLOAD_ERR_OK) {
                $uploadPath = $this->config->item('UPLOAD_PATH') . 'aadhaar_card/';
                $inputName = 'vAadharImage';
                $imageFileName = upload_image($inputName, $uploadPath);

                if ($imageFileName !== false) {
                    $user_data['vAadharImage'] = $imageFileName;
                } else {
                    throw new Exception('Aadhar image upload failed');
                }
            }
            $this->params_arr['iUserId'] = $this->general->decrypt($this->params_arr['iUserId']);
            $usersId = $this->params_arr['iUserId'];
            if (!empty($this->params_arr['iUserId']) && $this->params_arr['iUserId'] != 0) {
                $where = ['iUserId' => $this->params_arr['iUserId']];

                $oldData = $this->users_model->get_user_data($this->params_arr['iUserId']);
                $this->general->activity_log("UPDATE", "USER", $this->params_arr['iUserId'], $oldData, $user_arr);

                $oldDetailData = $this->users_model->get_user_detail_data($this->params_arr['iUserId']);
                $this->general->activity_log("UPDATE", "USER", $this->params_arr['iUserId'], $oldDetailData, $user_data);

                unset($this->params_arr['iUserId']);
                unset($user_data['iAddedBy']);

                $user_data['iModifiedBy'] = $user_arr['iModifiedBy'] = $this->params_arr['iAddedBy'];
                $user_data['dtModifiedDate'] = $user_arr['dtModifiedDate'] = date("Y-m-d H:i:s");
                unset($this->params_arr['iAddedBy']);

                $this->users_model->update($user_arr, $where);
                $this->users_model->update_data($user_data, $where);

                $message = 'User updated successfully';
            } else {
                unset($this->params_arr['iUserId']);

                $this->params_arr['dtAddedDate'] = date("Y-m-d H:i:s");
                $password = $this->general->generatePassword();
                $user_arr['vPassword'] = md5($password);
                $user_arr['vEmailId'] = isset($this->params_arr['vEmailId']) ? $this->params_arr['vEmailId'] : '';
                $usersId = $this->users_model->add($user_arr);
                $this->general->activity_log("ADD", "USER", $usersId, '', $user_arr);

                $user_data['iUserId'] = $usersId;
                $this->users_model->add_data($user_data);
                $message = 'User added successfully';

                if ($this->params_arr['iRoleId'] == 'supervisor') {
                    $emailData = [
                        'email' => $this->params_arr['vEmailId'],
                        'Email' => $this->params_arr['vEmailId'],
                        'Link' => base_url(),
                        'vName' => $this->params_arr['vFullName'],
                        'Password' => $password,
                        'iReceiverId' => $usersId,
                        'iEntityId' => $usersId,
                        'vEntityType' => 'users',
                        'email_template' => 'SUPERVISOR_LOGIN'
                    ];
                    $this->general->curlCall($emailData);
                }
            }
 
            $jobsiteId = isset($this->params_arr['iJobsiteId']) ? implode(',', $this->params_arr['iJobsiteId']) : '';

            if (!empty($jobsiteId)) {
                $vRoleCode =  isset($this->params_arr['iRoleId']) ? $this->params_arr['iRoleId'] : '';
                $newData = array('iJobsiteId' => $jobsiteId, 'iModifiedBy' => $this->session->userdata('iUserId'));
                $oldData = $this->users_model->get_user_jobsite($usersId);
                $oldData = !empty($oldData) ? $oldData : ['iJobsiteId' => '---'];
                // /* code to remove jobsite from user start*/
                $is_user_in_jobsite = $this->users_model->get_user_jobsite($usersId);
                if (!empty($is_user_in_jobsite)) {
                    $is_user_in_jobsite = explode(',', $is_user_in_jobsite['iJobsiteId']);
                    $data = $this->users_model->get_worker_supervisor($is_user_in_jobsite);

                    // Initialize the update batch data array
                    $update_batch_data = [];

                    // Loop through each element of $data
                    foreach ($data as $siteData) {
                        $update_data = [];

                        // Update vWorker if user ID is found in it
                        if (isset($siteData['vWorker'])) {
                            $vWorkerArray = explode(',', $siteData['vWorker']);
                            $key = array_search($usersId, $vWorkerArray);
                            if ($key !== false) {
                                unset($vWorkerArray[$key]);
                                $update_data['vWorker'] = implode(',', $vWorkerArray);
                            }
                        }

                        // Update vSupervisor if user ID is found in it
                        if (isset($siteData['vSupervisor'])) {
                            $vSupervisorArray = explode(',', $siteData['vSupervisor']);
                            $key = array_search($usersId, $vSupervisorArray);
                            if ($key !== false) {
                                unset($vSupervisorArray[$key]);
                                $update_data['vSupervisor'] = implode(',', $vSupervisorArray);
                            }
                        }

                        // Add the update data to the batch data array
                        if (!empty($update_data)) {
                            $update_batch_data[] = array_merge(['iJobsiteId' => $siteData['iJobsiteId']], $update_data);
                        }
                    }

                    // Perform the batch update if any update data is available
                    if (!empty($update_batch_data)) {
                        $this->users_model->update_jobsite_users_batch($update_batch_data);
                    }
                }
                // /* code to remove jobsite from user end*/

                $jobsite_batch_update_arr = [];
                $usersId = explode(',', $usersId);
                if ($vRoleCode == 'supervisor') {
                    $jobsite_users = $this->users_model->get_jobsites_supervisor($jobsiteId);
                    foreach ($jobsite_users as $value) {
                        $vSupervisor = !empty($value['vSupervisor']) ? explode(',', $value['vSupervisor']) : [];
                        if (!empty($vSupervisor)) {
                            $jobsite_batch_update_arr[] = [
                                'iJobsiteId' => $value['iJobsiteId'],
                                'vSupervisor' => implode(',', array_unique(array_merge($usersId, $vSupervisor)))
                            ];
                        } else {
                            $jobsite_batch_update_arr[] = [
                                'iJobsiteId' => $value['iJobsiteId'],
                                'vSupervisor' => implode(',', $usersId)
                            ];
                        }
                    }

                    /* need to add remove jobsites from this user */
                    $jobsites = $this->users_model->get_jobsites_by_supervisor(implode(',', $usersId));
                    $jobsites = array_combine(array_column($jobsites, 'iJobsiteId'), $jobsites);
                    foreach ($jobsites as $key => $value) {
                        if (in_array($key, explode(",", $jobsiteId))) {
                            unset($jobsites[$key]);
                        }
                    }
                    if (!empty($jobsites)) {
                        foreach ($jobsites as $value) {
                            $vSupervisor = array_flip(explode(",", $value['vSupervisor']));
                            unset($vSupervisor[implode(',', $usersId)]);
                            $vSupervisor  = implode(",", array_flip($vSupervisor));


                            $jobsite_batch_update_arr[] = [
                                'iJobsiteId' => $value['iJobsiteId'],
                                'vSupervisor' => $vSupervisor,
                            ];
                        }
                    }
                } else {
                    $jobsite_users = $this->users_model->get_jobsites_worker($jobsiteId);
                    foreach ($jobsite_users as $value) {
                        $vWorker = !empty($value['vWorker']) ? explode(',', $value['vWorker']) : [];
                        if (!empty($vWorker)) {
                            $jobsite_batch_update_arr[] = [
                                'iJobsiteId' => $value['iJobsiteId'],
                                'vWorker' => implode(',', array_unique(array_merge($usersId, $vWorker)))
                            ];
                        } else {
                            $jobsite_batch_update_arr[] = [
                                'iJobsiteId' => $value['iJobsiteId'],
                                'vWorker' => implode(',', $usersId)
                            ];
                        }
                    }


                    /* need to add remove jobsites from this user */
                    $jobsites = $this->users_model->get_jobsites_by_worker(implode(',', $usersId));
                    $jobsites = array_combine(array_column($jobsites, 'iJobsiteId'), $jobsites);
                    foreach ($jobsites as $key => $value) {
                        if (in_array($key, explode(",", $jobsiteId))) {
                            unset($jobsites[$key]);
                        }
                    }

                    if (!empty($jobsites)) {
                        foreach ($jobsites as $value) {
                            $vWorker = array_flip(explode(",", $value['vWorker']));
                            unset($vWorker[implode(',', $usersId)]);
                            $vWorker  = implode(",", array_flip($vWorker));


                            $jobsite_batch_update_arr[] = [
                                'iJobsiteId' => $value['iJobsiteId'],
                                'vWorker' => $vWorker
                            ];
                        }
                    }
                }
                $this->general->activity_log("UPDATE", "USERS", $usersId[0], $oldData, $newData);    
                if (!empty($jobsite_batch_update_arr)) {
                    $this->users_model->update_jobsite_users_batch($jobsite_batch_update_arr);
                }
            }

            $response = [
                'status' => 'success',
                'message' => $message
            ];
        } catch (Exception $e) {
            $response = [
                'status' => 'fail',
                'message' => $e->getMessage()
            ];
        }

        // Output JSON response
        echo json_encode($response);
        exit;
    }

    // Retrieves device name based on device ID and returns it as JSON.
    public function get_devicename($iDeviceId)
    {
        $list = $this->users_model->get_devicename($this->params_arr, $iDeviceId);
        $formattedList = array_map(function ($item) use ($iDeviceId) {
            $selected = ($iDeviceId == $item['iDeviceId']);
            return ['id' => $item['iDeviceId'], 'text' => $item['vDeviceSerial'], 'selected' => $selected];
        }, $list);

        header('Content-Type: application/json');
        echo json_encode($formattedList);
        exit;
    }

    // Checks if a mobile number exists.
    public function mobile_check($id)
    {
        $this->params_arr['vPhoneNumber'] = str_replace('-', '', $this->params_arr['vPhoneNumber']);
        $emailExists = $this->users_model->mobile_check($this->params_arr, $this->general->decrypt($id));
        if ($emailExists > 0) {
            echo json_encode(false);
        } else {
            echo json_encode(true);
        }
    }

    // Checks if an email exists.
    public function email_check($id)
    {
        $emailExists = $this->users_model->email_check($this->params_arr, $this->general->decrypt($id));
        if ($emailExists > 0) {
            echo json_encode(false);
        } else {
            echo json_encode(true);
        }
        exit;
    }

    // Retrieves blood groups and returns them as JSON.
    public function get_bloodGroup($eBloodGroup = '')
    {
        $eBloodGroup = urldecode($eBloodGroup);
        $bloodgroup = $this->config->item('BLOOD_GROUP');
        $formattedList = array_map(function ($item) use ($eBloodGroup) {
            $selected = ($eBloodGroup == $item);
            return ['id' => $item, 'text' => ucfirst($item), 'selected' => $selected];
        }, $bloodgroup);

        header('Content-Type: application/json');
        echo json_encode($formattedList);
        exit;
    }

    // Retrieves countries and returns them as JSON.
    public function get_country($iCountryId)
    {
        $list = $this->users_model->get_country($this->params_arr);
        $formattedList = array_map(function ($item) use ($iCountryId) {
            $selected = ($iCountryId == $item['iCountryId']);
            return ['id' => $item['iCountryId'], 'text' => $item['vCountry'], 'selected' => $selected];
        }, $list);

        header('Content-Type: application/json');
        echo json_encode($formattedList);
        exit;
    }

    // Retrieves states based on country ID and returns them as JSON.
    public function get_state($iCountryId, $iStateId)
    {
        $list = $this->users_model->get_state($iCountryId, $this->params_arr);
        $formattedList = array_map(function ($item) use ($iStateId) {
            $selected = ($iStateId == $item['iStateId']);
            return ['id' => $item['iStateId'], 'text' => $item['vState'], 'selected' => $selected];
        }, $list);

        usort($formattedList, function ($a, $b) {
            return strcmp($a['text'], $b['text']);
        });

        header('Content-Type: application/json');
        echo json_encode($formattedList);
        exit;
    }

    // Retrieves cities based on state ID and returns them as JSON.
    public function get_city($state_id, $iCityId)
    {
        $list = $this->users_model->get_city($state_id, $this->params_arr);
        $formattedList = array_map(function ($item) use ($iCityId) {
            $selected = ($iCityId == $item['iCityId']);
            return ['id' => $item['iCityId'], 'text' => $item['vCity'], 'selected' => $selected];
        }, $list);

        usort($formattedList, function ($a, $b) {
            return strcmp($a['text'], $b['text']);
        });

        header('Content-Type: application/json');
        echo json_encode($formattedList);
        exit;
    }

    // Retrieves role names and returns them as JSON.
    public function get_role_name($vRoleCode = '')
    {
        $list = $this->users_model->get_role_name($this->params_arr);
        $formattedList = array_map(function ($item) use ($vRoleCode) {
            $selected = ($vRoleCode == $item['vRoleCode']);
            return ['id' => $item['vRoleCode'], 'text' => $item['vRoleName'], 'selected' => $selected];
        }, $list);

        header('Content-Type: application/json');
        echo json_encode($formattedList);
        exit;
    }

    // Retrieves subcontractors and returns them as JSON.
    public function get_subcontractor($iSubContractorId)
    {
        $list = $this->users_model->get_sub_contractor($this->params_arr);
        $formattedList = array_map(function ($item) use ($iSubContractorId) {
            $selected = $item['iUserId'] == $iSubContractorId;
            return ['id' => $item['iUserId'], 'text' => $item['vVendorName'], 'selected' => $selected];
        }, $list);

        header('Content-Type: application/json');
        echo json_encode($formattedList);
        exit;
    }

    // Retrieves jobsites based on subcontractor ID and returns them as JSON.
    public function get_jobsite($subcontractor_id)
    {
        $jobsiteId = explode(',', $this->params_arr['jobsite_id']);
        $list = $this->users_model->get_jobsite_subcontractorwise($subcontractor_id);

        $formattedList = array_map(function ($item) use ($jobsiteId) {
            $selected = in_array($item['iJobsiteId'], $jobsiteId);
            return ['id' => $item['iJobsiteId'], 'text' => $item['vJobSiteName'], 'selected' => true];
        }, $list);

        header('Content-Type: application/json');
        echo json_encode($formattedList);
        exit;
    }

    //  Updates status for multiple records.
    public function bulk_update_status()
    {
        $selectedIds = $this->params_arr['selectedIds'];
        $status = $this->params_arr['status'];
        $ret_data = $this->users_model->bulk_update_status($status, $selectedIds);
        echo json_encode(['success' => 1, 'message' => 'Status updated successfully']);
        exit;
    }
}
