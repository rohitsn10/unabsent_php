<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Tracking_log_details_model extends CI_Model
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
        $this->table = 'attendance as a';
        $this->columns = [
            'a.iAttendanceId',
            'a.dInDate',
            'a.tInTime',
            'a.tOutTime',
            'a.fTotalHours',
            'u.iUserId',
            'u.vFullName',
            'j.vJobSiteName as in_jobsite_name',
            'j.iJobsiteId as in_jobsite',
            'j1.iJobsiteId as out_jobsite',
            'j1.vJobSiteName as out_jobsite_name',
            'a.iDeviceId'
        ];

        $this->primary_id = 'a.iAttendanceId';
        $this->columns_list = implode(',', $this->columns);
        $this->column_search = ['a.dInDate','j.vJobSiteName'];
        $this->column_order = [null,'a.dInDate', 'j.vJobSiteName', null, null];
        $this->order_col = 'a.iAttendanceId';
        $this->order_by = 'DESC';
        $this->join_config = [
            [
                'table' => 'user_master as u',
                'condition' => 'u.iUserId = a.iUserId',
                'type' => 'LEFT'
            ],
            [
                'table' => 'jobsite as j',
                'condition' => 'j.iJobsiteId = a.iInJobsiteId',
                'type' => 'LEFT'
            ],
            [
                'table' => 'jobsite as j1',
                'condition' => 'j1.iJobsiteId = a.iOutJobsiteId',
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
                "data" => "dInDate",
                "orderable" => true,
                "searchable" => true,
                "width" => "10%",
                "className" => "text-center"
            ],
            [
                "data" => "in_jobsite_name",
                "orderable" => true,
                "searchable" => true,
                "width" => "10%",
                "className" => "text-center"
            ],
            [
                "data" => "tInTime",
                "orderable" => false,
                "searchable" => false,
                "width" => "10%",
                "className" => "text-center"
            ],
            [
                "data" => "out_jobsite_name",
                "orderable" => true,
                "searchable" => true,
                "width" => "10%",
                "className" => "text-center"
            ],
            [
                "data" => "tOutTime",
                "orderable" => false,
                "searchable" => false,
                "width" => "10%",
                "className" => "text-center"
            ],
            [
                "data" => "fTotalHours",
                "orderable" => false,
                "searchable" => false,
                "width" => "10%",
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
    private function _get_datatables_query($requestData,$workerId)
    {
        $this->db->select($this->columns_list);
        $this->db->where('a.iRecDeleted <> 1');
        $this->db->where('u.iRecDeleted <> 1');
        $this->db->where('a.iUserId',$workerId);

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
    public function get_datatables($requestData,$workerId)
    {
        $this->_get_datatables_query($requestData,$workerId);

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
    public function count_filtered($requestData,$workerId)
    {
        $this->_get_datatables_query($requestData,$workerId);
        $query = $this->db->get();
        return $query->num_rows();
    }

    /**
     * Counts the total number of records available in the specified table.
     * Constructs a query to count all the rows in the table and returns the total count of records.
     */
    public function count_all($workerId)
    {
        $this->db->from($this->table);
        $this->applyJoins();
        $this->db->where('a.iRecDeleted <> 1');
        $this->db->where('a.iUserId',$workerId);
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
    public function get_data($workerId)
    {
        $this->db->select('um.vFullName, dm.vDeviceSerial, j.vJobSiteName');
        $this->db->from('user_master um');
        $this->db->join('device_master dm', 'dm.iDeviceId = um.iTrackingDeviceId', 'left');
        $this->db->join('jobsite j', 'FIND_IN_SET(um.iUserId, j.vWorker)', 'left');
        $this->db->where('um.iUserId', $workerId);
        $this->db->where('um.iRecDeleted <> 1');
        $query = $this->db->get();
        return $query->row_array();
    }

    // Get the total hours worked by a user.
    public function get_total_hours($id){

        // $this->db->select_sum('fTotalHours');
        // $this->db->from('attendance');
        // $this->db->where('iUserId', $id);
        // $query = $this->db->get();

        // Raw SQL query to sum the formatted_time
        $sql = "SELECT SEC_TO_TIME(SUM(TIME_TO_SEC(fTotalHours))) AS fTotalHours FROM attendance WHERE fTotalHours IS NOT NULL AND iUserId = $id";

        // Execute the query
        $query = $this->db->query($sql);

        return $query->row_array();

    }

    // Get user and job site location details for displaying on the map.
    public function get_user_and_jobsite_on_map($iJobsiteId, $iUserId)
    {
        $this->db->select('a.vInLatitude,a.vInLongitude,a.vOutLatitude,a.vOutLongitude');
        $this->db->from('user_master um');
        $this->db->join('jobsite j', "(FIND_IN_SET(um.iUserId, REPLACE(j.vSupervisor, '$iUserId ', '')) OR FIND_IN_SET(um.iUserId, REPLACE(j.vWorker, '$iUserId ', ''))) AND (um.iUserId = '$iUserId')");
        // $this->db->join('device_master dm', 'dm.iDeviceId = um.iTrackingDeviceId', 'left');
        $this->db->join('attendance a', 'a.iUserId = um.iUserId', 'left');
        $this->db->where('j.iJobsiteId', $iJobsiteId);
        $this->db->where('um.iRecDeleted <> 1');
        $query = $this->db->get();
        // pr($this->db->last_query(),1);
        return $query->row_array();
    }

    // Get the address of a job site.
    public function get_jobsite_address($iJobSiteId)
    {
        $this->db->select('tJobAddress');
        $this->db->from('jobsite');
        $this->db->where('iJobsiteId', $iJobSiteId);
        $query = $this->db->get();
        $result = $query->row_array();

        return $result;
    }
}
