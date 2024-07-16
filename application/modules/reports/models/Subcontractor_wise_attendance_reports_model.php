<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Subcontractor_wise_attendance_reports_model extends CI_Model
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
            [
                'table' => 'user_details as ud',
                'condition' => 'ud.iUserId = u.iUserId',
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
                "data" => "vPhoneNumber",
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
                        // $subquery .= " AND DATE(at.dInDate) >= '$startdate'";
                        // $subquery .= " AND DATE(at.dInDate) <= '$enddate'";
                    }
                } else {
                    $dates = $this->general->get_start_and_end_dates_of_month_by_attendence($range);
                    $subquery .= ' AND DATE(at.dInDate) >= ' . $this->db->escape($dates['start_date']);
                    $subquery .= ' AND DATE(at.dInDate) <= ' . $this->db->escape($dates['end_date']);
                }
            } else{
                $today = date('Y-m-d');
                $subquery .= ' AND DATE(at.dInDate) = ' . $this->db->escape($today);
            }
            if (isset($filterData['iUserId']) && !empty($filterData['iUserId'])) {
                $subcontractorId = $filterData['iUserId'];
                $this->db->where('ud.iSubContractorId', $subcontractorId);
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
        } elseif ($this->session->userdata('vRoleCode') == 'admin') {
            $this->db->where('u.iAdminId', $this->session->userdata('iAddedBy'));
        }


        $this->db->group_by('u.iUserId');
        $this->db->group_start();
        $this->db->where('rm.vRoleCode', 'worker');
        $this->db->or_where('rm.vRoleCode', 'supervisor');
        $this->db->group_end();

        // $this->db->order_by("(CASE WHEN WorkingHoursCount IS NULL THEN 1 ELSE 0 END), WorkingHoursCount DESC", FALSE);
        $this->db->order_by('u.vFullName', 'ASC');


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
                $this->db->having('(WorkingHoursCount < "08:00:00" OR WorkingHoursCount IS NULL)');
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

    // Retrieves subcontractors from the 'user_master' table.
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
        $this->db->where('rm.vRoleCode', 'sub_contractor');
        if (isset($searh_arr['q']) && !empty($searh_arr['q'])) {
            $this->db->like("vVendorName", $searh_arr['q'], "both");
        }
        $query = $this->db->get();
        return $query->result_array();
    }
}
