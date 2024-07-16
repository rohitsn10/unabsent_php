<?php
defined('BASEPATH') or exit('No direct script access allowed');

class System_emails_model extends CI_Model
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
        $this->table = 'email_template';
        $this->columns = [
            'iEmailTemplateId',
            'vEmailCode',
            'vEmailTitle',
            'vFromName',
            'vFromEmail',
            'vCcEmail',
            'vBccEmail',
            'vEmailSubject',
            'tEmailMessage',
            'eStatus',
            'iRecDeleted',
            'iAddedBy',
            'dtAddedDate'
        ];

        $this->primary_id = 'iEmailTemplateId';
        $this->columns_list = implode(',', $this->columns);
        $this->column_search = ['vEmailTitle',  'vEmailCode', 'vFromName', 'eStatus'];
        $this->column_order = ['vEmailTitle',  'vEmailCode', 'vFromName', 'eStatus'];
        $this->order_col = 'dtAddedDate';
        $this->order_by = 'ASC';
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
                "data" => "vEmailTitle",
                "orderable" => true,
                "searchable" => true,
                "width" => "30%",
                "className" => "text-left"
            ],
            [
                "data" => "vEmailCode",
                "orderable" => true,
                "searchable" => true,
                "width" => "30%",
                "className" => "text-center"
            ],
            [
                "data" => "vFromName",
                "orderable" => false,
                "searchable" => false,
                "width" => "10%",
                "className" => "text-center"
            ],
            [
                "data" => "eStatus",
                "orderable" => true,
                "searchable" => true,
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
        $this->db->select("et.iEmailTemplateId, et.vEmailCode, et.vEmailTitle, et.vFromName, et.vFromEmail, et.vCcEmail, et.vBccEmail, et.vEmailSubject, et.tEmailMessage, et.eStatus, et.iRecDeleted, et.iAddedBy, et.dtAddedDate, GROUP_CONCAT(etv.vVarName) as email_var");
        $this->db->join("email_template_vars etv", "etv.iEmailTemplateId = et.iEmailTemplateId", "left");
        $this->db->where("et.iEmailTemplateId", $id);
        $this->db->where('et.iRecDeleted <> 1');
        $this->db->from("email_template et");
        $this->db->group_by("etv.iEmailTemplateId");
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
        $this->db->update($this->table, $data, $where);
    }

    /**
     * Deletes a record from the 'email_template_vars' table based on the provided ID.
     *
     * @param int $iEmailTemplateId The ID of the email template to delete.
     */
    public function delete($iEmailTemplateId)
    {
        $this->db->where('iEmailTemplateId', $iEmailTemplateId);
        $this->db->delete('email_template_vars');
    }

    /**
     * Inserts multiple records into the 'email_template_vars' table.
     *
     * @param array $email_var_arr An array of associative arrays representing email template variables to be inserted.
     * @return int The ID of the first inserted record, or 0 if no records were inserted.
     */
    public function insert_var($email_var_arr)
    {
        $this->db->insert_batch("email_template_vars", $email_var_arr);
        return $this->db->insert_id();
    }
}
