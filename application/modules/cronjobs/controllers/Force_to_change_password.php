<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Force_to_change_password extends MX_Controller
{
    private $module = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('force_to_change_password_model');

        $this->module = 'modules';
    }

    public function index()
    {
        $response = [];
        try {
            $id = $this->general->add_cron_log_activity('Force_to_change_password', $response);

            $user_data = $this->force_to_change_password_model->get_user_data();

            if (!empty($user_data)) {
                $update_data = [];
                foreach ($user_data as $user) {
                    $update_data[] = [
                        'iUserId' => $user['iUserId'],
                        'iForceToChangePassword' => 0
                    ];
                }

                $this->db->update_batch('user_master',$update_data,'iUserId');
            }

            $response['status'] = 'success';
            $response['message'] = 'User data updated successfully';
        } catch (Exception $e) {
            $response['status'] = 'fail';
            $response['message'] = $e->getMessage();
        }
        $this->general->update_cron_log_activity($id, $response);
        $this->output->set_content_type('application/json')->set_output(json_encode(replaceNullWithEmptyString(($response))));
    }
}
