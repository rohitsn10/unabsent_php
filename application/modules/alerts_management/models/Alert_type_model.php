<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Alert_type_model extends CI_Model
{
    private $table = '';
    private $columns = [];
    private $columns_list;
    private $order_col = '';
    private $order_by = '';
    private $column_order = [];
    private $column_search = [];
    private $primary_id = '';

    public function __construct()
    {
        $this->table = 'alert_type_master';
        $this->columns = [
            'iAlertTypeId',
            'vAlertTypeName',
            'vTypeColor',
            'eStatus',
            'dtAddedDate',
            'iAddedBy'
        ];

        $this->primary_id = 'iAlertTypeId';
        $this->columns_list = implode(',', $this->columns);
        $this->column_search = ['vAlertTypeName',  'eStatus', 'dtAddedDate'];
        $this->column_order = [null, 'vAlertTypeName', null, 'eStatus', 'dtAddedDate', null];
        $this->order_col = 'iAddedBy';
        $this->order_by = 'DESC';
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
                "data" => "vAlertTypeName",
                "orderable" => true,
                "searchable" => true,
                "width" => "30%",
                "className" => "text-center"
            ],
            // [
            //     "data" => "vTypeColor",
            //     "orderable" => false,
            //     "searchable" => false,
            //     "width" => "10%",
            //     "className" => "text-center"
            // ],
            [
                "data" => "eStatus",
                "orderable" => true,
                "searchable" => true,
                "width" => "15%",
                "className" => "text-center"
            ],
            [
                "data" => "dtAddedDate",
                "orderable" => true,
                "searchable" => true,
                "width" => "15%",
                "className" => "text-center"
            ],
            [
                "data" => "action",
                "orderable" => false,
                "searchable" => false,
                "width" => "15%",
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
        $this->db->from($this->table);
        $this->db->where('iRecDeleted <> 1');
        if ($this->session->userdata('vRoleCode') == 'superadmin' || $this->session->userdata('vRoleCode') == 'sub_admin') {
            $this->db->where("iAddedBy", 0);
        } elseif ($this->session->userdata('vRoleCode') == 'main_contractor') {
            $this->db->group_start();
            $this->db->or_where("iAddedBy", $this->session->userdata('iUserId'));
            $this->db->or_where("iAddedBy", 0);
            $this->db->group_end();
        } else {
            $this->db->group_start();
            $this->db->or_where("iAddedBy", $this->session->userdata('iAddedBy'));
            $this->db->or_where("iAddedBy", $this->session->userdata('iUserId'));
            $this->db->or_where("iAddedBy", 0);
            $this->db->group_end();
        }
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
        if ($this->session->userdata('vRoleCode') == 'superadmin' || $this->session->userdata('vRoleCode') == 'sub_admin') {
            $this->db->where("iAddedBy", 0);
        } elseif ($this->session->userdata('vRoleCode') == 'main_contractor') {
            $this->db->group_start();
            $this->db->or_where("iAddedBy", $this->session->userdata('iUserId'));
            $this->db->or_where("iAddedBy", 0);
            $this->db->group_end();
        } else {
            $this->db->group_start();
            $this->db->or_where("iAddedBy", $this->session->userdata('iAddedBy'));
            $this->db->or_where("iAddedBy", $this->session->userdata('iUserId'));
            $this->db->or_where("iAddedBy", 0);
            $this->db->group_end();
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
        $this->db->where('iRecDeleted <> 1');
        $this->db->from($this->table);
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
        $this->db->insert($this->table, $data);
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
        $this->db->update($this->table, $data, $where);
    }

    /**
     * Retrieves the number of alerts associated with the specified alert type ID.
     * 
     * @param int $id The alert type ID to check for associated alerts.
     * @return int The number of alerts associated with the specified alert type ID.
     */
    public function get_delete_popup($id)
    {
        $this->db->from('alert');
        $this->db->where('iAlertTypeId', $id);
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get();
        return $query->num_rows();
    }

    public function alert_type_check($requestData, $id)
    {
        $this->db->select('vAlertTypeName');
        $this->db->where('vAlertTypeName', $requestData['vAlertTypeName']);
        $this->db->where('iAddedBy', $this->session->userdata('iUserId'));
        if (!empty($id) && $id != 0) {
            $this->db->where_not_in('iAlertTypeId', $id);
        }
        $query = $this->db->get('alert_type_master');
        $rows = $query->num_rows();
        return $rows;
    }
}
