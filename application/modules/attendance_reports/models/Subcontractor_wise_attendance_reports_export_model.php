<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Subcontractor_wise_attendance_reports_export_model extends CI_Model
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
            'rm.vRoleName',
            'a.dInDate',
            'a.tInTime',
            'a.vInLatitude',
            'a.vInLongitude',
            'a.tOutTime',
            'a.vOutLatitude',
            'a.vOutLongitude',
            'a.fTotalHours',
            'a.iDeviceId',
            'a.iInJobsiteId',
            'js.vJobSiteName as Injobsite',
            'js1.vJobSiteName as Outjobsite',
            "(SELECT GROUP_CONCAT(j2.vJobSiteName) FROM jobsite j2 WHERE FIND_IN_SET(u.iUserId, j2.vSupervisor) OR FIND_IN_SET(u.iUserId, j2.vWorker)) as jobsite_names",
            "(SELECT COUNT(DISTINCT j2.iJobsiteId) 
                               FROM jobsite j2 
                               WHERE FIND_IN_SET(u.iUserId, REPLACE(j2.vSupervisor, ' ', '')) 
                                  OR FIND_IN_SET(u.iUserId, REPLACE(j2.vWorker, ' ', ''))
                              ) as jobsiteCount"

        ];

        $this->primary_id = 'u.iUserId';
        $this->columns_list = implode(',', $this->columns);
        $this->column_search = ['u.vFullName'];
        $this->column_order = [null, 'u.vFullName', null, null];
        $this->order_col = 'a.dInDate';
        $this->order_by = 'DESC';
        $this->join_config = [
            [
                'table' => 'role_master as rm',
                'condition' => 'rm.iRoleId = u.iRoleId',
                'type' => 'LEFT'
            ],
            [
                'table' => 'attendance as a',
                'condition' => 'a.iUserId = u.iUserId',
                'type' => 'LEFT'
            ],
            [
                'table' => 'jobsite as js',
                'condition' => 'js.iJobsiteId = a.iInJobsiteId',
                'type' => 'LEFT'
            ],
            [
                'table' => 'jobsite as js1',
                'condition' => 'js1.iJobsiteId = a.iOutJobsiteId',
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
                "data" => "vRoleName",
                "orderable" => false,
                "searchable" => false,
                "width" => "10%",
                "className" => "text-center"
            ],
            [
                "data" => "dInDate",
                "orderable" => false,
                "searchable" => false,
                "width" => "10%",
                "className" => "text-center"
            ],
            [
                "data" => "Injobsite",
                "orderable" => false,
                "searchable" => false,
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
                "data" => "InLocation",
                "orderable" => false,
                "searchable" => false,
                "width" => "10%",
                "className" => "text-center"
            ],
            [
                "data" => "Outjobsite",
                "orderable" => false,
                "searchable" => false,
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
                "data" => "OutLocation",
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
                "data" => "jobsite_names",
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
    // private function _get_datatables_query($requestData)
    // {
    //     $this->db->select($this->columns_list);
    //     $this->db->where('u.iRecDeleted <> 1');
    //     if ($this->session->userdata('vRoleCode') == 'main_contractor') {
    //         $this->db->where('u.iAdminId', $this->session->userdata('iUserId'));
    //     } elseif ($this->session->userdata('vRoleCode') == 'sub_contractor') {
    //         $this->db->join('user_details ud', 'ud.iUserId = u.iUserId', 'left');
    //         $this->db->where('ud.iSubContractorId', $this->session->userdata('iUserId'));
    //     } elseif ($this->session->userdata('vRoleCode') == 'admin') {
    //         $this->db->where('u.iAdminId', $this->session->userdata('iAddedBy'));
    //     }

    //     $filterData = $this->session->userdata('Subcontractor_wise_attendance_reports_export');
    //     // pr($filterData['range'],1);
    //     $today = date('Y-m-d');


    //     // Check if filter data is present and handle accordingly
    //     if (isset($filterData) && !empty($filterData)) {
    //         if (!empty($filterData['range'])) {
    //             $range = $filterData['range'];
    //             pr($range);
    //             if ($filterData['range'] == 'custom') {

    //                 $startdate = $filterData['start_date'];
    //                 $enddate = $filterData['end_date'];

    //                 if (!empty($startdate) && !empty($enddate)) {
    //                     // Apply WHERE conditions to filter rows based on the custom date range
    //                     $this->db->where('DATE(a.dInDate) >=', $startdate);
    //                     $this->db->where('DATE(a.dInDate) <=', $enddate);
    //                 }
    //             } else {
    //                 $dates = $this->general->get_start_and_end_dates_of_month_by_attendence($range);
    //                 $this->db->where('DATE(a.dInDate) >=', $dates['start_date']);
    //                 $this->db->where('DATE(a.dInDate) <=', $dates['end_date']);
    //             }

    //             if (!empty($filterData['iUserId'])) {
    //                 $subcontractorId = $filterData['iUserId'];
    //                 $this->db->join('user_details ud1', "ud1.iUserId = u.iUserId", 'left');
    //                 $this->db->where('ud1.iSubContractorId', $subcontractorId);
    //             }
    //         }
    //     } else {
    //         // Default to today's date if no filter data is present
    //         $this->db->where('DATE(a.dInDate)', $today);
    //     }

    //     $this->db->group_start();
    //     $this->db->where('rm.vRoleCode', 'worker');
    //     $this->db->or_where('rm.vRoleCode', 'supervisor');
    //     $this->db->group_end();


    //     $this->db->from($this->table);
    //     $i = 0;

    //     $this->applyJoins();

    //     foreach ($this->column_search as $item) {
    //         if (isset($requestData['search']['value'])) {
    //             if ($i === 0) {
    //                 $this->db->group_start();
    //                 $this->db->like($item, $requestData['search']['value'], 'both');
    //             } else {
    //                 $this->db->or_like($item, $requestData['search']['value'], 'both');
    //             }

    //             if (count($this->column_search) - 1 == $i)
    //                 $this->db->group_end();
    //         }

    //         if (!is_array($requestData['search']) && !empty($requestData['search'])) {
    //             if ($i === 0) {
    //                 $this->db->group_start();
    //                 $this->db->like($item, $requestData['search'], 'both');
    //             } else {
    //                 $this->db->or_like($item, $requestData['search'], 'both');
    //             }

    //             if (count($this->column_search) - 1 == $i)
    //                 $this->db->group_end();
    //         }

    //         $i++;
    //     }

    //     if (isset($requestData['order'])) {
    //         $this->db->order_by($this->column_order[$requestData['order']['0']['column']], $requestData['order']['0']['dir']);
    //     } else if (isset($this->order_by)) {
    //         $this->db->order_by($this->order_col, $this->order_by);
    //     }
    // }

    private function _get_datatables_query($requestData)
    {
        // Defining the subquery for calculating total working hours
        $subquery = '(SELECT SEC_TO_TIME(SUM(TIME_TO_SEC(fTotalHours))) 
                   FROM attendance at 
                   WHERE at.iUserId = u.iUserId 
                   AND at.iRecDeleted <> 1';

        // Retrieving filter data from session
        $filterData = $this->session->userdata('subcontractor_wise_attendance_reports');

        if (isset($filterData) && !empty($filterData)) {
            if (!empty($filterData['range'])) {
                $range = $filterData['range'];
                if ($range == 'custom') {
                    $startdate = $filterData['start_date'];
                    $enddate = $filterData['end_date'];
                    if (!empty($startdate) && !empty($enddate)) {
                        $subquery .= ' AND DATE(at.dInDate) >= ' . $this->db->escape($startdate);
                        $subquery .= ' AND DATE(at.dInDate) <= ' . $this->db->escape($enddate);
                    }
                } else {
                    $dates = $this->general->get_start_and_end_dates_of_month_by_attendence($range);
                    $subquery .= ' AND DATE(at.dInDate) >= ' . $this->db->escape($dates['start_date']);
                    $subquery .= ' AND DATE(at.dInDate) <= ' . $this->db->escape($dates['end_date']);
                }
            }
        } else {
            $today = date('Y-m-d');
            $subquery .= ' AND DATE(at.dInDate) = ' . $this->db->escape($today);
        }

        $subquery .= ') as WorkingHoursCount';

        // Selecting columns along with the subquery
        $this->db->select($this->columns_list . ", $subquery", false);
        $this->db->from($this->table);
        $this->db->where('u.iRecDeleted <> 1');

        // Applying session-based filters
        if ($this->session->userdata('vRoleCode') == 'main_contractor') {
            $this->db->where('u.iAdminId', $this->session->userdata('iUserId'));
        } elseif ($this->session->userdata('vRoleCode') == 'sub_contractor') {
            $this->db->join('user_details ud', 'ud.iUserId = u.iUserId', 'left');
            $this->db->where('ud.iSubContractorId', $this->session->userdata('iUserId'));
        } elseif ($this->session->userdata('vRoleCode') == 'admin') {
            $this->db->where('u.iAdminId', $this->session->userdata('iAddedBy'));
        }

        // $this->db->group_by('u.iUserId');
        $this->db->group_start();
        $this->db->where('rm.vRoleCode', 'worker');
        $this->db->or_where('rm.vRoleCode', 'supervisor');
        $this->db->group_end();

        // $this->db->order_by("(CASE WHEN WorkingHoursCount IS NULL THEN 1 ELSE 0 END), WorkingHoursCount DESC", FALSE);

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

        // Applying hours filter
        if (isset($filterData['hours']) && !empty($filterData['hours'])) {
            if ($filterData['hours'] == '>10_hours') {
                $this->db->having('WorkingHoursCount >', '10:00:00');
            } elseif ($filterData['hours'] == '10-8_hours') {
                $this->db->having('(WorkingHoursCount <= "10:00:00" AND WorkingHoursCount >= "08:00:00")');
            } else {
                $this->db->having('WorkingHoursCount <', '08:00:00');
            }
        }

        // Applying order by clause from request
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
        if ($this->session->userdata('vRoleCode') == 'main_contractor') {
            $this->db->where('u.iAdminId', $this->session->userdata('iUserId'));
        } elseif ($this->session->userdata('vRoleCode') == 'sub_contractor') {
            $this->db->join('user_details ud', 'ud.iUserId = u.iUserId', 'left');
            $this->db->where('ud.iSubContractorId', $this->session->userdata('iUserId'));
        } elseif ($this->session->userdata('vRoleCode') == 'admin') {
            $this->db->where('u.iAdminId', $this->session->userdata('iAddedBy'));
        }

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

    // Get the list of active areas based on user role.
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

    // Get the list of jobsites assigned to a specific user.
    public function get_user_jobsite($iUserId)
    {
        $this->db->select('j.vJobSiteName,j.vJobsiteCode');
        $this->db->from('jobsite j');
        $this->db->where('j.iRecDeleted <> 1');
        $this->db->where("FIND_IN_SET('$iUserId', REPLACE(j.vSupervisor, ' ', '')) OR FIND_IN_SET('$iUserId', REPLACE(j.vWorker, ' ', '')) >", 0);
        $query = $this->db->get();
        $result = $query->result_array();
        return $result;
    }

    // Retrieves subcontractors from the 'user_master' table.
    public function get_sub_contractor($searh_arr = [])
    {
        $this->db->select("um.iUserId,um.vFullName");
        $this->db->from("user_master as um");
        $this->db->join('role_master as rm', 'rm.iRoleId = um.iRoleId', 'left');
        $this->db->where("um.iRecDeleted <> 1");
        if ($this->session->userdata('vRoleCode') == 'main_contractor') {
            $this->db->where("um.iAdminId", $this->session->userdata('iUserId'));
        } elseif ($this->session->userdata('vRoleCode') == 'admin') {
            $this->db->where('um.iAdminId', $this->session->userdata('iAddedBy'));
        }
        $this->db->where('rm.vRoleCode', 'sub_contractor');
        if (isset($searh_arr['q']) && !empty($searh_arr['q'])) {
            $this->db->like("vFullName", $searh_arr['q'], "both");
        }
        $query = $this->db->get();
        return $query->result_array();
    }
}
