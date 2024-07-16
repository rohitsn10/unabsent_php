<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Menu extends MX_Controller
{
    private $params_arr = [];
    private $module = '';
    private $list_config = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('menu_model');
        $this->_request_params();
        $this->module = 'role_permission';
        $this->list_config = $this->menu_model->get_list_config();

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
            'title' => "Menu",
            'module' => $this->module,
            'page' => "menu/list_menu",
            'list_config' => $this->list_config
        ];
        echo Modules::run('template/layout', $data);
    }

    /* 
		To fetch the data for listing
	*/
    public function getAjaxData()
    {
        $list = $this->menu_model->get_datatables($this->params_arr);
        $data = $this->formatDataTableData($list);

        $output = [
            "draw" => $this->params_arr['draw'],
            "recordsTotal" => $this->menu_model->count_all(),
            "recordsFiltered" => $this->menu_model->count_filtered($this->params_arr),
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
        foreach ($list as $menu) {
            $no++;

            $row = [
                'serial' => $i,
                'vMenuName' => display(fill_empty($menu->vMenuName)),
                'vMenuUrl' => fill_empty($menu->vMenuUrl),
                'vModuleName' => display(fill_empty($menu->vModuleName)),
                'parent_menu_name'=>!empty($menu->parent_menu_name)?display($menu->parent_menu_name):'--',
                'dtAddedDate' => display_date($menu->dtAddedDate),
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
        $list = $this->menu_model->get_datatables($this->params_arr);
        $data = $this->formatExportData($list);
        $csvContent = $this->generateCSV($data);

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="menu_' . time() . '.csv"');
        echo $csvContent;
        exit();
    }

    /* 
		To format the export data
	*/
    private function formatExportData($list)
    {
        $data = [];
        foreach ($list as $menu) {
            $row = [
                'Menu Name' => display(fill_empty($menu->vMenuName)),
                'Module' => display(fill_empty($menu->vModuleName)),
                'Added Date' => display_date($menu->dtAddedDate),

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
        fputcsv($output, ['Menu Name','Module', 'Added Date']);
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
        $title = 'Add Menu';
        $btn_label = 'Add';

        if (!empty($id)) {
            $title = 'Edit Menu';
            $btn_label = 'Update';
            $list = $this->menu_model->get_data($id);
        }
        $data = [
            'data' => !empty($list) ? $list : [],
            'btn_label' => $btn_label,
            'title' => $title,
            'module' => $this->module,
            'page' => "modules/add_menu"
        ];
        echo Modules::run('template/layout', $data);
    }

    
	/* 
		To perform the add/update operation
	*/
    public function add_action()
    {
        try {
            if (!empty($this->params_arr['iMenuId']) && $this->params_arr['iMenuId'] != 0) {
                $where = ['iMenuId' => $this->params_arr['iMenuId']];
                unset($this->params_arr['iMenuId']);
                $this->menu_model->update($this->params_arr, $where);
                $message = 'Menu updated successfully';
            } else {
                unset($this->params_arr['iMenuId']);
                $this->menu_model->add($this->params_arr);
                $message = 'Menu added successfully';
            }
            $response = [
                'status' => 'success',
                'message' => $message,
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
}
