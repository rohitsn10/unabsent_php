<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once FCPATH . 'vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

class Dompdf_lib {
    protected $dompdf;
    
    public function __construct() {
        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        
        $this->dompdf = new Dompdf($options);
    }
    
    public function loadHtml($html) {
        $this->dompdf->loadHtml($html);
    }
    
    public function setPaper($size, $orientation = 'portrait') {
        $this->dompdf->setPaper($size, $orientation);
    }
    
    public function render() {
        $this->dompdf->render();
    }
    
    public function stream($filename = 'document.pdf', $options = []) {
        $this->dompdf->stream($filename, $options);
    }
    
    public function output() {
        return $this->dompdf->output();
    }

    public function saveToFile($path) {
        $output = $this->dompdf->output();
        if (file_exists($path)) {
            chmod($path, 0777); // Octal representation of permissions
        }
        file_put_contents($path, $output);
    }
}
