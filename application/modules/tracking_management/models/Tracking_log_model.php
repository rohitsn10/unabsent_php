<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Tracking_log_model extends CI_Model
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
            'u.vPhoneNumber',
            'u.iTrackingDeviceId',
            'rm.vRoleName',
            'dm.vDeviceSerial',
        ];

        $this->primary_id = 'u.iUserId';
        $this->columns_list = implode(',', $this->columns);
        $this->column_search = ['u.vFullName'];
        $this->column_order = [null, 'u.vFullName', null, null, null, null];
        $this->order_col = 'u.iUserId';
        $this->order_by = 'DESC';
        $this->join_config = [
            [
                'table' => 'role_master as rm',
                'condition' => 'rm.iRoleId = u.iRoleId',
                'type' => 'LEFT'
            ],
            [
                'table' => 'device_master as dm',
                'condition' => 'dm.iDeviceId = u.iTrackingDeviceId',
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
                "width" => "10%",
                "className" => "text-center"
            ],
            [
                "data" => "vPhoneNumber",
                "orderable" => false,
                "searchable" => false,
                "width" => "10%",
                "className" => "text-center"
            ],
            [
                "data" => "vRoleName",
                "orderable" => false,
                "searchable" => false,
                "width" => "10%",
                "className" => "text-center"
            ],
            // [
            //     "data" => "vDeviceSerial",
            //     "orderable" => false,
            //     "searchable" => false,
            //     "width" => "10%",
            //     "className" => "text-center"
            // ],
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

        if ($this->session->userdata('vRoleCode') == 'main_contractor') {
            $this->db->where('u.iAdminId', $this->session->userdata('iUserId'));
        } elseif ($this->session->userdata('vRoleCode') == 'admin') {
            $this->db->where('u.iAdminId', $this->session->userdata('iAddedBy'));
        }

        $filterData = $this->session->userdata('tracking_log');
        if (isset($filterData) && !empty($filterData)) {
            if (!empty($filterData['vJobsiteId'])) {
                $jobsiteId = $filterData['vJobsiteId'];
                $this->db->join('jobsite j', "FIND_IN_SET(u.iUserId, j.vSupervisor) OR FIND_IN_SET(u.iUserId, j.vWorker)", 'left');
                $this->db->where('j.iJobsiteId', $jobsiteId);
            }

            // if (!empty($filterData['iUserId'])) {
            //     $supervisorId = $filterData['iUserId'];
            //     $this->db->join('user_details ud', "ud.iUserId = u.iUserId", 'left');
            //     $this->db->where('ud.iSupervisorId', $supervisorId);
            // }
        }

        $this->db->group_start();
        $this->db->where('rm.vRoleCode', 'worker');
        $this->db->or_where('rm.vRoleCode', 'supervisor');
        $this->db->group_end();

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
        $this->applyJoins();
        $this->db->where('u.iRecDeleted <> 1');
        $this->db->group_start();
        $this->db->where('rm.vRoleCode', 'worker');
        $this->db->or_where('rm.vRoleCode', 'supervisor');
        $this->db->group_end();
        if ($this->session->userdata('vRoleCode') == 'main_contractor') {
            $this->db->where('u.iAdminId', $this->session->userdata('iUserId'));
        } elseif ($this->session->userdata('vRoleCode') == 'admin') {
            $this->db->where('u.iAdminId', $this->session->userdata('iAddedBy'));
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

    // * Get the list of job sites.
    public function get_jobsite($searh_arr = [])
    {
        $this->db->select("iJobsiteId,vJobSiteName");
        $this->db->where("iRecDeleted <> 1");
        if ($this->session->userdata('vRoleCode') == 'main_contractor') {
            $this->db->where('iAdminId', $this->session->userdata('iUserId'));
        } elseif ($this->session->userdata('vRoleCode') == 'admin') {
            $this->db->where('iAdminId', $this->session->userdata('iAddedBy'));
        }

        if (isset($searh_arr['q']) && !empty($searh_arr['q'])) {
            $this->db->like("vJobSiteName", $searh_arr['q'], "both");
        }
        $this->db->from("jobsite");
        $query = $this->db->get();
        return $query->result_array();
    }

    // public function get_supervisor($iJobsiteId, $searh_arr = [])
    // {

    //     $this->db->select("um.iUserId,um.vFullName");
    //     $this->db->from("user_master as um");
    //     $this->db->join('role_master as rm', 'rm.iRoleId = um.iRoleId', 'left');
    //     $this->db->join('jobsite j', 'FIND_IN_SET(um.iUserId, j.vSupervisor)', 'left');
    //     $this->db->where("um.iRecDeleted <> 1");
    //     $this->db->where('rm.vRoleCode', 'supervisor');
    //     $this->db->where('j.iJobsiteId', $iJobsiteId);


    //     if (isset($searh_arr['q']) && !empty($searh_arr['q'])) {
    //         $this->db->like("vFullName", $searh_arr['q'], "both");
    //     }
    //     $query = $this->db->get();
    //     return $query->result_array();
    // }

    // Get the user and job site location details for displaying on the map.
    public function get_user_and_jobsite_on_map($iJobsiteId, $iUserId)
    {
        $this->db->select('tl.vLatitude,tl.vLongitude');
        $this->db->from('user_master um');
        $this->db->join('jobsite j', "(FIND_IN_SET(um.iUserId, REPLACE(j.vSupervisor, '$iUserId ', '')) OR FIND_IN_SET(um.iUserId, REPLACE(j.vWorker, '$iUserId ', ''))) AND (um.iUserId = '$iUserId')");
        // $this->db->join('device_master dm', 'dm.iDeviceId = um.iTrackingDeviceId', 'left');
        $this->db->join('tracking_log tl', 'tl.iUserId = um.iUserId', 'left');
        $this->db->where('j.iJobsiteId', $iJobsiteId);
        $this->db->where('um.iRecDeleted <> 1');
        $query = $this->db->get();
        // pr($this->db->last_query(),1);
        return $query->result_array();
    }

    //  Get the address of a job site.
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
