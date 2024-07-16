<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Template_model extends CI_Model {
	public function setting()
	{
		return $this->db->get('setting')->row();
	}

	public function checkUser()
	{

		$query = $this->db->select(" um.iUserId, um.vFullName, um.vProfileImage, um.dtLastLogin, um.dtLastLogout, um.vIpAddress, um.eStatus, um.iRoleId, rm.vRoleCode,rm.vRoleName,ur.iUserRightsId")
			->from('user_master as um')
			->join('role_master rm', 'rm.iRoleId = um.iRoleId', 'left')
			->join('user_rights ur', 'ur.iRoleId = rm.iRoleId', 'left')
			->where('um.iUserId', $this->session->userdata('iUserId'))
			->get();

		return $query->row_array();
	}
}
 