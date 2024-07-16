<?php

/**
 * PHP QR Code porting for Codeigniter
 *
 * @package        	CodeIgniter
 * @subpackage    	Libraries
 * @category    	Libraries
 * @porting author	gaurav.d@n10tech.com
 * @original author	https://n10tech.com
 * 
 * @version		1.0
 */

class Jwt
{

    private $CI;

    public function __construct()
    {
        $this->CI = &get_instance();
    }

    /* to get the token from the requested header */
    public function getRequestJWTToken($request_arr = [])
    {
        $auth_header = $this->CI->input->get_request_header('Authorization');
        $req_token = '';
        if ($auth_header != "") {
            if (preg_match('/Bearer\s(\S+)/', $auth_header, $matches)) {
                $req_token = $matches[1];
            }
        } elseif (isset($request_arr['access_token'])) {
            $req_token = $request_arr['access_token'];
        } else {
            $req_token = $this->CI->input->get_post('access_token', TRUE);
        }
        return $req_token;
    }

    /* to generate the jwt token the data which we want to encrypt with token */
    public function createJWTToken($data_arr = array())
    {
        $signature_key = $this->CI->config->item('WS_AUTH_TOKEN_PUBLIC_KEY');
        $expiry_time = $this->CI->config->item('WS_AUTH_TOKEN_EXPIRE_TIME');
        $data_arr = json_decode(json_encode($data_arr), true);

        if (!is_array($data_arr) || count($data_arr) == 0) {
            return;
        }

        require_once('application/third_party/jwt/vendor/autoload.php');
        $signer = new Lcobucci\JWT\Signer\Hmac\Sha256();
        $builder = new Lcobucci\JWT\Builder();
        $jwttoken = $builder->setIssuer($this->CI->config->item("base_url"))
            ->setAudience($this->CI->config->item("base_url"))
            ->setIssuedAt(time())
            ->setExpiration(time() + ($expiry_time * 60));

        // pr($data_arr,1);
        if (is_array($data_arr) && count($data_arr) > 0) {
            foreach ($data_arr as $key => $val) {
                $jwttoken = $builder->set($key, $val);
            }
        }

        $jwttoken = $builder->sign($signer, $signature_key)->getToken();
        $token = $jwttoken->__toString();

        return $token;
    }

    /* to verify the jwt token  */
    public function verifyJWTToken($target_api = "", $token = "", $payload_arr = '')
    {
        try {
            $success = 1;
            $message = '';
            $return_payload = [];
            $token_status = 0;

            if ($token == "") {
                throw new Exception("Token not found!");
            }

            if (!empty($payload_arr)) {
                // Convert payload array keys to lowercase
                $payload_arr = array_map('strtolower', $payload_arr);
            }

            $expiry_time = $this->CI->config->item('WS_AUTH_TOKEN_EXPIRE_TIME');
            $signature_key = $this->CI->config->item('WS_AUTH_TOKEN_PUBLIC_KEY');
            if ($signature_key == "") {
                throw new Exception("Authentication key not found!");
            }

            require_once('application/third_party/jwt/vendor/autoload.php');
            $signer = new Lcobucci\JWT\Signer\Hmac\Sha256();
            $parser = new Lcobucci\JWT\Parser();
            $validationData = new Lcobucci\JWT\ValidationData();
            $validationData->setIssuer($this->CI->config->item("base_url"));
            $validationData->setAudience($this->CI->config->item("base_url"));
            $token = $parser->parse((string) $token);

            if (!$token->validate($validationData)) {
                throw new Exception("Authentication key has been expired!");
            }

            $isValid = $token->verify($signer, $signature_key);

            if (!$isValid) {
                throw new Exception("Authentication key does not match");
            }

            // Get all claims from the payload
            $claims = $token->getClaims();

            foreach ($claims as $claim) {
                $claim_name = $claim->getName();
                $claim_value = $claim->getValue();

                // If payload_arr is empty or the claim name is in the payload_arr, add it to the return payload
                if (empty($payload_arr) || in_array(strtolower($claim_name), $payload_arr)) {
                    $return_payload[$claim_name] = $claim_value;
                }
            }

            $return_arr['payload'] = $return_payload;
            // $token_status  = 0;
            if($token != '' && $return_arr['payload']['token_userid'] > 0){
                $this->CI->db->from('user_master');
                $this->CI->db->select('tAccessToken, eStatus');
                $this->CI->db->where('iUserId', $return_arr['payload']['token_userid']);
                $access_key_obj = $this->CI->db->get();
                $access_key_arr = is_object($access_key_obj) ? $access_key_obj->result_array() : array();

                if(empty($access_key_arr)){
                    $token_status = 402;
                    throw new Exception("User not found.");
                }
                if($access_key_arr[0]['tAccessToken'] == '' && count($access_key_arr) > 0 && $access_key_arr[0]['eStatus'] == 'deleted'){
                    $token_status = 402;
                    throw new Exception("Your accound has been deleted to reactive your account contact us");
                }
                if($token != $access_key_arr[0]['tAccessToken'] && count($access_key_arr) > 0){
                    $token_status = 402;
                    throw new Exception("You are already logged on another device, logging in on this device will log you out from the already logged in device.");
                }
                if($access_key_arr[0]['eStatus'] == 'inactive' && $access_key_arr[0]['tAccessToken'] != '' && count($access_key_arr) > 0){
                    $token_status = 402;
                    throw new Exception("Your account has been inactivated");
                }
            } 
        } catch (Exception $e) {
            $success = 0;
            $message = $e->getMessage();
        }

        $return_arr['success'] = $success;
        $return_arr['message'] = $message;
        $return_arr['token_status'] = $token_status;

        return $return_arr;
    }

    /* to regenerate the jwt token using the current token */
    public function regenerateJWTToken()
    {
        try {

            $access_token = '';
            if ($this->CI->config->item('WS_JWT_AUTH_TOKEN_ENABLE') != "Y") {
                throw new Exception("JWT token authentication is not enabled");
            }

            $token = $this->getRequestJWTToken();
            if ($token == "") {
                throw new Exception("Token not found!");
            }

            $signature_key = $this->CI->config->item('WS_AUTH_TOKEN_PUBLIC_KEY');
            if ($signature_key == "") {
                throw new Exception("Authentication key not found!");
            }

            require_once($this->CI->config->item('third_party') . 'jwt/vendor/autoload.php');
            $parser = new Lcobucci\JWT\Parser();
            $token = $parser->parse((string) $token);

            $validationData = new Lcobucci\JWT\ValidationData();
            $validationData->setIssuer($this->CI->config->item("site_url"));
            $validationData->setAudience($this->CI->config->item("site_url"));
            $validationData->setCurrentTime(time() + ($expiry_time * 60));

            if (!$token->validate($validationData)) {
                throw new Exception("Authentication key does not match");
            }

            // pr("Under construction", 1);
            $access_token = '';

            $success = 1;
            $message = 'Token generated successfully.';
        } catch (Exception $e) {
            $success = 0;
            $message = $e->getMessage();
        }

        $settings_arr = array();
        $settings_arr['success'] = $success;
        $settings_arr['message'] = $message;
        $settings_arr['access_token'] = $access_token;

        $responce_arr['settings'] = $settings_arr;
        $responce_arr['data'] = array();
        $this->CI->wsresponse->sendWSResponse($responce_arr);
    }
}
