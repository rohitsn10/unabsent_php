<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Usage_reports_model extends CI_Model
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
            // 'l1.vLocationName',
            // '(SELECT COUNT(j.iAdminId) FROM jobsite j WHERE j.iAdminId = u.iUserId AND j.iRecDeleted <> 1 ) as jobsite_count',
            // '(SELECT COUNT(um1.iUserId) FROM user_master um1 JOIN role_master rm ON um1.iRoleId = rm.iRoleId WHERE rm.vRoleCode IN ("supervisor", "worker") AND um1.iAdminId = u.iUserId AND um1.iRecDeleted <> 1) as users_count ',
        ];

        $this->primary_id = 'u.iUserId';
        $this->columns_list = implode(',', $this->columns);
        $this->column_search = ['u.vFullName'];
        $this->column_order = [null, 'u.vFullName', null, null];
        $this->order_col = 'u.dtAddedDate';
        $this->order_by = 'DESC';
        $this->join_config = [
            [
                'table' => 'role_master as rm',
                'condition' => 'rm.iRoleId = u.iRoleId',
                'type' => 'LEFT'
            ],
            // [
            //     'table' => 'location as l1',
            //     'condition' => 'l1.iAddedBy = u.iUserId',
            //     'type' => 'LEFT'
            // ],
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
                'data' => null,
                "orderable" => false,
                "searchable" => false,
                "width" => "1%",
                'defaultContent' => '',
                'class' => 'dt-control',
            ],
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
            // [
            //     "data" => "vLocationName",
            //     "orderable" => true,
            //     "searchable" => true,
            //     "width" => "10%",
            //     "className" => "text-center"
            // ],
            [
                "data" => "jobsite_count",
                "orderable" => true,
                "searchable" => true,
                "width" => "10%",
                "className" => "text-center"
            ],
            [
                "data" => "users_count",
                "orderable" => true,
                "searchable" => true,
                "width" => "10%",
                "className" => "text-center"
            ],
            [
                "data" => "avg_attendance",
                "orderable" => true,
                "searchable" => true,
                "width" => "10%",
                "className" => "text-center"
            ],
            [
                "data" => "action",
                "orderable" => false,
                "searchable" => false,
                "width" => "6%",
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
        $filterData = $this->session->userdata('usage_reports');
        $current_month = date('m');
        $current_year = date('Y');
        $first_day_of_month = "$current_year-$current_month-01";
        $last_day_of_month = date("Y-m-t", strtotime($first_day_of_month));

        // Prepare subqueries
        // $subquery_avg_attendance = '
        $this->db->select("
        u.iUserId,
        u.vFullName,
        (SELECT COUNT(a.iAttendanceId)
        FROM attendance a
        LEFT JOIN jobsite j2 ON FIND_IN_SET(a.iUserId, j2.vSupervisor) > 0 
        OR FIND_IN_SET(a.iUserId, j2.vWorker) > 0
        WHERE a.iUserId IN (
         SELECT um.iUserId
         FROM user_master um
         LEFT JOIN jobsite j ON FIND_IN_SET(um.iUserId, j.vSupervisor) > 0 
         OR FIND_IN_SET(um.iUserId, j.vWorker) > 0
         LEFT JOIN role_master rm1 ON rm1.iRoleId = um.iRoleId
         WHERE rm1.vRoleCode IN ('supervisor', 'worker')
         AND um.iAddedBy = u.iUserId
         AND j.iAdminId = u.iUserId
         AND um.iRecDeleted <> 1
        ) 
        ) as avg_attendance,
    
        (SELECT COUNT(j.iJobsiteId) 
        FROM jobsite j 
        LEFT JOIN location l ON l.iAddedBy = u.iUserId
        WHERE j.iAdminId = u.iUserId
        AND j.iRecDeleted <> 1
        AND j.iLocationId = l.iLocationId
        ) as jobsite_count,
    
        (SELECT COUNT(DISTINCT um1.iUserId)
        FROM jobsite j1
        LEFT JOIN user_master um1 ON FIND_IN_SET(um1.iUserId, j1.vSupervisor) > 0 
        OR FIND_IN_SET(um1.iUserId, j1.vWorker) > 0
        LEFT JOIN role_master rm1 ON rm1.iRoleId = um1.iRoleId
        WHERE rm1.vRoleCode IN ('supervisor', 'worker')
        AND um1.iRecDeleted <> 1
        AND um1.iAdminId = u.iUserId
        AND j1.iAdminId = u.iUserId
        ) as users_count
        ", false);

        // Apply filters if present
        if (!empty($filterData)) {

            if (isset($filterData['iUserId']) && !empty($filterData['iUserId'])) {
                $user_id = $filterData['iUserId'];
                $this->db->select("
                u.iUserId,
                u.vFullName,
                (SELECT COUNT(a.iAttendanceId)
                FROM attendance a
                LEFT JOIN jobsite j2 ON FIND_IN_SET(a.iUserId, j2.vSupervisor) > 0 
                OR FIND_IN_SET(a.iUserId, j2.vWorker) > 0
                WHERE a.iUserId IN (
                SELECT um.iUserId
                FROM user_master um
                LEFT JOIN jobsite j ON FIND_IN_SET(um.iUserId, j.vSupervisor) > 0 
                OR FIND_IN_SET(um.iUserId, j.vWorker) > 0
                LEFT JOIN role_master rm1 ON rm1.iRoleId = um.iRoleId
                WHERE rm1.vRoleCode IN ('supervisor', 'worker')
                AND um.iAddedBy = u.iUserId
                AND j.iAdminId = u.iUserId
                AND um.iRecDeleted <> 1
                ) 
                ) as avg_attendance,
            
                (SELECT COUNT(j.iJobsiteId) 
                FROM jobsite j 
                LEFT JOIN location l ON l.iAddedBy = u.iUserId
                WHERE j.iAdminId = u.iUserId
                AND j.iRecDeleted <> 1
                AND j.iLocationId = l.iLocationId
                ) as jobsite_count,
            
                (SELECT COUNT(DISTINCT um1.iUserId)
                FROM jobsite j1
                LEFT JOIN user_master um1 ON FIND_IN_SET(um1.iUserId, j1.vSupervisor) > 0 
                OR FIND_IN_SET(um1.iUserId, j1.vWorker) > 0
                LEFT JOIN role_master rm1 ON rm1.iRoleId = um1.iRoleId
                WHERE rm1.vRoleCode IN ('supervisor', 'worker')
                AND um1.iRecDeleted <> 1
                AND um1.iAdminId = u.iUserId
                AND j1.iAdminId = u.iUserId
                ) as users_count
                ", false);

                $this->db->where('u.iUserId', $user_id);
            }

            if (isset($filterData['iLocationId']) && !empty($filterData['iLocationId'])) {
                $location_id = $filterData['iLocationId'];
            
                // Select the necessary columns
                $this->db->select("
                    u.iUserId,
                    u.vFullName,
                    (SELECT COUNT(a.iAttendanceId)
                    FROM attendance a
                    LEFT JOIN jobsite j2 ON FIND_IN_SET(a.iUserId, j2.vSupervisor) > 0 
                    OR FIND_IN_SET(a.iUserId, j2.vWorker) > 0
                    WHERE a.iUserId IN (
                        SELECT um.iUserId
                        FROM user_master um
                        LEFT JOIN jobsite j ON FIND_IN_SET(um.iUserId, j.vSupervisor) > 0 
                        OR FIND_IN_SET(um.iUserId, j.vWorker) > 0
                        LEFT JOIN role_master rm1 ON rm1.iRoleId = um.iRoleId
                        WHERE rm1.vRoleCode IN ('supervisor', 'worker')
                        AND um.iAddedBy = u.iUserId
                        AND j.iAdminId = u.iUserId
                        AND um.iRecDeleted <> 1
                    ) 
                    ) as avg_attendance,
                
                    (SELECT COUNT(j.iJobsiteId) 
                    FROM jobsite j 
                    LEFT JOIN location l ON l.iLocationId = j.iLocationId  -- Join jobsite to location table for iLocationId
                    WHERE j.iAdminId = u.iUserId
                    AND j.iRecDeleted <> 1
                    AND l.iLocationId = $location_id  -- Filter by location_id
                    ) as jobsite_count,
            
                    (SELECT COUNT(DISTINCT um1.iUserId)
                    FROM jobsite j1
                    LEFT JOIN user_master um1 ON FIND_IN_SET(um1.iUserId, j1.vSupervisor) > 0 
                    OR FIND_IN_SET(um1.iUserId, j1.vWorker) > 0
                    LEFT JOIN role_master rm1 ON rm1.iRoleId = um1.iRoleId
                    LEFT JOIN location l1 ON l1.iLocationId = j1.iLocationId  -- Join jobsite to location table
                    WHERE rm1.vRoleCode IN ('supervisor', 'worker')
                    AND um1.iRecDeleted <> 1
                    AND um1.iAdminId = u.iUserId
                    AND j1.iAdminId = u.iUserId
                    AND l1.iLocationId = $location_id  -- Filter by location_id
                    ) as users_count
                ", false);
            
                // Apply joins and conditions
                $this->db->join('location l1', 'l1.iAddedBy = u.iUserId', 'left');  // Join location table for users and attendance counts
                $this->db->where('l1.iLocationId', $location_id);  // Filter by location for user counts
            
                // Ensure you join and filter `jobsite` table correctly
                // $this->db->where('j.iLocationId', $location_id);  // For jobsite count
                // $this->db->where('j1.iLocationId', $location_id); // For users count
                // $this->db->where('j2.iLocationId', $location_id); // For attendance count
            }
            

            // Check if both startDate and endDate are provided
            // if (isset($filterData['startDate']) && !empty($filterData['startDate']) && isset($filterData['endDate']) && !empty($filterData['endDate'])) {
            //     $this->db->select("
            //     u.iUserId,
            //     u.vFullName,
            //     (SELECT COUNT(a.iAttendanceId)
            //     FROM attendance a
            //     LEFT JOIN jobsite j2 ON FIND_IN_SET(a.iUserId, j2.vSupervisor) > 0 
            //     OR FIND_IN_SET(a.iUserId, j2.vWorker) > 0
            //     WHERE a.iUserId IN (
            //     SELECT um.iUserId
            //     FROM user_master um
            //     LEFT JOIN jobsite j ON FIND_IN_SET(um.iUserId, j.vSupervisor) > 0 
            //     OR FIND_IN_SET(um.iUserId, j.vWorker) > 0
            //     LEFT JOIN role_master rm1 ON rm1.iRoleId = um.iRoleId
            //     WHERE rm1.vRoleCode IN ('supervisor', 'worker')
            //     AND um.iAddedBy = u.iUserId
            //     AND j.iAdminId = u.iUserId
            //     AND um.iRecDeleted <> 1
            //     ) 
            //     ) as avg_attendance,
            
            //     (SELECT COUNT(j.iJobsiteId) 
            //     FROM jobsite j 
            //     LEFT JOIN location l ON l.iAddedBy = u.iUserId
            //     WHERE j.iAdminId = u.iUserId
            //     AND j.iRecDeleted <> 1
            //     AND j.iLocationId = l.iLocationId
            //     ) as jobsite_count,
            
            //     (SELECT COUNT(DISTINCT um1.iUserId)
            //     FROM jobsite j1
            //     LEFT JOIN user_master um1 ON FIND_IN_SET(um1.iUserId, j1.vSupervisor) > 0 
            //     OR FIND_IN_SET(um1.iUserId, j1.vWorker) > 0
            //     LEFT JOIN role_master rm1 ON rm1.iRoleId = um1.iRoleId
            //     WHERE rm1.vRoleCode IN ('supervisor', 'worker')
            //     AND um1.iRecDeleted <> 1
            //     AND um1.iAdminId = u.iUserId
            //     AND j1.iAdminId = u.iUserId
            //     ) as users_count
            //     ", false);
            //     // Apply both startDate and endDate to subquery
            //     $this->db->where('DATE(a.dInDate) >=', $filterData['startDate']);
            //     $this->db->where('DATE(a.dInDate) <=', $filterData['endDate']);
            // } elseif (isset($filterData['startDate']) && !empty($filterData['startDate'])) {
            //     $this->db->select("
            //     u.iUserId,
            //     u.vFullName,
            //     (SELECT COUNT(a.iAttendanceId)
            //     FROM attendance a
            //     LEFT JOIN jobsite j2 ON FIND_IN_SET(a.iUserId, j2.vSupervisor) > 0 
            //     OR FIND_IN_SET(a.iUserId, j2.vWorker) > 0
            //     WHERE a.iUserId IN (
            //     SELECT um.iUserId
            //     FROM user_master um
            //     LEFT JOIN jobsite j ON FIND_IN_SET(um.iUserId, j.vSupervisor) > 0 
            //     OR FIND_IN_SET(um.iUserId, j.vWorker) > 0
            //     LEFT JOIN role_master rm1 ON rm1.iRoleId = um.iRoleId
            //     WHERE rm1.vRoleCode IN ('supervisor', 'worker')
            //     AND um.iAddedBy = u.iUserId
            //     AND j.iAdminId = u.iUserId
            //     AND um.iRecDeleted <> 1
            //     ) 
            //     ) as avg_attendance,
            
            //     (SELECT COUNT(j.iJobsiteId) 
            //     FROM jobsite j 
            //     LEFT JOIN location l ON l.iAddedBy = u.iUserId
            //     WHERE j.iAdminId = u.iUserId
            //     AND j.iRecDeleted <> 1
            //     AND j.iLocationId = l.iLocationId
            //     ) as jobsite_count,
            
            //     (SELECT COUNT(DISTINCT um1.iUserId)
            //     FROM jobsite j1
            //     LEFT JOIN user_master um1 ON FIND_IN_SET(um1.iUserId, j1.vSupervisor) > 0 
            //     OR FIND_IN_SET(um1.iUserId, j1.vWorker) > 0
            //     LEFT JOIN role_master rm1 ON rm1.iRoleId = um1.iRoleId
            //     WHERE rm1.vRoleCode IN ('supervisor', 'worker')
            //     AND um1.iRecDeleted <> 1
            //     AND um1.iAdminId = u.iUserId
            //     AND j1.iAdminId = u.iUserId
            //     ) as users_count
            //     ", false);
            //     // Apply only startDate to subquery
            //     $this->db->where('DATE(a.dInDate) >=', $filterData['startDate']);
            // } elseif (isset($filterData['endDate']) && !empty($filterData['endDate'])) {
                $this->db->select("
                u.iUserId,
                u.vFullName,
                (SELECT COUNT(a.iAttendanceId)
                FROM attendance a
                LEFT JOIN jobsite j2 ON FIND_IN_SET(a.iUserId, j2.vSupervisor) > 0 
                OR FIND_IN_SET(a.iUserId, j2.vWorker) > 0
                WHERE a.iUserId IN (
                SELECT um.iUserId
                FROM user_master um
                LEFT JOIN jobsite j ON FIND_IN_SET(um.iUserId, j.vSupervisor) > 0 
                OR FIND_IN_SET(um.iUserId, j.vWorker) > 0
                LEFT JOIN role_master rm1 ON rm1.iRoleId = um.iRoleId
                WHERE rm1.vRoleCode IN ('supervisor', 'worker')
                AND um.iAddedBy = u.iUserId
                AND j.iAdminId = u.iUserId
                AND um.iRecDeleted <> 1
                ) 
                ) as avg_attendance,
            
                (SELECT COUNT(j.iJobsiteId) 
                FROM jobsite j 
                LEFT JOIN location l ON l.iAddedBy = u.iUserId
                WHERE j.iAdminId = u.iUserId
                AND j.iRecDeleted <> 1
                AND j.iLocationId = l.iLocationId
                ) as jobsite_count,
            
                (SELECT COUNT(DISTINCT um1.iUserId)
                FROM jobsite j1
                LEFT JOIN user_master um1 ON FIND_IN_SET(um1.iUserId, j1.vSupervisor) > 0 
                OR FIND_IN_SET(um1.iUserId, j1.vWorker) > 0
                LEFT JOIN role_master rm1 ON rm1.iRoleId = um1.iRoleId
                WHERE rm1.vRoleCode IN ('supervisor', 'worker')
                AND um1.iRecDeleted <> 1
                AND um1.iAdminId = u.iUserId
                AND j1.iAdminId = u.iUserId
                ) as users_count
                ", false);
                // Apply only endDate to subquery
                $this->db->where('DATE(a.dInDate) <=', $filterData['endDate']);
            // } else {
                $this->db->select("
                u.iUserId,
                u.vFullName,
                (SELECT COUNT(a.iAttendanceId)
                FROM attendance a
                WHERE DATE(a.dInDate) >= $first_day_of_month
                AND DATE(a.dInDate) <= $last_day_of_month
                LEFT JOIN jobsite j2 ON FIND_IN_SET(a.iUserId, j2.vSupervisor) > 0 
                OR FIND_IN_SET(a.iUserId, j2.vWorker) > 0
                WHERE a.iUserId IN (
                SELECT um.iUserId
                FROM user_master um
                LEFT JOIN jobsite j ON FIND_IN_SET(um.iUserId, j.vSupervisor) > 0 
                OR FIND_IN_SET(um.iUserId, j.vWorker) > 0
                LEFT JOIN role_master rm1 ON rm1.iRoleId = um.iRoleId
                WHERE rm1.vRoleCode IN ('supervisor', 'worker')
                AND um.iAddedBy = u.iUserId
                AND j.iAdminId = u.iUserId
                AND um.iRecDeleted <> 1
                ) 
                ) as avg_attendance,
            
                (SELECT COUNT(j.iJobsiteId) 
                FROM jobsite j 
                LEFT JOIN location l ON l.iAddedBy = u.iUserId
                WHERE j.iAdminId = u.iUserId
                AND j.iRecDeleted <> 1
                AND j.iLocationId = l.iLocationId
                ) as jobsite_count,
            
                (SELECT COUNT(DISTINCT um1.iUserId)
                FROM jobsite j1
                LEFT JOIN user_master um1 ON FIND_IN_SET(um1.iUserId, j1.vSupervisor) > 0 
                OR FIND_IN_SET(um1.iUserId, j1.vWorker) > 0
                LEFT JOIN role_master rm1 ON rm1.iRoleId = um1.iRoleId
                WHERE rm1.vRoleCode IN ('supervisor', 'worker')
                AND um1.iRecDeleted <> 1
                AND um1.iAdminId = u.iUserId
                AND j1.iAdminId = u.iUserId
                ) as users_count
                ", false);
                // If no startDate or endDate is provided, default to the current month's first and last days
                // $this->db->where('DATE(a.dInDate) >=', $first_day_of_month);
                // $this->db->where('DATE(a.dInDate) <=', $last_day_of_month);
            // }
        }


        // Build the main query
        // $this->db->select($this->columns_list . ", $subquery_avg_attendance, $subquery_jobsite_count, $subquery_users_count", false);
        $this->db->from($this->table);
        $this->db->where('u.iRecDeleted <> 1');
        $this->db->where('rm.vRoleCode', 'main_contractor');

        $this->applyJoins();

        // Handle search
        $i = 0;
        foreach ($this->column_search as $item) {
            if (isset($requestData['search']['value'])) {
                if ($i === 0) {
                    $this->db->group_start();
                    $this->db->like($item, $requestData['search']['value'], 'both');
                } else {
                    $this->db->or_like($item, $requestData['search']['value'], 'both');
                }

                if (count($this->column_search) - 1 == $i) {
                    $this->db->group_end();
                }
            }

            if (!is_array($requestData['search']) && !empty($requestData['search'])) {
                if ($i === 0) {
                    $this->db->group_start();
                    $this->db->like($item, $requestData['search'], 'both');
                } else {
                    $this->db->or_like($item, $requestData['search'], 'both');
                }

                if (count($this->column_search) - 1 == $i) {
                    $this->db->group_end();
                }
            }

            $i++;
        }

        // Handle ordering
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
        $this->db->where('rm.vRoleCode', 'main_contractor');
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

    public function get_location($maincontractorId)
    {
        $this->db->select('iLocationId,vLocationName');
        $this->db->from('location');
        $this->db->where('eStatus', 'active');
        $this->db->where('iRecDeleted <> 1');
        $this->db->where('iAddedBy', $maincontractorId);
        $query = $this->db->get();
        return $query->result_array();
    }

    public function getName($userId)
    {
        $this->db->select('vFullName');
        $this->db->from('user_master');
        $this->db->where('iUserId', $userId);
        $query = $this->db->get();
        $result = $query->row_array();
        return $result['vFullName'];
    }

    public function getInvoiceData($contractorId)
    {
        $this->db->select('fAvgAttendance,iRate,vTransactionId,dtStartDate,dtEndDate,vMainContractorName,fAmount,dtAddedDate');
        $this->db->from('billing_master');
        $this->db->where('iUserId', $contractorId);
        $this->db->order_by('iBillingId', 'Desc');
        $query = $this->db->get();
        return $query->row_array();
    }

    public function insert($table, $data)
    {
        $this->db->insert($table, $data);
        return $this->db->insert_id();
    }

    public function get_sub_list_config()
    {
        $columns = [
            [
                "data" => "vLocationName",
                "orderable" => false,
                "searchable" => false,
                "width" => "5%",
                "className" => "text-left"
            ],
        ];
        $columnsJson = json_encode($columns);

        return $columnsJson;
    }

    public function check_existing_invoice($userId, $startDate, $endDate, $dates)
    {
        $this->db->where('iUserId', $userId);
        $this->db->where('dtStartDate', $startDate);
        $this->db->where('dtEndDate', $endDate);
        if (!empty($dates['iLocationId'])) {
            $this->db->where('iLocationId', $dates['iLocationId']);
        }
        $query = $this->db->get('billing_master');

        return $query->num_rows() > 0;
    }

    public function get_main_contractors()
    {
        $this->db->select('um.iUserId,um.vFullName');
        $this->db->from('user_master um');
        $this->db->join('role_master rm', 'rm.iRoleId = um.iRoleId', 'left');
        $this->db->where('rm.vRoleCode', 'main_contractor');
        $this->db->where('um.iRecDeleted <> 1');
        $query = $this->db->get();
        return $query->result_array();
    }
}
