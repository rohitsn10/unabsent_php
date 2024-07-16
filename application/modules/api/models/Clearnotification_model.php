<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Clearnotification_model extends CI_Model
{
    private $table = '';
    private $primary_id;

    public function __construct()
    {
        parent::__construct();
        $this->table = 'notification_log';
        $this->primary_id = 'iNotificationLogId';
    }

    // Check if a user with the given ID exists, is active, and not deleted.
    public function check_user($user_id)
    {
        $this->db->from('user_master');
        $this->db->where('iUserId', $user_id);
        $this->db->where('eStatus', 'active');
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get();
        return ($query->num_rows() > 0);
    }

    // Delete notifications for the user with the given ID by marking them as deleted.
    public function delete_notification($user_id)
    {
        $this->db->set('iRecDeleted',1);
        $this->db->where('iRecieverId', $user_id);
        $this->db->update($this->table);
    }
}
