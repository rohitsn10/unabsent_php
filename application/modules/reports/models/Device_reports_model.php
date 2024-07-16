<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Device_reports_model extends CI_Model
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
        $this->table = 'device_master as dm';
        $this->columns = [
            'dm.iDeviceId',
            'dm.vDeviceCode',
            'dm.vDeviceSerial',
            'dm.vBatteryPercentage',
            'dm.iAdminId',
            'u.vFullName',
        ];

        $this->primary_id = 'dm.iDeviceId';
        $this->columns_list = implode(',', $this->columns);
        $this->column_search = ['dm.vDeviceCode','dm.vDeviceSerial'];
        $this->column_order = [null, 'dm.vDeviceCode', 'dm.vDeviceSerial',null, null];
        $this->order_col = 'dm.iDeviceId';
        $this->order_by = 'DESC';
        $this->join_config = [
            [
                'table' => 'user_master as u',
                'condition' => 'u.iTrackingDeviceId = dm.iDeviceId',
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
                "data" => "vDeviceCode",
                "orderable" => true,
                "searchable" => true,
                "width" => "10%",
                "className" => "text-center"
            ],
            [
                "data" => "vDeviceSerial",
                "orderable" => true,
                "searchable" => true,
                "width" => "10%",
                "className" => "text-center"
            ],
            [
                "data" => "vFullName",
                "orderable" => false,
                "searchable" => false,
                "width" => "10%",
                "className" => "text-center"
            ],
            // [
            //     "data" => "vBatteryPercentage",
            //     "orderable" => false,
            //     "searchable" => false,
            //     "width" => "10%",
            //     "className" => "text-center"
            // ],
            // [
            //     "data" => "no_of_time_device_switched_off",
            //     "orderable" => false,
            //     "searchable" => false,
            //     "width" => "10%",
            //     "className" => "text-center"
            // ],
        ];
        $columnsJson = json_encode($columns);

        return $columnsJson;
    }

    /**
     * Constructs and prepares the database query for DataTables based on provided search and ordering parameters.
     * Handles searching, ordering, and applying joins to fetch data for the DataTables display.
     */
    private function _get_datatables_query($requestData, $id)
    {
        $this->db->select($this->columns_list);
        $this->db->where('dm.iRecDeleted <> 1');

        $filterData = $this->session->userdata('device_reports');
        if (!empty($filterData) && isset($filterData['range'])) {
            $range = $filterData['range'];
            $dates = $this->general->get_start_and_end_dates_of_month($range);
            $this->db->where('DATE(dm.dtAddedDate) >=', $dates['start_date']);
            $this->db->where('DATE(dm.dtAddedDate) <=', $dates['end_date']);
        }

        if ($this->session->userdata('vRoleCode') == 'main_contractor') {
            $this->db->where('dm.iAdminId', $this->session->userdata('iUserId'));
        }elseif($this->session->userdata('vRoleCode') == 'admin') {
            $this->db->where('dm.iAdminId', $this->session->userdata('iAddedBy'));
        }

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
    public function get_datatables($requestData, $id = 0)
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
    public function count_filtered($requestData, $id = 0)
    {
        $this->_get_datatables_query($requestData, $id);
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
        $this->db->where('dm.iRecDeleted <> 1');
        if ($this->session->userdata('vRoleCode') == 'main_contractor') {
            $this->db->where('dm.iAdminId', $this->session->userdata('iUserId'));
        }elseif($this->session->userdata('vRoleCode') == 'admin') {
            $this->db->where('dm.iAdminId', $this->session->userdata('iAddedBy'));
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
}
