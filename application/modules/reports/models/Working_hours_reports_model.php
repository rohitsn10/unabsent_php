<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Working_hours_reports_model extends CI_Model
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
            'rm.vRoleName',
           
        ];

        $this->primary_id = 'u.iUserId';
        $this->columns_list = implode(',', $this->columns);
        $this->column_search = ['u.vFullName'];
        $this->column_order = [null, 'u.vFullName', null, null];
        $this->order_col = 'u.iUserId';
        $this->order_by = 'DESC';
        $this->join_config = [
            [
                'table' => 'role_master as rm',
                'condition' => 'rm.iRoleId = u.iRoleId',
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
            [
                "data" => "WorkingHoursCount",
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

        $subquery = '(SELECT SEC_TO_TIME(SUM(TIME_TO_SEC(fTotalHours))) 
        FROM attendance at 
        WHERE at.iUserId = u.iUserId 
        AND at.iRecDeleted <> 1';

        if ($this->session->userdata('vRoleCode') == 'main_contractor') {
            $this->db->where('u.iAdminId', $this->session->userdata('iUserId'));
        } elseif ($this->session->userdata('vRoleCode') == 'sub_contractor') {
            $this->db->join('user_details ud', 'ud.iUserId = u.iUserId', 'left');
            $this->db->where('ud.iSubContractorId', $this->session->userdata('iUserId'));
        } elseif ($this->session->userdata('vRoleCode') == 'admin') {
            $this->db->where('u.iAdminId', $this->session->userdata('iAddedBy'));
        }

        $filterData = $this->session->userdata('working_hours_reports');
        if (!empty($filterData) && isset($filterData['range'])) {
            $range = $filterData['range'];
            $dates = $this->general->get_start_and_end_dates_of_month($range);
            $subquery .= ' AND DATE(at.dInDate) >= ' . $this->db->escape($dates['start_date']);
            $subquery .= ' AND DATE(at.dInDate) <= ' . $this->db->escape($dates['end_date']);
        }
        $subquery .= ') as WorkingHoursCount';
        $this->db->select($this->columns_list . ", $subquery", false);
        $this->db->from($this->table);
        $this->db->where('u.iRecDeleted <> 1');


        $this->db->group_start();
        $this->db->where('rm.vRoleCode', 'worker');
        $this->db->or_where('rm.vRoleCode', 'supervisor');
        $this->db->group_end();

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
        if ($this->session->userdata('vRoleCode') == 'main_contractor') {
            $this->db->where('u.iAdminId', $this->session->userdata('iUserId'));
        } elseif ($this->session->userdata('vRoleCode') == 'sub_contractor') {
            $this->db->join('user_details ud', 'ud.iUserId = u.iUserId', 'left');
            $this->db->where('ud.iSubContractorId', $this->session->userdata('iUserId'));
        } elseif ($this->session->userdata('vRoleCode') == 'admin') {
            $this->db->where('u.iAdminId', $this->session->userdata('iAddedBy'));
        }
        $this->db->where('u.iRecDeleted <> 1');
        $this->db->group_start();
        $this->db->where('rm.vRoleCode', 'worker');
        $this->db->or_where('rm.vRoleCode', 'supervisor');
        $this->db->group_end();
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


    /**
     * Adds new data to the table.
     * Inserts the provided data into the specified table.
     * 
     * @param array $data An associative array containing data to be added to the table.
     */
    public function add($data)
    {
        $this->db->insert('user_master', $data);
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
        $this->db->update('user_master', $data, $where);
    }


    /**
     * Get attendance records for a specific user in the current month.
     *
     * @param int $iUserId The ID of the user.
     * @return array The attendance records for the user in the current month.
     */
    public function get_attendence($iUserId)
    {
        $currentMonth = date('m');

        $subquery_jobsite_count = "(SELECT COUNT(DISTINCT j2.iJobsiteId) 
                               FROM jobsite j2 
                               WHERE FIND_IN_SET('$iUserId', REPLACE(j2.vSupervisor, ' ', '')) 
                                  OR FIND_IN_SET('$iUserId', REPLACE(j2.vWorker, ' ', ''))
                              ) as jobsiteCount";

        // Subquery to get the concatenated list of assigned job site names
        $subquery_assigned_jobsites = "(SELECT GROUP_CONCAT(DISTINCT j2.vJobsiteName SEPARATOR ',') 
                                    FROM jobsite j2 
                                    WHERE FIND_IN_SET('$iUserId', REPLACE(j2.vSupervisor, ' ', '')) 
                                       OR FIND_IN_SET('$iUserId', REPLACE(j2.vWorker, ' ', ''))
                                   ) as assignedJobsites";

        $this->db->select($subquery_jobsite_count, FALSE);
        $this->db->select($subquery_assigned_jobsites, FALSE);

        $this->db->select('j.vJobsiteName as injobsite, j1.vJobsiteName as outjobsite,at.iUserId,at.dInDate,at.tInTime, at.tOutTime,at.fTotalHours,at.fIdleHourse,at.iDeviceId, at.vInLatitude, at.vInLongitude, at.vOutLatitude, at.vOutLongitude ');
        $this->db->from('attendance at');
        $this->db->join('jobsite j', 'j.iJobsiteId = at.iInJobsiteId', 'left');
        $this->db->join('jobsite j1', 'j1.iJobsiteId = at.iOutJobsiteId', 'left');
        $this->db->where('at.iRecDeleted <> 1');
        $this->db->where('at.iUserId', $iUserId);
        $this->db->where('MONTH(at.dInDate)', $currentMonth);

        $query = $this->db->get();
        $result = $query->result_array();
        return $result;
    }

    // * Get active areas based on user role.
    public function get_area()
    {
        $this->db->select('vAreaName,tAreaAddress');
        $this->db->from('area');
        $this->db->where('eStatus', 'active');
        $this->db->where('iRecDeleted<>1');
        if ($this->session->userdata('vRoleCode') == 'main_contractor') {
            $this->db->where('iAdminId', $this->session->userdata('iUserId'));
        } elseif ($this->session->userdata('vRoleCode') == 'admin') {
            $this->db->where('iAdminId', $this->session->userdata('iAddedBy'));
        }
        $query = $this->db->get();
        return $query->result_array();
    }
}
