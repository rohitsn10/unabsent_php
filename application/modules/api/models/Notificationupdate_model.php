<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Notificationupdate_model extends CI_model
{

    private $table = '';
    private $primary_id;

    public function __construct()
    {
        parent::__construct();
        $this->table = 'notification_log';
        $this->primary_id = 'iNotificationLogId';
    }

    //  Update the status of a notification to mark it as read.
    public function update_notification($notification_id)
    {
        $this->db->set('eIsRead', 'yes');
        $this->db->where($this->primary_id, $notification_id);
        $this->db->update($this->table);
    }
}
