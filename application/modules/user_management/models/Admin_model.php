<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Admin_model extends CI_Model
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
            'u.vEmailId',
            'u.vPhoneNumber',
            'u.vProfileImage',
            'u.eStatus',
            'u.iRoleId',
            'vRoleName',
            'u.dtLastLogin'
        ];

        $this->primary_id = 'u.iUserId';
        $this->columns_list = implode(',', $this->columns);
        $this->column_search = ['u.vFullName', 'u.vEmailId', 'u.vPhoneNumber', 'u.eStatus'];
        $this->column_order = [null, null, 'u.vFullName', 'u.vEmailId', 'u.vPhoneNumber', 'u.eStatus', null, null];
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
                "width" => "15%",
                "className" => "text-center"
            ],
            [
                "data" => "vEmailId",
                "orderable" => true,
                "searchable" => true,
                "width" => "20%",
                "className" => "text-center"
            ],
            [
                "data" => "vPhoneNumber",
                "orderable" => false,
                "searchable" => true,
                "width" => "15%",
                "className" => "text-center"
            ],
            [
                "data" => "eStatus",
                "orderable" => false,
                "searchable" => false,
                "width" => "8%",
                "className" => "text-center"
            ],
            [
                "data" => "action",
                "orderable" => false,
                "searchable" => false,
                "width" => "8%",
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
        $this->db->where('rm.vRoleCode', 'admin');
        $this->db->where('u.iAddedBy',$this->session->userdata('iUserId'));

        $this->db->from($this->table);
        $i = 0;

        $this->applyJoins();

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
        $this->db->where('u.iRecDeleted <> 1');
        $this->db->where('rm.vRoleCode', 'admin');
        $this->db->where('u.iAddedBy',$this->session->userdata('iUserId'));
        $this->applyJoins();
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

    /**
     * Checks if an email exists in the 'user' table except for a specified ID.
     *
     * @param array $requestData The request data containing email.
     * @param int $id The ID to be excluded while checking.
     * @return int Returns the number of rows found with the given email.
     */
    public function email_check($requestData, $id)
    {
        $this->db->select('vEmailId');
        $this->db->where('vEmailId', $requestData['vEmailId']);
        if (!empty($id) && $id != 0) {
            $this->db->where_not_in('iUserId', $id);
        }
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get('user_master ');
        $rows = $query->num_rows();

        return $rows;
    }

    /**
     * Checks if an mobile exists in the 'user' table except for a specified ID.
     *
     * @param array $requestData The request data containing email.
     * @param int $id The ID to be excluded while checking.
     * @return int Returns the number of rows found with the given email.
     */
    public function mobile_check($requestData, $id)
    {
        $this->db->select('vPhoneNumber');
        $this->db->where('vPhoneNumber', $requestData['vPhoneNumber']);
        if (!empty($id) && $id != 0) {
            $this->db->where_not_in('iUserId', $id);
        }
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get('user_master');
        $rows = $query->num_rows();

        return $rows;
    }

    /**
     * Updates the status of multiple users based on provided status and selected IDs.
     *
     * @param string $status The status to be updated for selected users.
     * @param array $selectedIds The array containing IDs of selected users.
     * @return bool Returns true on successful status update.
     */
    public function bulk_update_status($status, $selectedIds)
    {
        $this->db->set('eStatus', $status);
        $this->db->where_in('iUserId', $selectedIds);
        $this->db->update('user_master');
        return true;
    }

    // To get users data based on iUserId
    public function get_user_data($id)
    {
        $this->db->select('*');
        $this->db->from('user_master');
        $this->db->where('iUserId', $id);
        $query = $this->db->get();
        return $query->row_array();
    }

}
