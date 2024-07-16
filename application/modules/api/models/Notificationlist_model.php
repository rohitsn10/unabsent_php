<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Notificationlist_model extends CI_model
{

    private $table = '';
    private $primary_id;

    public function __construct()
    {
        parent::__construct();
        $this->table = 'notification_log';
        $this->primary_id = 'iNotificationLogId';
    }

    // Check if a user exists and is active.
    public function check_user($user_id)
    {
        $this->db->from('user_master');
        $this->db->where('iUserId', $user_id);
        $this->db->where('eStatus', 'active');
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get();
        return ($query->num_rows() > 0);
    }

    // Get notifications for a user with pagination.
    public function get_notifications($user_id,$limit,$offset)
    {
        $this->db->select('iNotificationLogId,vNotificationTitle,tNotification,iEntityId,eIsRead,DATE_FORMAT(dtAddedDate, "%d-%m-%Y") as date, DATE_FORMAT(dtAddedDate, \'%H:%i\') AS time');
        $this->db->from($this->table);
        $this->db->where('iRecieverId', $user_id);
        $this->db->where('iRecDeleted<>1');
        $this->db->order_by('iNotificationLogId','DESC');
        if ($limit != -1 && $limit != 0) {
            $this->db->limit($limit, $offset);
        }
        $query = $this->db->get();
        return $query->result_array();
    }
}
