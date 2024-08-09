<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Jobsite extends MX_Controller
{
    private $params_arr = [];
    private $module = '';
    private $list_config = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('jobsite_model');
        $this->_request_params();
        $this->module = 'jobsite_management';
        $this->list_config = $this->jobsite_model->get_list_config();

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
            'title' => "Jobsite",
            'module' => $this->module,
            'page' => "jobsite/list_jobsite",
            'list_config' => $this->list_config
        ];
        echo Modules::run('template/layout', $data);
    }

    /* 
		To fetch the data for listing
	*/
    public function getAjaxData()
    {
        $list = $this->jobsite_model->get_datatables($this->params_arr);
        $data = $this->formatDataTableData($list);

        $output = [
            "draw" => $this->params_arr['draw'],
            "recordsTotal" => $this->jobsite_model->count_all(),
            "recordsFiltered" => $this->jobsite_model->count_filtered($this->params_arr),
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
        $role_code = $this->session->userdata('vRoleCode');

        foreach ($list as $jobsite) {
            $no++;

            if ($role_code == 'admin' || $role_code == 'main_contractor') {
                $edit_url = base_url('jobsite_management/jobsite/add/') . $this->general->encrypt($jobsite->iJobsiteId);
                $action = '<a href="' . $edit_url . '" title="Edit" class="text-primary mr-3 fs-15"><i class="icon-pencil"></i></a>';
            } else {
                $view_url = base_url('jobsite_management/jobsite/view/') . $this->general->encrypt($jobsite->iJobsiteId);
                $action = '<a href="' . $view_url . '" title="View" class="text-primary mr-3 fs-15"><i class="icon-eye"></i></a>';
            }

            $users_url = base_url('jobsite_management/jobsite/getUsersPopup/') . $this->general->encrypt($jobsite->iJobsiteId); 

            $users_popup = '';
            if (!empty($jobsite->iJobsiteId)) {
				$users_popup = '<span class="btn btn-primary" onclick="openFancyBox(\'' . $users_url . '\', \'50%\', \'600px\')"  data-id="' . $this->general->encrypt($jobsite->iJobsiteId) . '" title="View Users">View Users</button>';
			}

            $row = [
                'serial' => $no,
                'vJobsiteCode' => $jobsite->vJobsiteCode,
                'vJobSiteName' => $jobsite->vJobSiteName,
                'vJobName' => $jobsite->vJobName,
                'users' => $users_popup,
                'eStatus' => ucfirst($jobsite->eStatus),
                'action' => $action
            ];
            $data[] = $row;
        }

        return $data;
    }

    /* 
		To export the csv file
	*/
    public function exportData()
    {
        ob_start();
        $list = $this->jobsite_model->get_datatables($this->params_arr);
        $data = $this->formatExportData($list);
        $csvContent = $this->generateCSV($data);

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="jobsite_' . time() . '.csv"');
        echo $csvContent;
        exit();
    }

    /* 
		To format the export data
	*/
    private function formatExportData($list)
    {
        $data = [];
        foreach ($list as $jobsite) {
            $row = [
                'Code' => $jobsite->vJobsiteCode,
                'Job Name' => $jobsite->vJobName,
                'Status' => ucfirst($jobsite->eStatus),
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
        fputcsv($output, ['Code', 'Job Name', 'Status']);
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
        $title = 'Add Jobsite';
        $btn_label = 'Add';
        $id = $this->general->decrypt($id);

        if (!empty($id)) {
            $title = 'Edit Jobsite';
            $btn_label = 'Update';
            $list = $this->jobsite_model->get_data($id);
        }
        $data = [
            'data' => !empty($list) ? $list : [],
            'btn_label' => $btn_label,
            'title' => $title,
            'module' => $this->module,
            'page' => "jobsite/add_jobsite"
        ];
        echo Modules::run('template/layout', $data);
    }

    //Used this function to add and update data
    public function add_action()
    {

        $data_arr = [
            'vJobSiteName'      => isset($this->params_arr['vJobSiteName']) ? $this->params_arr['vJobSiteName'] : '',
            'tJobAddress'   => isset($this->params_arr['tJobAddress']) ? $this->params_arr['tJobAddress'] : '',
            'vContact'      => isset($this->params_arr['vContact']) ? $this->params_arr['vContact'] : '',
            'vSubContractor'  => !empty($this->params_arr['vSubContractor']) ? implode(',', $this->params_arr['vSubContractor']) : '',
            'vSupervisor'  => !empty($this->params_arr['vSupervisorData']) ?  $this->params_arr['vSupervisorData'] : '',
            'vWorker'       => !empty($this->params_arr['vWorkerData']) ?  $this->params_arr['vWorkerData'] : '',
            'vJobsiteCode'  => isset($this->params_arr['vJobsiteCode']) ? $this->params_arr['vJobsiteCode'] : '',
            'iJobStatusId'  => isset($this->params_arr['iJobStatusId']) ? $this->params_arr['iJobStatusId'] : '',
            'eStatus'       => isset($this->params_arr['eStatus']) ? $this->params_arr['eStatus'] : '',
            'vPhoneCode'    => isset($this->params_arr['vPhoneCode']) ? $this->params_arr['vPhoneCode'] : '',
            'iAddedBy'      => isset($this->params_arr['iAddedBy']) ? $this->params_arr['iAddedBy'] : '',
            'iAdminId'      => isset($this->params_arr['iAdminId']) ? $this->params_arr['iAdminId'] : '',
            'iLocationId'      => isset($this->params_arr['iLocationId']) ? $this->params_arr['iLocationId'] : '',
        ];

        $response = [];
        $message = '';
        try {
		$this->params_arr['iJobsiteId'] = $this->general->decrypt($this->params_arr['iJobsiteId']);
            if (!empty($this->params_arr['iJobsiteId']) && $this->params_arr['iJobsiteId'] != 0) {
                $where = ['iJobsiteId' => $this->params_arr['iJobsiteId']];
                $data_arr['iModifiedBy'] = $this->params_arr['iAddedBy'];
                $data_arr['dtModifiedDate'] = date("Y-m-d H:i:s");
                unset($this->params_arr['iAddedBy']);
                unset($this->params_arr['iJobsiteId']);
                $this->jobsite_model->update($data_arr, $where);
                $message = 'Jobsite updated successfully';
            } else {
                unset($this->params_arr['iJobsiteId']);
                $data_arr['dtAddedDate'] = date("Y-m-d H:i:s");
                $this->jobsite_model->add($data_arr);
                $message = 'Jobsite added successfully';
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
        echo json_encode($response);
        exit;
    }

    // To get supervisor list 
    public function get_supervisor()
    {
        $supervisorid = explode(',', $this->params_arr['supervisor_id']);
        $list = $this->jobsite_model->get_supervisor($this->params_arr);
        $formattedList = array_map(function ($item) use ($supervisorid) {
            // $selected = in_array($item['iUserId'], $supervisorid);
            return ['id' => $item['iUserId'], 'text' => $item['vFullName'], 'selected' => true];
        }, $list);

        header('Content-Type: application/json');
        echo json_encode($formattedList);
        exit;
    }

    // To get Worker list
    public function get_worker()
    {
        $workerid = explode(',', $this->params_arr['worker_id']);
        $list = $this->jobsite_model->get_worker($this->params_arr);
        $formattedList = array_map(function ($item) use ($workerid) {
            // $selected = in_array($item['iUserId'], $workerid);
            return ['id' => $item['iUserId'], 'text' => $item['vFullName'], 'selected' => true];
        }, $list);

        header('Content-Type: application/json');
        echo json_encode($formattedList);
        exit;
    }

    // This function check jobsite code existence in database
    public function jobsiteCode_check($id)
    {
        $jobsitecodeExists = $this->jobsite_model->jobsiteCode_check($this->params_arr, $this->general->decrypt($id));
        if ($jobsitecodeExists > 0) {
            echo json_encode(false);
        } else {
            echo json_encode(true);
        }
    }

    // To get job status 
    public function getjobstatus($iJobStatusId)
    {
        $list = $this->jobsite_model->getjobstatus($this->params_arr);
        $formattedList = array_map(function ($item) use ($iJobStatusId) {
            $selected = ($iJobStatusId == $item['iJobStatusId']);

            return ['id' => $item['iJobStatusId'], 'text' => $item['vJobName'], 'selected' => $selected];
        }, $list);

        header('Content-Type: application/json');
        echo json_encode($formattedList);
        exit;
    }

     // To get location 
     public function getlocation($iLocationId)
     {
         $list = $this->jobsite_model->getlocation($this->params_arr);
         $formattedList = array_map(function ($item) use ($iLocationId) {
             $selected = ($iLocationId == $item['iLocationId']);
 
             return ['id' => $item['iLocationId'], 'text' => $item['vLocationName'], 'selected' => $selected];
         }, $list);
 
         header('Content-Type: application/json');
         echo json_encode($formattedList);
         exit;
     }
    // Retrieves the list of subcontractors and formats it for JSON response.
    public function get_subcontractor()
    {
        $subcontractorids = explode(',', $this->params_arr['subcontractor_id']);
        $list = $this->jobsite_model->get_sub_contractor($this->params_arr);
        $formattedList = array_map(function ($item) use ($subcontractorids) {
            $selected = in_array($item['iUserId'], $subcontractorids);
            return ['id' => $item['iUserId'], 'text' => $item['vVendorName'], 'selected' => $selected];
        }, $list);

        header('Content-Type: application/json');
        echo json_encode($formattedList);
        exit;
    }
    // Displays the jobsite view page with details.
    public function view($id = '')
    {
        $btn_label = 'Submit';
        $title = 'Jobsite';
        $list = $this->jobsite_model->get_data($this->general->decrypt($id));
        $data = [
            'data' => !empty($list) ? $list : [],
            'title' => $title,
            'btn_label' => $btn_label,
            'module' => $this->module,
            'page' => "jobsite/view_jobsite"
        ];
        echo Modules::run('template/layout', $data);
    }

    // Retrieves and displays the user details popup for a jobsite.
    public function getUsersPopup($iJobsiteId)
	{
        $popupData = $this->jobsite_model->get_worker_and_supervisor($this->general->decrypt($iJobsiteId));
		$data = [
			'popupData' => !empty($popupData) ? $popupData : [],
			'title' => "User Details",
			'module' => $this->module,
			'iframe' => isset($this->params_arr['iframe']) ? $this->params_arr['iframe'] : false,
			'page' => "jobsite/view_jobsite_users"
		];
		echo Modules::run('template/layout', $data);
	}
  
}
