<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Users_model extends CI_Model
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
        $this->table = 'user_master as um';
        $this->columns = [
            'um.iUserId',
            'um.vFullName',
            'um.vEmailId',
            'um.vPhoneNumber',
            'um.vProfileImage',
            'um.iTrackingDeviceId',
            'um.eStatus',
            'um.iRoleId',
            'um.dtLastLogin',
            'rm.vRoleCode',
            'dm.iDeviceId',
            'dm.vDeviceSerial',
            'dm.vBatteryPercentage',
            'rm.vRoleName'
        ];

        $this->primary_id = 'um.iUserId';
        $this->columns_list = implode(',', $this->columns);
        $this->column_search = ['um.vFullName', 'um.vPhoneNumber', 'um.vEmailId'];
        $this->column_order = [null, null, 'um.vFullName', null, null, null, null, null, null];
        $this->order_col = 'um.iUserId';
        $this->order_by = 'DESC';
        $this->join_config = [
            [
                'table' => 'role_master as rm',
                'condition' => 'rm.iRoleId = um.iRoleId',
                'type' => 'LEFT'
            ],
            [
                'table' => 'device_master as dm',
                'condition' => 'dm.iDeviceId = um.iTrackingDeviceId',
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
                "searchable" => true,
                "width" => "12%",
                "className" => "text-center"
            ],
            [
                "data" => "vEmailId",
                "orderable" => false,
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
            // [
            //     "data" => "vDeviceSerial",
            //     "orderable" => false,
            //     "searchable" => false,
            //     "width" => "15%",
            //     "className" => "text-center"
            // ],
            // [
            //     "data" => "vBatteryPercentage",
            //     "orderable" => false,
            //     "searchable" => false,
            //     "width" => "10%",
            //     "className" => "text-center"
            // ],
            [
                "data" => "eStatus",
                "orderable" => false,
                "searchable" => false,
                "width" => "8%",
                "className" => "text-center"
            ],
        ];
        if ($this->session->userdata('vRoleCode') != 'sub_contractor') {
            $columns[] = [
                "data" => "action",
                "orderable" => false,
                "searchable" => false,
                "width" => "8%",
                "className" => "text-center"
            ];
        }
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
        $this->db->where('um.iRecDeleted <> 1');
        if ($this->session->userdata('vRoleCode') == 'main_contractor') {
            $this->db->where("um.iAdminId", $this->session->userdata('iUserId'));
        } elseif ($this->session->userdata('vRoleCode') == 'admin') {
            $this->db->where('um.iAdminId', $this->session->userdata('iAddedBy'));
        } elseif ($this->session->userdata('vRoleCode') == 'sub_contractor') {
            $this->db->join('user_details ud', 'ud.iUserId = um.iUserId', 'left');
            $this->db->where('ud.iSubContractorId', $this->session->userdata('iUserId'));
        }
        $this->db->where_in('rm.vRoleCode', ['worker', 'supervisor']);
        $this->applyJoins();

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
        $this->db->where('um.iRecDeleted <> 1');
        if ($this->session->userdata('vRoleCode') == 'main_contractor') {
            $this->db->where("um.iAdminId", $this->session->userdata('iUserId'));
        } elseif ($this->session->userdata('vRoleCode') == 'admin') {
            $this->db->where('um.iAdminId', $this->session->userdata('iAddedBy'));
        } elseif ($this->session->userdata('vRoleCode') == 'sub_contractor') {
            $this->db->join('user_details ud', 'ud.iUserId = um.iUserId', 'left');
            $this->db->where('ud.iSubContractorId', $this->session->userdata('iUserId'));
        }
        $this->db->where_in('rm.vRoleCode', ['worker', 'supervisor']);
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
        $this->db->select('um.iUserId,um.vPhoneCode,rm.vRoleCode,um.vFullName,um.vEmailId,um.vPhoneNumber,um.vProfileImage,um.iTrackingDeviceId,ud.vAadharImage,ud.vAadharNumber,ud.dtDateOfBirth,ud.eGender,ud.eBloodGroup,ud.iCountry,ud.iState,ud.iCity,ud.tAddress,um.eStatus,ud.iSubContractorId,GROUP_CONCAT(j.iJobsiteId) as iJobsiteId');
        $this->db->from('user_master um');
        $this->db->join("user_details ud", "ud.iUserId = um.iUserId", "LEFT");
        $this->db->join("role_master rm", "rm.iRoleId = um.iRoleId", "LEFT");

        $this->db->join("jobsite j", "FIND_IN_SET(um.iUserId, j.vSupervisor) OR FIND_IN_SET(um.iUserId, j.vWorker)", "LEFT");
        $this->db->where('um.iUserId', $id);
        $this->db->group_by('um.iUserId');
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

    public function add_data($data)
    {
        $this->db->insert('user_details', $data);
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

    // Updates data in the 'user_details' table based on the given criteria.
    public function update_data($data, $where)
    {
        $this->db->update('user_details', $data, $where);
    }

    //  Checks if a mobile number already exists in the database.
    public function mobile_check($requestData, $id)
    {
        $this->db->select('vPhoneNumber');
        $this->db->where('vPhoneNumber', $requestData['vPhoneNumber']);
        if (!empty($id) && $id != 0) {
            $this->db->where_not_in('iUserId', $id);
        }
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get('user_master');

        $rows = $query->num_rows();

        return $rows;
    }

    // Retrieves device names from the 'device_master' table.
    public function get_devicename($searh_arr = [], $deviceId = '')
    {
        $subquery = $this->db->select('um.iTrackingDeviceId')
            ->from('user_master as um')
            ->where('um.iTrackingDeviceId IS NOT NULL', null, false)
            ->where("iTrackingDeviceId != $deviceId")
            ->get_compiled_select();

        $this->db->select("iDeviceId, vDeviceSerial");
        $this->db->from("device_master as dm");
        $this->db->where("iRecDeleted <> 1");

        if ($this->session->userdata('vRoleCode') == 'main_contractor') {
            $this->db->where("dm.iAdminId", $this->session->userdata('iUserId'));
        } elseif ($this->session->userdata('vRoleCode') == 'admin') {
            $this->db->where('dm.iAdminId', $this->session->userdata('iAddedBy'));
        }
        $this->db->where_not_in('dm.iDeviceId', $subquery, false);

        if (isset($searh_arr['q']) && !empty($searh_arr['q'])) {
            $this->db->like("vDeviceSerial", $searh_arr['q'], "both");
        }

        $query = $this->db->get();
        return $query->result_array();
    }

    // Marks a user as deleted in the database.
    public function deleteUsers($iUserId)
    {
        $this->db->where('iUserId', $iUserId);
        $this->db->set('iRecDeleted', 1);
        $this->db->update('user_master');
        return true;
    }

    //  Checks if an email address already exists in the database.
    public function email_check($data, $id)
    {
        $this->db->select('vEmailId');
        $this->db->where('vEmailId', $data['vEmailId']);
        if (!empty($id) && $id != 0) {
            $this->db->where_not_in('iUserId', $id);
        }
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get('user_master');
        $rows = $query->num_rows();

        return $rows;
    }

    // Retrieves countries from the 'countries' table.
    public function get_country($searh_arr = [])
    {
        $this->db->select("id as iCountryId,name as vCountry");
        // $this->db->where("eStatus", "active");
        // $this->db->where("iRecDeleted <> 1");
        if (isset($searh_arr['q']) && !empty($searh_arr['q'])) {
            $this->db->like("name", $searh_arr['q'], "both");
        }
        $this->db->from("countries");
        $query = $this->db->get();
        return $query->result_array();
    }

    /**
     * Retrieves active states for a specific country based on search criteria.
     *
     * @param int $iCountryId The ID of the country to fetch states for.
     * @param array $search_arr Optional search parameters.
     *                         'q' filters by state name.
     * @return array An array of active states for the specified country matching the criteria.
     */

    public function get_state($iCountryId, $searh_arr = [])
    {
        $this->db->select("id as iStateId,name as vState");
        $this->db->where("country_id", $iCountryId);
        // $this->db->where("eStatus", "active");
        // $this->db->where("iRecDeleted <> 1");
        if (isset($searh_arr['q']) && !empty($searh_arr['q'])) {
            $this->db->like("name", $searh_arr['q'], "both");
        }
        $this->db->from("states");
        $query = $this->db->get();
        return $query->result_array();
    }

    /**
     * Retrieves active cities for a specific state based on search criteria.
     *
     * @param int $iStateId The ID of the state to fetch cities for.
     * @param array $search_arr Optional search parameters.
     *                         'q' filters by city name.
     * @return array An array of active cities for the specified state matching the criteria.
     */

    public function get_city($iStateId, $searh_arr = [])
    {
        $this->db->select("id as iCityId ,name as vCity");
        $this->db->where("state_id", $iStateId);
        // $this->db->where("eStatus", "active");
        // $this->db->where("iRecDeleted <> 1");
        if (isset($searh_arr['q']) && !empty($searh_arr['q'])) {
            $this->db->like("name", $searh_arr['q'], "both");
        }
        $this->db->from("cities");
        $query = $this->db->get();
        return $query->result_array();
    }

    // Retrieves roles with role codes 'worker' and 'supervisor' from the 'role_master' table.
    public function get_role_name()
    {
        $this->db->select('iRoleId,vRoleName,vRoleCode');
        $this->db->from('role_master');
        $this->db->where_in('vRoleCode', ['worker', 'supervisor']);
        $query = $this->db->get();
        return $query->result_array();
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

    //  Retrieves jobsites assigned to a subcontractor.
    public function get_jobsite_subcontractorwise($subcontractorid)
    {
        $this->db->select('j.iJobsiteId,j.vJobSiteName');
        $this->db->from('jobsite j');
        $this->db->where("FIND_IN_SET('$subcontractorid', j.vSubContractor)");
        $query = $this->db->get();
        return $query->result_array();
    }

    //  Retrieves supervisors assigned to a jobsite.
    public function get_jobsites_supervisor($jobsiteId)
    {
        $this->db->select('j.vSupervisor,j.iJobsiteId');
        $this->db->from('jobsite j');
        $this->db->where("FIND_IN_SET(j.iJobsiteId , '$jobsiteId')");
        $query = $this->db->get();
        return $query->result_array();
    }

    // Retrieves workers assigned to a jobsite.
    public function get_jobsites_worker($jobsiteId)
    {
        $this->db->select('j.vWorker,j.iJobsiteId');
        $this->db->from('jobsite j');
        $this->db->where("FIND_IN_SET(j.iJobsiteId , '$jobsiteId')");
        $query = $this->db->get();
        return $query->result_array();
    }

    //  Updates multiple rows in the 'jobsite' table in a batch.
    public function update_jobsite_users_batch($jobsite_batch_update_arr)
    {
        $this->db->update_batch('jobsite', $jobsite_batch_update_arr, 'iJobsiteId');
        return true;
    }

    /**
     * Updates the status of multiple users based on provided status and selected IDs.
     *
     * @param string $status The status to be updated for selected users.
     * @param array $selectedIds The array containing IDs of selected users.
     * @return bool Returns true on successful status update.
     */
    public function bulk_update_status($status, $selectedIds)
    {
        $this->db->set('eStatus', $status);
        $this->db->where_in('iUserId', $selectedIds);
        $this->db->update('user_master');
        return true;
    }

    // Retrieves user data based on the user ID.
    public function get_user_data($id)
    {
        $this->db->select('*');
        $this->db->from('user_master');
        $this->db->where('iUserId', $id);
        $query = $this->db->get();
        return $query->row_array();
    }

    // Retrieves user detail data based on the user ID.
    public function get_user_detail_data($id)
    {
        $this->db->select('*');
        $this->db->from('user_details');
        $this->db->where('iUserId', $id);
        $query = $this->db->get();
        return $query->row_array();
    }

    // Retrieves jobsites supervised by a user.
    public function get_jobsites_by_supervisor($user_id)
    {
        $this->db->select('j.vSupervisor,j.iJobsiteId');
        $this->db->from('jobsite j');
        $this->db->where("FIND_IN_SET($user_id, j.vSupervisor)");
        $query = $this->db->get();
        return $query->result_array();
    }

    // Retrieves jobsites where a user works.
    public function get_jobsites_by_worker($user_id)
    {
        $this->db->select('j.vWorker,j.iJobsiteId');
        $this->db->from('jobsite j');
        $this->db->where("FIND_IN_SET($user_id, j.vWorker)");
        $query = $this->db->get();
        return $query->result_array();
    }

    //  Retrieves jobsites associated with a user (either as a worker or supervisor).
    public function get_user_jobsite($user_id)
    {
        $this->db->select('GROUP_CONCAT(iJobsiteId) as iJobsiteId');
        $this->db->from('jobsite');
        $this->db->where("FIND_IN_SET($user_id, vWorker) > 0 OR FIND_IN_SET($user_id, vSupervisor) > 0");
        $this->db->group_by('iRecDeleted');
        $query = $this->db->get();
        return $query->row_array();
    }

    // Retrieves worker and supervisor details for a given jobsite.
    public function get_worker_supervisor($jobsite_id)
    {
        $this->db->select('iJobsiteId,vWorker,vSupervisor');
        $this->db->from('jobsite');
        $this->db->where_in('iJobsiteId', $jobsite_id);
        $query = $this->db->get();
        return $query->result_array();
    }
}
