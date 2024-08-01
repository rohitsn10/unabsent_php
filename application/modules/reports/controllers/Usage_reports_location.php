<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Usage_reports_location extends MX_Controller
{
	private $params_arr = [];
	private $module = '';
	private $list_config = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('usage_reports_location_model');
        $this->_request_params();
        $this->module = 'reports';

        // $this->permission->check_label($this->router->class)->redirect();
        // if (!$this->session->userdata('isLogIn'))
        //     redirect('login');
    }

	public function _request_params()
	{
		$this->params_arr = array_merge($this->input->get(NULL, TRUE) ?? [], $this->input->post(NULL, TRUE) ?? []);
	}

	
	/* 
		To fetch the data for listing
	*/
	public function getAjaxData()
	{
		// pr($this->params_arr,1);
		$list = $this->usage_reports_location_model->get_datatables($this->params_arr);
		$data = $this->formatDataTableData($list);

		$output = [
			"draw" => $this->params_arr['draw'],
			"recordsTotal" => $this->usage_reports_location_model->count_filtered($this->params_arr),
			"recordsFiltered" => $this->usage_reports_location_model->count_filtered($this->params_arr),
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

		foreach ($list as $locationname) {
			$no++;

			$row = [
				'vLocationName' => $locationname->vLocationName,
			];
			$data[] = $row;
			$i++;
		}

		return $data;
	}

}
