<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Device_log_model extends CI_Model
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
        $this->table = 'device_log dl';
        $this->columns = [
            'dl.iDeviceId',
            'dl.vActivityName',
            'dl.tJson',
            'um.vFullName',
            'dm.vDeviceSerial',
            'dl.dtAddedDate'
        ];


        $this->primary_id = 'iDeviceLogId';
        $this->columns_list = implode(',', $this->columns);
        $this->column_search = ['vActivityName', 'tJson', 'dl.dtAddedDate'];
        $this->column_order = [null, null, null, 'dtAddedDate'];
        $this->order_col = 'iDeviceLogId';
        $this->order_by = 'DESC';
        $this->join_config = [
            [
                'table' => 'device_master as dm',
                'condition' => 'dm.iDeviceId = dl.iDeviceId',
                'type' => 'LEFT'
            ],
            [
                'table' => 'user_master as um',
                'condition' => 'um.iUserId = dl.iAddedBy',
                'type' => 'LEFT'
            ]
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
                "data" => "vActivityName",
                "orderable" => false,
                "searchable" => true,
                "width" => "6%",
                "className" => "text-center"
            ],
            [
                "data" => "vFullName",
                "orderable" => false,
                "searchable" => false,
                "width" => "6%",
                "className" => "text-center"
            ],
            [
                "data" => "changes",
                "orderable" => false,
                "searchable" => false,
                "width" => "16%",
                "className" => "text-center"
            ],
            [
                "data" => "dtAddedDate",
                "orderable" => true,
                "searchable" => true,
                "width" => "6%",
                "className" => "text-center"
            ],
        ];
        $columnsJson = json_encode($columns);

        return $columnsJson;
    }

    /**
     * Get datatables query.
     *
     * @param array $requestData Request data.
     * @param int $id Device ID.
     * @return void
     */
    private function _get_datatables_query($requestData, $id)
    {
        $this->db->select($this->columns_list);
        $this->db->from($this->table);
        $this->db->where('dl.iDeviceId', $id);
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
    public function get_datatables($requestData, $id)
    {
        $this->_get_datatables_query($requestData, $id);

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
    public function count_filtered($requestData, $id)
    {
        $this->_get_datatables_query($requestData, $id);
        $query = $this->db->get();
        return $query->num_rows();
    }

    /**
     * Counts the total number of records available in the specified table.
     * Constructs a query to count all the rows in the table and returns the total count of records.
     */
    public function count_all($id)
    {
        $this->db->from($this->table);
        $this->applyJoins();
        $this->db->where('dl.iDeviceId', $id);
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
}
