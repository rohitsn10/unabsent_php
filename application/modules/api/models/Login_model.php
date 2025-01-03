<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Login_model extends CI_model
{

    private $table = '';
    private $primary_id;

    public function __construct()
    {
        parent::__construct();
        $this->table = 'user_master';
        $this->primary_id = 'iUserId';
    }

    // Get user details by email (or phone number) and password.
    public function get_user($email, $password)
    {
        $this->db->select('um.iUserId,um.vFullName');
        $this->db->from('user_master um');
        $this->db->join('role_master rm','rm.iRoleId = um.iRoleId','left');
        $this->db->group_start();
        $this->db->where('um.vEmailId', $email);
        $this->db->where('um.eStatus', 'active');
        $this->db->or_where('um.vPhoneNumber', $email);
        $this->db->group_end();
        $this->db->where('um.vPassword', $password);
        $this->db->where_not_in('rm.vRoleCode',['worker','superadmin','sub_contractor']);
        $this->db->where('um.iRecDeleted <> 1');
        $query = $this->db->get();
        return ($query->num_rows() <= 0) ? false : $query->row_array();
    }

    //  Update user details based on email.
    public function update($email, $details)
    {
        $this->db->where('vEmailId', $email);
        $this->db->update($this->table, $details);
    }

    //  Insert data into a table.
    public function insert($table, $data)
	{
		$this->db->insert($table, $data);
		return $this->db->insert_id();
	}

    	/**
	 * Updates data in a table based on given conditions.
	 *
	 * @param string $table Table name.
	 * @param array $data Data to be updated.
	 * @param array $where Conditions to be met.
	 * @return void
	 */
	public function updateData($table, $data, $where)
	{
		$this->db->update($table, $data, $where);
	}
}
