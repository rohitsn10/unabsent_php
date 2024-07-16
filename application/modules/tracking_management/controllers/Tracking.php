<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Tracking extends MX_Controller
{
	private $params_arr = [];
	private $module = '';
	private $list_config = '';

	public function __construct()
	{
		parent::__construct();
		$this->load->model('tracking_model');
		$this->_request_params();
		$this->module = 'tracking_management';

		$this->permission->check_label($this->router->class)->redirect();
		if (!$this->session->userdata('isLogIn'))
			redirect('login');
	}

	public function _request_params()
	{
		$this->params_arr = array_merge($this->input->get(NULL, TRUE) ?? [], $this->input->post(NULL, TRUE) ?? []);
	}

	public function index()
	{
		$data = [
			'title' => "Tracking",
			'module' => $this->module,
			'page' => "tracking/view_tracking",
			'jobsite_id' => isset($this->params_arr['jobsite_id']) ? $this->params_arr['jobsite_id'] : 0,
			'list_config' => $this->list_config
		];
		echo Modules::run('template/layout', $data);
	}

	/* for jobsite dropdown */
	public function get_jobsite_data()
	{
		$list = $this->tracking_model->get_job_site($this->params_arr);
		$req_arr  = $this->params_arr;
		$formattedList = array_map(function ($item)  use ($req_arr) {
			$selected = false;
			$iJobSiteId = explode(',', $req_arr['id']);
			if (is_valid_array($iJobSiteId) && count($iJobSiteId) > 0) {
				if(!empty($this->session->userdata('jobsite_Id')))
				{
					$selected = $item['iJobsiteId'] == $this->session->userdata('jobsite_Id');
				}else{
					$selected = in_array($item['iJobsiteId'], $iJobSiteId);
				}
			}
			return ['id' => $item['iJobsiteId'], 'text' => $item['vJobSiteName'],'selected' => $selected];
		}, $list);
		

		header('Content-Type: application/json');
		echo json_encode($formattedList);
		exit;
	}

	// Retrieve user data for displaying worker/supervisor information.
	public function get_users()
	{
		$iJobSiteId = isset($this->params_arr['jobsite_id']) ? $this->params_arr['jobsite_id'] : '';
		$response = [];
		$html = $active_html = $inactive_html = '';
		$active_count = $inactive_count = 0;
		try {
			if (!empty($iJobSiteId)) {
				$this->session->set_userdata('jobsite_Id',$iJobSiteId);
				$all_user = $this->tracking_model->get_users($iJobSiteId);
				if (empty($all_user)) {
					throw new Exception("No Worker/supervisor not found");
				} else {

					$userid = $this->session->userdata('tracking_user_id') ?? '';
					foreach ($all_user as $val) {
						$jobsite_cordinates = !empty($val['tJobAddress'])?json_decode($val['tJobAddress'], true)['coordinates'][0]:[];
						$device_cord = [
							'latitude' => $val['vLatitude'],
							'longitude' => $val['vLongitude']
						];

						$result = false;
						if(!empty($val['vLatitude']) && !empty($jobsite_cordinates)){
							$result = $this->general->pointInPolygon($device_cord, $jobsite_cordinates);
						}

						if ($result && $val['dOutDate'] == '' && $val['dInDate'] != '') {
							/* $html_data = '<tr>
										<td>
											<p class="men-active"></p>' . $val['vFullName'] . '
										</td>
										<td align="right" class="tbl-menu dropright">
											<i class="icon-options-vertical tbl-menu-icon dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"></i>
											<div class="dropdown-menu">
												<a class="dropdown-item" href="#">History</a>
												<a class="dropdown-item" href="#">Log</a>
											</div>
										</td>
									</tr>'; */

									$html_data = '<tr>
										<td>
											<p class="men-active"></p><a href="javascript:void(0);" class="get_location" data-userid="'.$val['iUserId'].'">' . $val['vFullName'] . '</a>';
	
									if(!empty($userid)){
										$html_data.='<button class="btn btn-sm btn-primary btn_session_clear" style="float: right;">Clear</button>';
									}

									$html_data.='
										</td>
									</tr>';
							$html .= $html_data;
							$active_html .= $html_data;
							$active_count++;
						} else {
							/* $html_data = '<tr>
									<td>
										<p class="men-inactive"></p>' . $val['vFullName'] . '
									</td>
									<td align="right" class="tbl-menu dropright">
										<i class="icon-options-vertical tbl-menu-icon dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"></i>
										<div class="dropdown-menu">
											<a class="dropdown-item" href="#">History</a>
											<a class="dropdown-item" href="#">Log</a>
										</div>
									</td>
								</tr>'; */

								$html_data = '<tr>
									<td>
										<p class="men-inactive"></p>' . $val['vFullName'] . '
									</td>
								</tr>';

							$html .= $html_data;
							$inactive_html .= $html_data;
							$inactive_count++;

						}
					}
				}
			} else {
				throw new Exception("No Jobsite is selected");
			}

			$response = [
				'status' => 'success',
				'message' => "User data found",
				'all_user' => $html,
				'all_user_count' => count($all_user),
				'active_user' => $active_html,
				'all_active_count' => $active_count,
				'inactive_user' => $inactive_html,
				'all_inactive_count' => $inactive_count,
			];
		} catch (Exception $e) {
			$response = [
				'status' => 'fail',
				'message' => $e->getMessage(),
			];
		}

		header('Content-Type: application/json');
		echo json_encode($response);
		exit;
	}

	/* to get jobsite polygon data */
	public function get_jobsite_address()
	{
		$iJobSiteId = isset($this->params_arr['jobsite_id']) ? $this->params_arr['jobsite_id'] : '';
		$iUserId = isset($this->params_arr['user_id']) ? $this->params_arr['user_id'] : '';
		if(!empty($iUserId)){
			$data['tracking_user_id'] = $iUserId;
			$this->session->set_userdata($data);
		}
		
		
		$address = $this->tracking_model->get_jobsite_address($iJobSiteId);
		$address =  isset($address['tJobAddress']) ? $address['tJobAddress'] : '';
		
		$userid = $this->session->userdata('tracking_user_id') ?? '';
		$users = $this->tracking_model->get_users($iJobSiteId,$userid);
		$final_user_arr = [];
		foreach ($users as $value) {
			$result = false;
			if(!empty($value['vLatitude']) && !empty($value['tJobAddress'])){
				$jobsite_cordinates =  json_decode($value['tJobAddress'], true)['coordinates'][0];
				$device_cord = [
					'latitude' => $value['vLatitude'],
					'longitude' => $value['vLongitude']
				];
				$result = $this->general->pointInPolygon($device_cord, $jobsite_cordinates);
				if($result && $value['dOutDate'] == '' && $value['dInDate'] != ''){
					$final_user_arr[] = [
						'id' => $value['iUserId'],
						'name' => $value['vFullName'],
						'jobsite' => $value['vJobSiteName'],
						'coords' => [
							'lat' => (float)$value['vLatitude'],
							'lng' => (float)$value['vLongitude'],
						],
						'details' => "<b>Device Serial : </b>" . $value['vDeviceSerial'] . "<br><b>Phone Number :</b>" . $value['phoneNumber'] . "<br><b>Cordinates :</b><a target='blank' href='https://www.google.com/maps/search/?api=1&query=".(float)$value['vLatitude'] .",".(float)$value['vLongitude']."'>" . (float)$value['vLatitude'] .",".(float)$value['vLongitude']."</a>",
					];
				}
			}
		}

		$response = [
			'status' => 'success',
			'address' => $address,
			'user'	=> $final_user_arr
		];

		header('Content-Type: application/json');
		echo json_encode($response);
		exit;
	}

	// To clear filter data
	public function clear_filter(){
        $this->session->unset_userdata('tracking_user_id');
        echo true;
    }
}