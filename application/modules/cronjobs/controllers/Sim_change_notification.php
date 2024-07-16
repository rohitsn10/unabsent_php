<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Sim_change_notification extends MX_Controller
{
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('sim_change_notification_model');

        $this->module = 'modules';
    }

    /**
     * Handles SIM change notifications.
     */
    public function index()
    {
        $response = [];
        try {
            // $id = $this->general->add_cron_log_activity('Sim_change_notification', $response);
            $device_data = $this->sim_change_notification_model->get_device_data();
            pr($device_data, 1);
            if (!empty($device_data)) {

                $response['status'] = 'success';
                $response['message'] = "Attendance auto out successfully";
            } else {
                throw new Exception("No device found");
            }
        } catch (Exception $e) {
            $response['status'] = 'fail';
            $response['message'] = $e->getMessage();
        }
        // $this->general->update_cron_log_activity($id, $response);
        $this->output->set_content_type('application/json')->set_output(json_encode(replaceNullWithEmptyString(($response))));
    }
}
