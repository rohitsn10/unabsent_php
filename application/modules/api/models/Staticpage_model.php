<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Staticpage_model extends CI_model {

    private $table = '';
    private $primary_id = '';
    private $columns = [];
    private $columns_list;

    //  Constructor method for the StaticPages model.
    public function __construct(){
        parent::__construct();
        $this->table = 'static_pages as sp';
        $this->columns = [
            'sp.vUrl as url',
            'sp.tContent as content'
        ];
        $this->columns_list = implode(', ', $this->columns);
    }

    // Get the content of a page based on its page code.
    public function get_page($vpagecode)
    {
        $this->db->select($this->columns_list);
        $this->db->from($this->table);
        $this->db->where('sp.vPageCode', $vpagecode);
        $this->db->where('sp.iRecDeleted <> 1');
        $query = $this->db->get();

        return $query->row_array();
    }

    // Check if a page exists based on its page code.
    public function check_page($vpagecode)
    {
        $this->db->from($this->table);
        $this->db->where('sp.vPageCode', $vpagecode);
        $this->db->where('sp.iRecDeleted <> 1');
        $query = $this->db->get();
        
        // Check if there are rows returned
        return ($query->num_rows() > 0);
    }

}
?>
