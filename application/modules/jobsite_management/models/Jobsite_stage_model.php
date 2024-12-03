<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Jobsite_stage_model extends CI_Model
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
        $this->table = 'job_status';
        $this->columns = [
            'iJobStatusId',
            'iUserId',
            'vJobName',
            'eStatus',
            'dtAddedDate',
            'iAddedBy',
            'iAdminId'
        ];

        $this->primary_id = 'iJobStatusId';
        $this->columns_list = implode(',', $this->columns);
        $this->column_search = ['vJobName', 'eStatus', 'dtAddedDate'];
        $this->column_order = [null, 'vJobName',  'eStatus', null, null];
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
                "data" => "vJobName",
                "orderable" => true,
                "searchable" => true,
                "width" => "10%",
                "className" => "text-center"
            ],
            [
                "data" => "eStatus",
                "orderable" => true,
                "searchable" => true,
                "width" => "10%",
                "className" => "text-center"
            ],
            [
                "data" => "dtAddedDate",
                "orderable" => false,
                "searchable" => false,
                "width" => "10%",
                "className" => "text-center"
            ],
            [
                "data" => "action",
                "orderable" => false,
                "searchable" => false,
                "width" => "5%",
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
        $this->db->where('iRecDeleted <> 1');
        if ($this->session->userdata('vRoleCode') == 'main_contractor') {
            $this->db->where('iAddedBy', $this->session->userdata('iUserId'));
        } elseif ($this->session->userdata('vRoleCode') == 'admin') {
            $this->db->where('iAddedBy', $this->session->userdata('iAddedBy'));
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
     * Checks if a jobsite stage name is unique for the current user, excluding a given job status ID.
     *
     * @param array $requestData The request data containing the job name.
     * @param int $id The ID of the job status to exclude from the check.
     * @return int The number of rows matching the job name for the current user.
     */
    public function jobsiteStage_check($requestData, $id)
    {
        $this->db->select('vJobName');
        $this->db->where('vJobName', $requestData['vJobName']);
        $this->db->where('iAddedBy', $this->session->userdata('iUserId'));
        if (!empty($id) && $id != 0) {
            $this->db->where_not_in('iJobStatusId', $id);
        }
        $query = $this->db->get('job_status');

        $rows = $query->num_rows();
        return $rows;
    }
}
