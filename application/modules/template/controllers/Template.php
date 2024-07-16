<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Template extends MX_Controller
{

	private $setting;
	public function __construct()
	{
		parent::__construct();
		$this->load->model('template_model');
		$this->setting = $this->template_model->setting();
		$this->user_data = $this->template_model->checkUser();
		$this->session->set_userdata($this->user_data);
	}

	public function layout($data)
	{
		$data['setting'] = $this->setting;

		if(isset($data['iframe']) && $data['iframe'] != false){
			$this->load->view('iframe_layout', $data);
		}else{
			$this->load->view('layout', $data);
		}
	}

	public function login($data)
	{
		$data['setting'] = $this->setting;
		$this->load->view('login', $data);
	}

	public function front($data)
	{
		$data['setting'] = $this->setting;
		$this->load->view('front', $data);
	}

	public function layout_blank($data)
	{
		$data['setting'] = $this->setting;
		$this->load->view('layout_blank', $data);
	}

}
