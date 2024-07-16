<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Otp_expiry extends MX_Controller
{
    /**
     * Constructor for the class, loads the otp_expiry_model.
     */
    public function __construct()
    {
        parent::__construct();
        $this->load->model('otp_expiry_model');
    }

    /**
     * Checks and updates expired OTPs.
     * 
     * - Retrieves OTP details.
     * - Finds OTPs sent over 30 minutes ago and from today.
     * - Updates 'vOtp' and 'vMobileOtp' to NULL for expired OTPs.
     * - Returns a JSON response.
     */
    public function index()
    {
        try {
            $otpdetails = $this->otp_expiry_model->get_otp_details();
            $expired_otps = [];

            foreach ($otpdetails as $otp) {
                $sent_time = strtotime($otp['tSentTime']);
                $current_time = time();
                $sent_otp_date = strtotime($otp['dSentDate']);
                $current_date = strtotime(date('Y-m-d'));

                if (($current_time - $sent_time) >= 1800 && $sent_otp_date == $current_date) {
                    $expired_otps[] = $otp['iUserId'];
                }
            }

            if (!empty($expired_otps)) {
                $this->otp_expiry_model->update_vOtp_to_null($expired_otps);

                $response['status'] = 'success';
                $response['message'] = 'OTP validity is expired';
            } else {
                $response['status'] = 'success';
                $response['message'] = 'No OTPs found';
            }
        } catch (Exception $e) {
            $response['status'] = 'fail';
            $response['message'] = $e->getMessage();
        }

        $this->output->set_content_type('application/json')->set_output(json_encode(replaceNullWithEmptyString(($response))));
    }
}
