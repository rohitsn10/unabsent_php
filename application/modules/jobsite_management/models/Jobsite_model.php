<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Jobsite_model extends CI_Model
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
        $this->table = 'jobsite j';
        $this->columns = [
            'j.iJobsiteId',
            'j.iLocationId',
            'j.iJobStatusId',
            'j.vJobSiteName',
            'j.tJobAddress',
            'j.vSubContractor',
            'j.vSupervisor',
            'j.vWorker',
            'j.vJobsiteCode',
            'j.vContact',
            'j.eStatus',
            'j.iRecDeleted',
            'j.dtAddedDate',
            'js.vJobName',
        ];


        $this->primary_id = 'j.iJobsiteId';
        $this->columns_list = implode(',', $this->columns);
        $this->column_search = ['j.vJobsiteCode', 'j.vJobSiteName'];
        $this->column_order = [null, 'j.vJobsiteCode', 'j.vJobSiteName', null, null, null, null];
        $this->order_col = 'j.dtAddedDate';
        $this->order_by = 'DESC';
        $this->join_config = [
            [
                'table' => 'job_status as js',
                'condition' => 'js.iJobStatusId = j.iJobStatusId',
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
                "data" => "serial",
                "orderable" => false,
                "searchable" => false,
                "width" => "3%",
                "className" => "text-center"
            ],
            [
                "data" => "vJobsiteCode",
                "orderable" => true,
                "searchable" => true,
                "width" => "8%",
                "className" => "text-center"
            ],
            [
                "data" => "vJobSiteName",
                "orderable" => true,
                "searchable" => true,
                "width" => "10%",
                "className" => "text-center"
            ],
            [
                "data" => "vJobName",
                "orderable" => false,
                "searchable" => false,
                "width" => "10%",
                "className" => "text-center"
            ],
            [
                "data" => "users",
                "orderable" => false,
                "searchable" => false,
                "width" => "10%",
                "className" => "text-center"
            ],
            [
                "data" => "eStatus",
                "orderable" => false,
                "searchable" => false,
                "width" => "8%",
                "className" => "text-center"
            ],
            [
                "data" => "action",
                "orderable" => false,
                "searchable" => false,
                "width" => "10%",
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
        $this->db->where('j.iRecDeleted <> 1');
        if ($this->session->userdata('vRoleCode') == 'main_contractor') {
            $this->db->where('j.iAdminId', $this->session->userdata('iUserId'));
        } elseif ($this->session->userdata('vRoleCode') == 'admin') {
            $this->db->where('j.iAdminId', $this->session->userdata('iAddedBy'));
        } elseif ($this->session->userdata('vRoleCode') == 'sub_contractor') {
            $this->db->where("FIND_IN_SET(" . $this->session->userdata('iUserId') . ",j.vSubContractor) > 0");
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
        $this->db->where('j.iRecDeleted <> 1');
        if ($this->session->userdata('vRoleCode') == 'main_contractor') {
            $this->db->where('j.iAdminId', $this->session->userdata('iUserId'));
        } elseif ($this->session->userdata('vRoleCode') == 'admin') {
            $this->db->where('j.iAdminId', $this->session->userdata('iAddedBy'));
        } elseif ($this->session->userdata('vRoleCode') == 'sub_contractor') {
            $this->db->where("FIND_IN_SET(" . $this->session->userdata('iUserId') . ",j.vSubContractor) > 0");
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
        $this->db->select('j.iLocationId,j.iJobsiteId,j.iJobStatusId,j.vJobSiteName,j.tJobAddress,j.vSupervisor,j.vWorker,j.vJobsiteCode,j.vContact,j.eStatus,j.iRecDeleted, j.dtAddedDate,j.iAddedBy,GROUP_CONCAT(DISTINCT um.vFullName) as supervisor,GROUP_CONCAT(DISTINCT um1.vFullName) as worker,js.vJobName,j.vSubContractor,GROUP_CONCAT(DISTINCT um2.vFullName) as sub_contractor');
        $this->db->where('j.iJobsiteId', $id);
        $this->db->where('j.iRecDeleted <> 1');
        $this->db->from('jobsite j');
        $this->db->join('user_master um', "FIND_IN_SET(um.iUserId, j.vSupervisor) AND um.iRecDeleted <> 1","left");
        $this->db->join('user_master um1', "FIND_IN_SET(um1.iUserId, j.vWorker) AND um1.iRecDeleted <> 1","left");
        $this->db->join('user_master um2', "FIND_IN_SET(um2.iUserId, j.vSubContractor) AND um2.iRecDeleted <> 1","left");
        $this->db->join('job_status js', 'js.iJobStatusId = j.iJobStatusId', 'left');
        $this->db->group_by("j.iJobsiteId");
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
        $this->db->insert('jobsite', $data);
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
        $this->db->update('jobsite', $data, $where);
    }

    // Soft deletes a jobsite by setting the iRecDeleted field to 1.
    public function deleteJobsite($iJobsiteId)
    {
        $this->db->where('iJobsiteId', $iJobsiteId);
        $this->db->set('iRecDeleted', 1);
        $this->db->update('jobsite');
        return true;
    }

    // Retrieves a list of supervisors based on search criteria.
    public function get_supervisor($searh_arr = [])
    {
        $this->db->select("um.iUserId,um.vFullName");
        $this->db->from("user_master as um");
        $this->db->join('role_master as rm', 'rm.iRoleId = um.iRoleId', 'left');
        $this->db->join('user_details as ud', 'ud.iUserId = um.iUserId', 'left');
        $this->db->where("um.iRecDeleted <> 1");
        if ($this->session->userdata('vRoleCode') == 'main_contractor') {
            $this->db->where("um.iAdminId", $this->session->userdata('iUserId'));
        } elseif ($this->session->userdata('vRoleCode') == 'admin') {
            $this->db->where('um.iAdminId', $this->session->userdata('iAddedBy'));
        }
        $this->db->where_in("ud.iSubContractorId",explode(",",$searh_arr['subcontractor_id']));
        $this->db->where('rm.vRoleCode', 'supervisor');
        if (isset($searh_arr['q']) && !empty($searh_arr['q'])) {
            $this->db->like("vFullName", $searh_arr['q'], "both");
        }
        $query = $this->db->get();
        return $query->result_array();
    }

    // Retrieves a list of workers based on search criteria.
    public function get_worker($searh_arr = [])
    {
        $this->db->select("um.iUserId,um.vFullName");
        $this->db->from("user_master as um");
        $this->db->join('role_master as rm', 'rm.iRoleId = um.iRoleId', 'left');
        $this->db->join('user_details as ud', 'ud.iUserId = um.iUserId', 'left');
        $this->db->where("um.iRecDeleted <> 1");
        if ($this->session->userdata('vRoleCode') == 'main_contractor') {
            $this->db->where("um.iAdminId", $this->session->userdata('iUserId'));
        } elseif ($this->session->userdata('vRoleCode') == 'admin') {
            $this->db->where('um.iAdminId', $this->session->userdata('iAddedBy'));
        }

        $this->db->where_in("ud.iSubContractorId",explode(",",$searh_arr['subcontractor_id']));
        $this->db->where('rm.vRoleCode', 'worker');
        if (isset($searh_arr['q']) && !empty($searh_arr['q'])) {
            $this->db->like("vFullName", $searh_arr['q'], "both");
        }
        $query = $this->db->get();
        return $query->result_array();
    }

    // Checks if a jobsite code is unique, excluding a given jobsite ID.
    public function jobsiteCode_check($requestData, $id)
    {
        $this->db->select('vJobsiteCode');
        $this->db->where('vJobsiteCode', $requestData['vJobsiteCode']);
        if (!empty($id) && $id != 0) {
            $this->db->where_not_in('iJobsiteId', $id);
        }
        $query = $this->db->get('jobsite');
        $rows = $query->num_rows();
        return $rows;
    }

    // Retrieves a list of job statuses based on search criteria.
    public function getjobstatus($searh_arr = [])
    {
        $this->db->select('iJobStatusId,vJobName');
        $this->db->from('job_status');
        $this->db->where('iRecDeleted <> 1');
        $this->db->where('eStatus', 'active');
        if ($this->session->userdata('vRoleCode') == 'main_contractor') {
            $this->db->group_start();
            $this->db->or_where('iAdminId', $this->session->userdata('iUserId'));
            $this->db->or_where('iAddedBy', 0);
            $this->db->group_end();
        } elseif ($this->session->userdata('vRoleCode') == 'admin') {
            $this->db->group_start();
            $this->db->or_where('iAdminId', $this->session->userdata('iAddedBy'));
            $this->db->or_where('iAddedBy', 0);
            $this->db->group_end();
        }
        if (isset($searh_arr['q']) && !empty($searh_arr['q'])) {
            $this->db->like("vJobName", $searh_arr['q'], "both");
        }
        $query = $this->db->get();
        return $query->result_array();
    }

    // Retrieves a list of subcontractors based on search criteria.
    public function get_sub_contractor($searh_arr = [])
    {
        $this->db->select("um.iUserId,um.vFullName,um.vVendorName");
        $this->db->from("user_master as um");
        $this->db->join('role_master as rm', 'rm.iRoleId = um.iRoleId', 'left');
        $this->db->where("um.iRecDeleted <> 1");
        if ($this->session->userdata('vRoleCode') == 'main_contractor') {
            $this->db->where("um.iAdminId", $this->session->userdata('iUserId'));
        } elseif ($this->session->userdata('vRoleCode') == 'admin') {
            $this->db->where('um.iAdminId', $this->session->userdata('iAddedBy'));
        }
        $this->db->where('um.eStatus', 'active');
        $this->db->where('rm.vRoleCode', 'sub_contractor');
        if (isset($searh_arr['q']) && !empty($searh_arr['q'])) {
            $this->db->like("vVendorName", $searh_arr['q'], "both");
        }
        $query = $this->db->get();
        return $query->result_array();
    }

    // Retrieves a list of workers and supervisors for a specific jobsite.
    public function get_worker_and_supervisor($iJobsiteId)
    {
        $this->db->select('um.vFullName, um.iUserId, rm.vRoleName, CONCAT_WS(" ", um.vPhoneCode, um.vPhoneNumber) AS phoneNumber,um.vEmailId');
        $this->db->from('user_master um');
        $this->db->join('jobsite j', "FIND_IN_SET(um.iUserId, REPLACE(j.vSupervisor, ' ', '')) OR FIND_IN_SET(um.iUserId, REPLACE(j.vWorker, ' ', ''))", "LEFT");
        $this->db->join('role_master rm', 'rm.iRoleId = um.iRoleId', 'left');
        $this->db->where('j.iJobsiteId', $iJobsiteId);
        $this->db->where('j.iRecDeleted <> 1');
        $this->db->where('um.iRecDeleted <> 1');
        $query = $this->db->get();
        return $query->result_array();
    }


    public function getlocation($searh_arr = [])
    {
        $this->db->select('iLocationId,vLocationName');
        $this->db->from('location');
        $this->db->where('iRecDeleted <> 1');
        $this->db->where('eStatus', 'active');
        $this->db->where('iAddedBy', $this->session->userdata('iUserId'));
        
        if (isset($searh_arr['q']) && !empty($searh_arr['q'])) {
            $this->db->like("vLocationName", $searh_arr['q'], "both");
        }
        $query = $this->db->get();
        return $query->result_array();
    }
}
