<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Contractor_reports_model extends CI_Model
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
            'u.vVendorName',
            'u.vPhoneNumber',
            'u.iTrackingDeviceId',
            'u.iRoleId',
            'u.dtLastLogin',
            '(SELECT COUNT(j.iJobsiteId) FROM jobsite j WHERE FIND_IN_SET( u.iUserId,j.vSubContractor) > 0 AND j.iRecDeleted <> 1 AND u.iRecDeleted <> 1 ) as jobsitecount',
            '(SELECT COUNT(ud.iUserId) FROM user_details ud RIGHT JOIN user_master um ON um.iUserId = ud.iUserId LEFT JOIN role_master rm ON rm.iRoleId=um.iRoleId WHERE ud.iSubContractorId =  u.iUserId AND ud.iRecDeleted <> 1 AND (rm.vRoleCode="worker" OR rm.vRoleCode="supervisor")) as userscount',
        ];

        $this->primary_id = 'u.iUserId';
        $this->columns_list = implode(',', $this->columns);
        $this->column_search = ['u.vVendorName', 'u.vPhoneNumber'];
        $this->column_order = [null, 'u.vVendorName', null, null];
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
                "data" => "vVendorName",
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
            [
                "data" => "iUserId",
                "orderable" => false,
                "searchable" => false,
                "width" => "10%",
                "className" => "text-center"
            ],
            [
                "data" => "users",
                "orderable" => false,
                "searchable" => false,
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
        $this->applyJoins();
        $this->db->where('u.iRecDeleted <> 1');
        $this->db->where('rm.vRoleCode', 'sub_contractor');
        if ($this->session->userdata('vRoleCode') == 'main_contractor') {
            $this->db->where('u.iAddedBy', $this->session->userdata('iUserId'));
        } elseif ($this->session->userdata('vRoleCode') == 'admin') {
            $this->db->where('u.iAdminId', $this->session->userdata('iAddedBy'));
        }

        $filterData = $this->session->userdata('contractor_reports');
        if (!empty($filterData) && isset($filterData['range'])) {
            $range = $filterData['range'];
            $dates = $this->general->get_start_and_end_dates_of_month($range);
            $this->db->where('DATE(u.dtAddedDate) >=', $dates['start_date']);
            $this->db->where('DATE(u.dtAddedDate) <=', $dates['end_date']);
        }

        $this->db->from($this->table);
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
        $this->db->where('rm.vRoleCode', 'sub_contractor');
        if ($this->session->userdata('vRoleCode') == 'main_contractor') {
            $this->db->where('u.iAddedBy', $this->session->userdata('iUserId'));
        } elseif ($this->session->userdata('vRoleCode') == 'admin') {
            $this->db->where('u.iAdminId', $this->session->userdata('iAddedBy'));
        }
        return $this->db->count_all_results();
    }

    /**
     * Retrieves specific data based on the provided ID.
     * Constructs a query to select specified columns from the table
     * where the primary ID matches the given ID and returns a single row as an associative array.
     * 
     * @param int $id The ID used to fetch the specific data.
     * @return array An associative array containing the retrieved row data.
     */
    public function get_data($id)
    {
        $this->db->select($this->columns_list);
        $this->db->where($this->primary_id, $id);
        $this->db->from($this->table);
        $this->applyJoins();
        $query = $this->db->get();
        return $query->row_array();
    }


    /**
     * Adds new data to the table.
     * Inserts the provided data into the specified table.
     * 
     * @param array $data An associative array containing data to be added to the table.
     */
    public function add($data)
    {
        $this->db->insert('user_master', $data);
        return $this->db->insert_id();
    }

    /**
     * Updates data in the table based on a given condition.
     * Updates rows in the table based on the provided data and WHERE condition.
     * 
     * @param array $data An associative array containing data to be updated.
     * @param array $where An associative array representing the WHERE condition for the update.
     */
    public function update($data, $where)
    {
        $this->db->update('user_master', $data, $where);
    }

    // Get the list of jobsites assigned to a specific subcontractor user.
    public function get_jobsite($iUserId)
    {
        $this->db->select('j.vJobSiteName,j.vJobsiteCode');
        $this->db->from('jobsite j');
        $this->db->where('j.iRecDeleted <> 1');
        $this->db->where("FIND_IN_SET('$iUserId',j.vSubContractor) >", 0);
        $query = $this->db->get();
        $result = $query->result_array();
        return $result;
    }

    // Get user details (supervisors and workers) associated with a subcontractor.
    public function get_user($iUserId)
    {
        $this->db->select('um.vEmailId,um.vPhoneNumber,um.vFullName,rm.vRoleName');
        $this->db->from('user_master um');
        $this->db->join('role_master rm', 'rm.iRoleId = um.iRoleId', 'left');
        $this->db->join('user_details ud', 'ud.iUserId = um.iUserId', 'left');
        $this->db->group_start();
        $this->db->where('rm.vRoleCode', 'supervisor');
        $this->db->or_where('rm.vRoleCode', 'worker');
        $this->db->group_end();
        $this->db->where('ud.iSubContractorId', $iUserId);
        $this->db->where('um.iRecDeleted <> 1');
        $this->db->where('ud.iRecDeleted <> 1');
        $query = $this->db->get();
        $result = $query->result_array();
        return $result;
    }
}
