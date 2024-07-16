<?php
defined('BASEPATH') or exit('No direct script access allowed');

class User_log_model extends CI_Model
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
        $this->table = 'activity_log al';
        $this->columns = [
            'al.iEntityId',
            'al.vEntityAction',
            'al.tEntityJson',
            'um.vFullName',
            'al.dtAddedDate',
        ];


        $this->primary_id = 'iActivityId';
        $this->columns_list = implode(',', $this->columns);
        $this->column_search = ['vEntityAction', 'tEntityJson', 'al.dtAddedDate'];
        $this->column_order = [null, null, null, 'dtAddedDate'];
        $this->order_col = 'iActivityId';
        $this->order_by = 'DESC';
        $this->join_config = [
            [
                'table' => 'user_master as um',
                'condition' => 'um.iUserId = al.iAddedBy',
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
                "data" => "vEntityAction",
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

    private function _get_datatables_query($requestData, $id)
    {
        $this->db->select($this->columns_list);
        $this->db->from($this->table);
        $this->db->where('al.iEntityId', $id);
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
        $this->db->where('al.iEntityId', $id);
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

    // Retrieves the full name of a user based on user ID.
    public function get_name($user_id)
    {
        $this->db->select('vFullName');
        $this->db->from('user_master');
        $this->db->where('iUserId', $user_id);
        $query = $this->db->get();
        $result = $query->row_array();
        return isset($result['vFullName']) ? $result['vFullName'] : '---';
    }

    // Retrieves the device serial based on device ID.
    public function get_device_name($device_id)
    {
        $this->db->select('vDeviceSerial');
        $this->db->from('device_master');
        $this->db->where('iDeviceId', $device_id);
        $query = $this->db->get();
        $result = $query->row_array();
        return isset($result['vDeviceSerial']) ? $result['vDeviceSerial'] : 0;
    }

    //  Retrieves the name of a country based on country ID.
    public function get_country_name($id)
    {
        $this->db->select('name');
        $this->db->from('countries');
        $this->db->where('id', $id);
        $query = $this->db->get();
        $result = $query->row_array();
        return isset($result['name']) ? $result['name'] : '---';
    }
    // Retrieves the name of a state based on state ID.
    public function get_state_name($id)
    {
        $this->db->select('name');
        $this->db->from('states');
        $this->db->where('id', $id);
        $query = $this->db->get();
        $result = $query->row_array();
        return isset($result['name']) ? $result['name'] : '---';
    }

    // Retrieves the name of a city based on city ID.
    public function get_city_name($id)
    {
        $this->db->select('name');
        $this->db->from('cities');
        $this->db->where('id', $id);
        $query = $this->db->get();
        $result = $query->row_array();
        return isset($result['name']) ? $result['name'] : '---';
    }

    // Retrieves the names of jobsites based on jobsite IDs.
    public function get_jobsite_name($ids)
    {
        $this->db->select('GROUP_CONCAT(vJobSiteName) as name');
        $this->db->from('jobsite');
        $this->db->where_in('iJobsiteId', $ids);
        $query = $this->db->get();
        $result = $query->row_array();
        return isset($result['name']) ? $result['name'] : '---';
    }
}
