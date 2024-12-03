<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Main_contractor_reports_model extends CI_Model
{
    private $table = '';
    private $columns = [];
    private $columns_list;
    private $order_col = '';
    private $order_by = '';
    private $column_order = [];
    private $column_search = [];
    private $primary_id = '';
    private $join_config = [];

    public function __construct()
    {
        $this->table = 'user_master as u';
        $this->columns = [
            'u.iUserId',
            'u.vFullName',
            'u.vPhoneNumber',
            'u.iTrackingDeviceId',
            'u.iRoleId',
            'u.dtLastLogin',
            '(SELECT COUNT(dm.iAdminId) FROM device_master dm WHERE dm.iAdminId = u.iUserId AND dm.iRecDeleted <> 1) as devicecount',
            '(SELECT COUNT(j.iAdminId) FROM jobsite j WHERE j.iAdminId = u.iUserId AND j.iRecDeleted <> 1 ) as jobsitecount',
            '(SELECT COUNT(um1.iUserId) FROM user_master um1 JOIN role_master rm ON um1.iRoleId = rm.iRoleId WHERE rm.vRoleCode IN ("supervisor", "worker") AND um1.iAdminId = u.iUserId AND um1.iRecDeleted <> 1) as userscount ',
            '(SELECT COUNT(um1.iUserId) FROM user_master um1 JOIN role_master rm ON um1.iRoleId = rm.iRoleId WHERE rm.vRoleCode = "sub_contractor" AND um1.iAdminId = u.iUserId AND um1.iRecDeleted <> 1) as subcontractorcount ',
            '(SELECT COUNT(um1.iUserId) FROM user_master um1 JOIN role_master rm ON um1.iRoleId = rm.iRoleId WHERE rm.vRoleCode = "admin" AND um1.iAdminId = u.iUserId AND um1.iRecDeleted <> 1) as admincount ',
        ];

        $this->primary_id = 'u.iUserId';
        $this->columns_list = implode(',', $this->columns);
        $this->column_search = ['u.vFullName', 'u.vPhoneNumber'];
        $this->column_order = [null, 'u.vFullName', null, null];
        $this->order_col = 'u.iUserId';
        $this->order_by = 'DESC';
        $this->join_config = [
            [
                'table' => 'role_master as rm',
                'condition' => 'rm.iRoleId = u.iRoleId',
                'type' => 'LEFT'
            ],
        ];
    }

    /**
     * Generates column configuration for a data table.
     * This function prepares settings for columns such as data fields, orderability, width, and classes.
     * The returned JSON contains the configuration settings.
     */
    public function get_list_config()
    {
        $columns = [
            [
                "data" => "serial",
                "orderable" => false,
                "searchable" => false,
                "width" => "5%",
                "className" => "text-center"
            ],
            [
                "data" => "vFullName",
                "orderable" => true,
                "searchable" => true,
                "width" => "10%",
                "className" => "text-center"
            ],
            [
                "data" => "vPhoneNumber",
                "orderable" => false,
                "searchable" => true,
                "width" => "10%",
                "className" => "text-center"
            ],
            // [
            //     "data" => "iTrackingDeviceId",
            //     "orderable" => false,
            //     "searchable" => true,
            //     "width" => "10%",
            //     "className" => "text-center"
            // ],
            [
                "data" => "jobsite",
                "orderable" => false,
                "searchable" => true,
                "width" => "10%",
                "className" => "text-center"
            ],
            [
                "data" => "users",
                "orderable" => false,
                "searchable" => true,
                "width" => "10%",
                "className" => "text-center"
            ],
            [
                "data" => "subadmin",
                "orderable" => false,
                "searchable" => true,
                "width" => "10%",
                "className" => "text-center"
            ],
            [
                "data" => "admin",
                "orderable" => false,
                "searchable" => true,
                "width" => "10%",
                "className" => "text-center"
            ],
        ];
        $columnsJson = json_encode($columns);

        return $columnsJson;
    }

    /**
     * Constructs and prepares the database query for DataTables based on provided search and ordering parameters.
     * Handles searching, ordering, and applying joins to fetch data for the DataTables display.
     */
    private function _get_datatables_query($requestData)
    {
        $this->db->select($this->columns_list);

        $this->db->where('u.iRecDeleted <> 1');
        $this->db->where('rm.vRoleCode', 'main_contractor');
        if ($this->session->userdata['vRoleCode'] == 'sub_admin') {
            $this->db->where('u.iAddedBy', $this->session->userdata['iUserId']);
        }

        $filterData = $this->session->userdata('main_contractor_reports');
        if (!empty($filterData) && isset($filterData['range'])) {
            $range = $filterData['range'];
            $dates = $this->general->get_start_and_end_dates_of_month($range);
            $this->db->where('DATE(u.dtAddedDate) >=', $dates['start_date']);
            $this->db->where('DATE(u.dtAddedDate) <=', $dates['end_date']);
        }

        $this->db->from($this->table);
        $this->applyJoins();
        $i = 0;

        foreach ($this->column_search as $item) {
            if (isset($requestData['search']['value'])) {
                if ($i === 0) {
                    $this->db->group_start();
                    $this->db->like($item, $requestData['search']['value'], 'both');
                } else {
                    $this->db->or_like($item, $requestData['search']['value'], 'both');
                }

                if (count($this->column_search) - 1 == $i)
                    $this->db->group_end();
            }

            if (!is_array($requestData['search']) && !empty($requestData['search'])) {
                if ($i === 0) {
                    $this->db->group_start();
                    $this->db->like($item, $requestData['search'], 'both');
                } else {
                    $this->db->or_like($item, $requestData['search'], 'both');
                }

                if (count($this->column_search) - 1 == $i)
                    $this->db->group_end();
            }

            $i++;
        }

        if (isset($requestData['order'])) {
            $this->db->order_by($this->column_order[$requestData['order']['0']['column']], $requestData['order']['0']['dir']);
        } else if (isset($this->order_by)) {
            $this->db->order_by($this->order_col, $this->order_by);
        }
    }

    /**
     * Applies specified joins to the database query based on the configured join settings.
     * Checks for defined join configurations and applies them to the query using CodeIgniter's database join method.
     */
    private function applyJoins()
    {
        if (!empty($this->join_config) && is_array($this->join_config)) {
            foreach ($this->join_config as $join) {
                if (isset($join['table']) && isset($join['condition']) && isset($join['type'])) {
                    $this->db->join($join['table'], $join['condition'], $join['type']);
                }
            }
        }
    }

    /**
     * Fetches data based on DataTables request parameters.
     * Calls the query builder method to construct and retrieve paginated data according to DataTables pagination and limit criteria.
     * Returns the result set to be displayed in the DataTables.
     */
    public function get_datatables($requestData)
    {
        $this->_get_datatables_query($requestData);

        $length = isset($requestData['length']) ? $requestData['length'] : 0;
        $start = isset($requestData['start']) ? $requestData['start'] : 0;
        if ($length != -1)
            $this->db->limit($length, $start);
        $query = $this->db->get();
        return $query->result();
    }

    /**
     * Counts the total number of filtered records based on DataTables request parameters.
     * Constructs a query to retrieve filtered data and returns the count of the resulting records.
     */
    public function count_filtered($requestData)
    {
        $this->_get_datatables_query($requestData);
        $query = $this->db->get();
        return $query->num_rows();
    }

    /**
     * Counts the total number of records available in the specified table.
     * Constructs a query to count all the rows in the table and returns the total count of records.
     */
    public function count_all()
    {
        $this->db->from($this->table);
        $this->applyJoins();
        $this->db->where('u.iRecDeleted <> 1');
        $this->db->where('rm.vRoleCode', 'main_contractor');
        if ($this->session->userdata['vRoleCode'] == 'sub_admin') {
            $this->db->where('u.iAddedBy', $this->session->userdata['iUserId']);
        }
        return $this->db->count_all_results();
    }

    // Get devices associated with a specific admin user.
    public function get_device($iUserId)
    {
        $this->db->select('dm.vDeviceSerial,dm.vDeviceCode');
        $this->db->from('device_master dm');
        $this->db->where('dm.iRecDeleted <> 1');
        $this->db->where('dm.iAdminId', $iUserId);
        $query = $this->db->get();
        $result = $query->result_array();
        return $result;
    }

    //  Get jobsites associated with a specific admin user.
    public function get_jobsite($iUserId)
    {
        $this->db->select('j.vJobSiteName,j.vJobsiteCode');
        $this->db->from('jobsite j');
        $this->db->where('j.iRecDeleted <> 1');
        $this->db->where('j.iAdminId', $iUserId);
        $query = $this->db->get();
        $result = $query->result_array();
        return $result;
    }

    // Get users (supervisors and workers) associated with a specific admin user.
    public function get_user($iUserId)
    {
        $this->db->select('um.vEmailId,um.vPhoneNumber,um.vFullName,rm.vRoleName');
        $this->db->from('user_master um');
        $this->db->join('role_master rm', 'rm.iRoleId = um.iRoleId', 'left');
        $this->db->group_start();
        $this->db->where('rm.vRoleCode', 'supervisor');
        $this->db->or_where('rm.vRoleCode', 'worker');
        $this->db->group_end();
        $this->db->where('um.iRecDeleted <> 1');
        $this->db->where('um.iAdminId', $iUserId);
        $query = $this->db->get();
        $result = $query->result_array();
        return $result;
    }

    // Get subcontractors associated with a specific admin user.
    public function get_sub_contractor($iUserId)
    {
        $this->db->select('um.vPhoneNumber,um.vFullName');
        $this->db->from('user_master um');
        $this->db->join('role_master rm', 'rm.iRoleId = um.iRoleId', 'left');
        $this->db->where('rm.vRoleCode', 'sub_contractor');
        $this->db->where('um.iRecDeleted <> 1');
        $this->db->where('um.iAdminId', $iUserId);
        $query = $this->db->get();
        $result = $query->result_array();
        return $result;
    }

    // Get admins associated with a specific admin user.
    public function get_admin($iUserId)
    {
        $this->db->select('um.vPhoneNumber,um.vFullName');
        $this->db->from('user_master um');
        $this->db->join('role_master rm', 'rm.iRoleId = um.iRoleId', 'left');
        $this->db->where('rm.vRoleCode', 'admin');
        $this->db->where('um.iRecDeleted <> 1');
        $this->db->where('um.iAdminId', $iUserId);
        $query = $this->db->get();
        $result = $query->result_array();
        return $result;
    }
}
