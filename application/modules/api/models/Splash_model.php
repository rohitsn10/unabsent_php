<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Splash_model extends CI_model
{

    private $table = '';
    private $primary_id;

    public function __construct()
    {
        parent::__construct();
        $this->table = 'user_master';
        $this->primary_id = 'iUserId';
    }

    // Check if a token associated with a user ID exists in the database.
    public function check_token($token_userid)
    {
        $this->db->from($this->table);
        $this->db->where('iUserId', $token_userid);
        $query = $this->db->get();
        return ($query->num_rows() > 0);
    }

    // Update the access token to null for a given key.
    public function update($key)
    {
        $this->db->set('tAccessToken', null);
        $this->db->where('tAccessToken', $key);
        $this->db->update($this->table);
    }
}
