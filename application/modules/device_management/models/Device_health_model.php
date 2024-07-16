<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Device_health_model extends CI_Model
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
        $this->table = 'device_master';
        $this->columns = [
            'iDeviceId',
            'vDeviceCode',
            'vDeviceSerial',
            'vBatteryPercentage',
            'dtAddedDate',
            'iAddedBy',
            'dtModifiedDate',
            'iModifiedBy',
            'iRecDeleted',
        ];


        $this->primary_id = 'iDeviceId';
        $this->columns_list = implode(',', $this->columns);
        $this->column_search = ['vDeviceCode', 'vDeviceSerial', 'vBatteryPercentage'];
        $this->column_order = [null, 'vDeviceCode', 'vDeviceSerial', null];
        $this->order_col = 'dtAddedDate';
        $this->order_by = 'DESC';
        $this->join_config = [];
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
            // [
            //     "data" => "vBatteryPercentage",
            //     "orderable" => true,
            //     "searchable" => true,
            //     "width" => "6%",
            //     "className" => "text-center"
            // ],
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
        $this->db->where('iRecDeleted <> 1');
        if ($this->session->userdata('vRoleCode') == 'main_contractor') {
            $this->db->where('iAdminId', $this->session->userdata('iUserId'));
        } elseif ($this->session->userdata('vRoleCode') == 'admin') {
            $this->db->where('iAdminId', $this->session->userdata('iAddedBy'));
        } elseif ($this->session->userdata('vRoleCode') == 'sub_contractor') {
            $this->db->where('iSubContractorId', $this->session->userdata('iUserId'));
        }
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
        $this->db->where('iRecDeleted <> 1');
        if ($this->session->userdata('vRoleCode') == 'main_contractor') {
            $this->db->where('iAdminId', $this->session->userdata('iUserId'));
        } elseif ($this->session->userdata('vRoleCode') == 'admin') {
            $this->db->where('iAdminId', $this->session->userdata('iAddedBy'));
        } elseif ($this->session->userdata('vRoleCode') == 'sub_contractor') {
            $this->db->where('iSubContractorId', $this->session->userdata('iUserId'));
        }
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
    // Inserts device data into the database.
    public function add($data)
    {
        $this->db->insert('device_master', $data);
        return $this->db->insert_id();
    }
    // Updates device data in the database.
    public function update($data, $where)
    {
        $this->db->update('device_master', $data, $where);
    }
    //  Retrieves details of a specific device.
    public function getDeviceDetails($deviceId)
    {
        $this->db->select('dm.iDeviceId, dm.vDeviceCode, dm.vDeviceSerial, dm.vIpAddress, dm.vSimNumber,dm.vClientIp,dm.vPhoneNumber,dm.vBatteryPercentage,um.vFullName as main_contractor,um2.vFullName as assigned_user, rm.vRoleName');
        $this->db->from('device_master as dm');
        $this->db->join("user_master um", "um.iUserId = dm.iAdminId AND um.iRecDeleted <> 1", 'left');
        $this->db->join("user_master um1", "um1.iUserId = dm.iSubContractorId AND um1.iRecDeleted <> 1", 'left');
        $this->db->join("user_master um2", "um2.iTrackingDeviceId = dm.iDeviceId AND um2.iRecDeleted <> 1", 'left');
        $this->db->join("role_master rm", "rm.iRoleId = um2.iRoleId", 'left');
        $this->db->where('dm.iDeviceId', $deviceId);
        $query = $this->db->get();
        return $query->row_array();
    }
    //  Retrieves the log of activities for a specific device.
    public function getDeviceLog($deviceId)
    {
        $this->db->select('dl.iDeviceId, dl.vActivityName, dl.tJson, um.vFullName,dm.vDeviceSerial');
        $this->db->from('device_log as dl');
        $this->db->join('device_master dm', 'dm.iDeviceId = dl.iDeviceId', 'left');
        $this->db->join('user_master um', 'um.iUserId = dl.iAddedBy', 'left');
        $this->db->where('dl.iDeviceId', $deviceId);
        $this->db->limit(10);
        $query = $this->db->get();
        return $query->result_array();
    }
}
