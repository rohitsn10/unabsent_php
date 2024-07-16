<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Area extends MX_Controller
{
    private $params_arr = [];
    private $module = '';
    private $list_config = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('area_model');
        $this->_request_params();
        $this->module = 'area_management';
        $this->list_config = $this->area_model->get_list_config();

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
            'title' => "Area",
            'module' => $this->module,
            'page' => "area/list_area",
            'list_config' => $this->list_config
        ];
        echo Modules::run('template/layout', $data);
    }

    /* 
		To fetch the data for listing
	*/
    public function getAjaxData()
    {
        $list = $this->area_model->get_datatables($this->params_arr);
        $data = $this->formatDataTableData($list);

        $output = [
            "draw" => $this->params_arr['draw'],
            "recordsTotal" => $this->area_model->count_all(),
            "recordsFiltered" => $this->area_model->count_filtered($this->params_arr),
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

        foreach ($list as $area) {
            $no++;

            $edit_url = base_url('area_management/area/add/') . $this->general->encrypt($area->iAreaId);
            $action = '<a href="' . $edit_url . '" title="Edit" class="text-primary mr-3 fs-15"><i class="icon-pencil"></i></a>';
            $row = [
                'checkbox' => '<input type="checkbox" class="bulk-checkbox" value="' . $area->iAreaId . '">',
                'serial' => $no,
                'vAreaName' => $area->vAreaName,
                'eStatus' => ucfirst($area->eStatus),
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
        $list = $this->area_model->get_datatables($this->params_arr);
        $data = $this->formatExportData($list);
        $csvContent = $this->generateCSV($data);

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="area' . time() . '.csv"');
        echo $csvContent;
        exit();
    }

    /* 
		To format the export data
	*/
    private function formatExportData($list)
    {
        $data = [];
        foreach ($list as $area) {
            $row = [
                'vAreaName' => $area->vAreaName,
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
        fputcsv($output, ['Area Name']);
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
        $title = 'Add Area';
        $btn_label = 'Add';
        $id = $this->general->decrypt($id);

        if (!empty($id)) {
            $title = 'Edit Area';
            $btn_label = 'Update';
            $list = $this->area_model->get_data($id);
        }
        $data = [
            'data' => !empty($list) ? $list : [],
            'btn_label' => $btn_label,
            'title' => $title,
            'module' => $this->module,
            'page' => "area/add_area"
        ];
        echo Modules::run('template/layout', $data);
    }

    //  add action is used to add/update data
    public function add_action()
    {

        $data_arr = [
            'vAreaName'      => isset($this->params_arr['vAreaName']) ? $this->params_arr['vAreaName'] : '',
            'tAreaAddress'   => isset($this->params_arr['tAreaAddress']) ? $this->params_arr['tAreaAddress'] : '',
            'eStatus'   => isset($this->params_arr['eStatus']) ? $this->params_arr['eStatus'] : '',
            'iAddedBy'      => isset($this->params_arr['iAddedBy']) ? $this->params_arr['iAddedBy'] : '',
            'iAdminId'      => isset($this->params_arr['iAdminId']) ? $this->params_arr['iAdminId'] : '',
        ];

        $response = [];
        $message = '';
        try {
            $this->params_arr['iAreaId'] = $this->general->decrypt($this->params_arr['iAreaId']);
            if (!empty($this->params_arr['iAreaId']) && $this->params_arr['iAreaId'] != 0) {
                $where = ['iAreaId' => $this->params_arr['iAreaId']];
                $data_arr['iModifiedBy'] = $this->params_arr['iAddedBy'];
                $data_arr['dtModifiedDate'] = date("Y-m-d H:i:s");
                unset($this->params_arr['iAddedBy']);
                unset($this->params_arr['iAreaId']);
                $this->area_model->update($data_arr, $where);
                $message = 'Area updated successfully';
            } else {
                unset($this->params_arr['iAreaId']);
                $data_arr['dtAddedDate'] = date("Y-m-d H:i:s");
                $this->area_model->add($data_arr);
                $message = 'Area added successfully';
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

    // update in Bulk
    public function bulk_update_status()
    {
        $selectedIds = $this->params_arr['selectedIds'];
        $status = $this->params_arr['status'];
        $this->area_model->bulk_update_status($status, $selectedIds);
        echo json_encode(['success' => 1, 'message' => 'Status updated successfully']);
        exit;
    }


}
