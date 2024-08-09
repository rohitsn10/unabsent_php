<?php
defined('BASEPATH') OR exit('No direct script access allowed');

if (!function_exists('generate_pdf')) {
    function generate_pdf($view, $data = [], $file_name = 'document.pdf', $stream = true, $save_to_file = false, $file_path = '') {
        $CI =& get_instance();
        $CI->load->library('dompdf_lib');
        
        // Load the view and store the HTML content
        $html = $CI->load->view($view, $data, true);
        
        // Generate the PDF
        $width_mm = 218; // A5 width
$height_mm = 180; // A5 height
$width_points = $width_mm * 2.83465;
$height_points = $height_mm * 2.83465;
$customPaperSize = [0, 0, $width_points, $height_points];
        $CI->dompdf_lib->loadHtml($html);
        $CI->dompdf_lib->setPaper($customPaperSize);
        $CI->dompdf_lib->render();

        if ($save_to_file && !empty($file_path)) {
            // Save the PDF to a file
            $CI->dompdf_lib->saveToFile($file_path);
        }

        if ($stream) {
            // Stream the PDF to the browser
            $CI->dompdf_lib->stream($file_name, array("Attachment" => 1));
        }
    }
}
