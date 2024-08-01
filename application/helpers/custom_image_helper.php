<?php
defined('BASEPATH') or exit('No direct script access allowed');

/* Get the path or URL for specific types of images */
if (!function_exists('get_image')) {
    function get_image($image_type, $image_name, $show_in = 'list', $type = 'path')
    {
        $CI = &get_instance();
        $image_path = '';
        $image_full_path = '';
        $image_url = '';
        $uploadFolder = $CI->config->item('UPLOAD_FOLDER');
        $assetsFolder = $CI->config->item('ASSETS_FOLDER');
        if (strtolower($show_in) == 'list') {
            $prefix = '../../';
        } else if (strtolower($show_in) == 'header') {
            $prefix = '';
        } else {
            $prefix = '../../../';
        }
        $uploadFolderPath = $prefix . $assetsFolder . DS . $uploadFolder;

        $noImagePath = $uploadFolderPath . DS . 'setting' . DS . uploadNoImageName();
        $noImageFullPath = $CI->config->item('UPLOAD_PATH') . DS . 'setting' . DS . uploadNoImageName();
        $noImageURL = $CI->config->item('UPLOAD_URL') . DS . 'setting' . DS . uploadNoImageName();

        if (empty($image_name)) {
            return $noImageURL;
        }

        switch ($image_type) {
            case 'setting':
                $image_path = $uploadFolderPath . DS . 'setting' . DS . $image_name;
                $image_full_path = $CI->config->item('UPLOAD_PATH') . DS . 'setting' . DS . $image_name;
                $image_url = $CI->config->item('UPLOAD_URL') . 'setting' . DS . $image_name;
                break;
            case 'users':
                $image_path = $uploadFolderPath . DS . 'users' . DS . $image_name;
                $image_full_path = $CI->config->item('UPLOAD_PATH') . DS . 'users' . DS . $image_name;
                $image_url = $CI->config->item('UPLOAD_URL') . 'users' . DS . $image_name;
                break;
            case 'aadhaar_card':
                $image_path = $uploadFolderPath . DS . 'aadhaar_card' . DS . $image_name;
                $image_full_path = $CI->config->item('UPLOAD_PATH') . DS . 'aadhaar_card' . DS . $image_name;
                $image_url = $CI->config->item('UPLOAD_URL') . 'aadhaar_card' . DS . $image_name;
                break;
            default:
                break;
        }

        if (strtolower($type) == 'path') {
            if (file_exists($image_full_path)) {
                return $image_path;
            } else {
                return $noImagePath;
            }
        } elseif (strtolower($type) == 'full_path') {
            if (file_exists($image_full_path)) {
                return $image_full_path;
            } else {
                return $noImageFullPath;
            }
        } else {
            if (file_exists($image_full_path)) {
                return $image_url;
            } else {
                return $noImageURL;
            }
        }
    }
}

/**
 * Uploads an image file to the specified path.
 *
 * @param string $inputName The name of the input field containing the image file.
 * @param string $uploadPath The path where the uploaded image will be stored.
 * @return mixed|string|bool Returns the uploaded file name on success, error message on failure, or false if no file was uploaded.
 */
if (!function_exists('upload_image')) {
    function upload_image($inputName, $uploadPath)
    {
        $CI = &get_instance();
        if (!file_exists($uploadPath)) {
            mkdir($uploadPath, 0777, true);
            chmod($uploadPath, 0777);
        }

        if (isset($_FILES[$inputName]) && $_FILES[$inputName]['error'] == UPLOAD_ERR_OK) {
            $config['upload_path'] = $uploadPath;
            $config['allowed_types'] = 'gif|jpg|jpeg|png';
            $config['file_name'] = uniqid('image_');

            if (strpos($uploadPath, "coach_id_proof") !== false) {
                $config['allowed_types'] = 'gif|jpg|jpeg|png|pdf|doc|docx|xls|xlsx|ppt|pptx|txt|rtf';
                $config['file_name'] = uniqid('doc_');
            }

            $config['max_size'] = 2048; // 2Mb

            if ($_FILES[$inputName]['size'] > $config['max_size']) {
                throw new Exception('Please upload a file smaller than 2MB.');
            }


            $CI->load->library('upload');
            $CI->upload->initialize($config);

            if ($CI->upload->do_upload($inputName)) {
                $data = $CI->upload->data();
                return $data['file_name'];
            } else {
                $error = $CI->upload->display_errors();
                return 'File upload failed: ' . $error;
            }
        }
        return false;
    }
}

/**
 * Get a name of uploadNoImage name from db.
 * @return string Returns a randomly generated alphanumeric token.
 */
if (!function_exists('uploadNoImageName')) {
    function uploadNoImageName()
    {
        $CI = &get_instance();
        $CI->db->select('uploadNoImage');
        $CI->db->from('setting');
        $res = $CI->db->get()->row_array();
        return $res['uploadNoImage'];
    }
}
