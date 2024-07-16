<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Device_model extends CI_Model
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
        $this->table = 'device_master dm';
        $this->columns = [
            'dm.iDeviceId',
            'dm.vDeviceCode',
            'dm.vDeviceSerial',
            'dm.vBatteryPercentage',
            'dm.dtAddedDate',
            'dm.iAddedBy',
            'dm.dtModifiedDate',
            'dm.iModifiedBy',
            'dm.iRecDeleted',
            'dm.iAdminId',
            'um.vFullName',
            'dm.vIpAddress',
            'dm.vSimNumber',
            'dm.vPhoneNumber'
        ];


        $this->primary_id = 'dm.iDeviceId';
        $this->columns_list = implode(',', $this->columns);
        $this->column_search = ['dm.vDeviceCode', 'dm.vDeviceSerial'];
        $this->column_order = [null, 'dm.vDeviceCode', 'dm.vDeviceSerial', null];
        $this->order_col = 'dm.dtAddedDate';
        $this->order_by = 'DESC';
        $this->join_config = [
            [
                'table' => 'user_master as um',
                'condition' => 'um.iUserId = dm.iAdminId',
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
                "width" => "2%",
                "className" => "text-center"
            ],
            [
                "data" => "vDeviceCode",
                "orderable" => true,
                "searchable" => true,
                "width" => "6%",
                "className" => "text-center"
            ],
            [
                "data" => "vDeviceSerial",
                "orderable" => true,
                "searchable" => true,
                "width" => "6%",
                "className" => "text-center"
            ],
            [
                "data" => "action",
                "orderable" => false,
                "searchable" => false,
                "width" => "2%",
                "className" => "text-center"
            ],
        ];
        $columnsJson = json_encode($columns);

        return $columnsJson;
    }

    private function _get_datatables_query($requestData)
    {
        $this->db->select($this->columns_list);
        $this->db->from($this->table);
        $this->db->where('dm.iRecDeleted <> 1');
        $this->db->where('dm.iAddedBy', $this->session->userdata('iUserId'));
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
        $this->db->where('dm.iRecDeleted <> 1');
        $this->db->where('dm.iAddedBy', $this->session->userdata('iUserId'));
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
        $this->db->from($this->table);
        $this->db->where($this->primary_id, $id);
        $this->applyJoins();
        $query = $this->db->get();
        return $query->row_array();
    }

    /**
     * Adds a new device record to the database.
     *
     * @param array $data An array containing the data to be inserted into the device_master table.
     * @return int The ID of the inserted device record.
     */
    public function add($data)
    {
        $this->db->insert('device_master', $data);
        return $this->db->insert_id();
    }

    public function update($data, $where)
    {
        $this->db->update('device_master', $data, $where);
        return true;
    }

    /**
     * Checks if a device serial number already exists in the database.
     * Queries the database to find any record with the provided device serial number.
     * Optionally excludes a specific device ID from the check to allow updates.
     *
     * @param array $requestData An array containing the request data, including the device serial number.
     * @param int $id The ID of the device (optional). If provided, the device with this ID will be excluded from the check.
     * @return int The number of rows found with the provided device serial number.
     */
    public function deviceSerial_check($requestData, $id)
    {
        $this->db->select('vDeviceSerial');
        $this->db->where('vDeviceSerial', $requestData['vDeviceSerial']);
        if (!empty($id) && $id != 0) {
            $this->db->where_not_in('iDeviceId', $id);
        }
        $query = $this->db->get('device_master');
        $rows = $query->num_rows();
        return $rows;
    }

    /**
     * Retrieves the list of admins.
     * Queries the database to fetch the user IDs and full names of admins.
     * Filters the admins based on their role code and ensures they are not marked as deleted.
     * Returns an array containing the user IDs and full names of admins.
     *
     * @return array An array containing the user IDs and full names of admins.
     */

    public function get_main_contractor()
    {
        $this->db->select('um.iUserId,um.vFullName');
        $this->db->from('user_master um');
        $this->db->join('role_master rm', 'rm.iRoleId = um.iRoleId', 'left');
        $this->db->where('rm.vRoleCode', 'main_contractor');
        $this->db->where('um.iRecDeleted <> 1');
        $query = $this->db->get();
        return $query->result_array();
    }
}
