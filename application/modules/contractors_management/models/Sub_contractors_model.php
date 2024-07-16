<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Sub_contractors_model extends CI_Model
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
            'u.vVendorName',
            'u.vEmailId',
            'u.vPhoneNumber',
            'u.eStatus',
            'u.iRoleId',
            'vRoleName',
            'u.dtLastLogin',
            'u.vProfileImage',

            // '(SELECT COUNT(dm.iDeviceId) FROM user_master um
            // JOIN device_master dm ON dm.iSubContractorId = um.iUserId
            // WHERE dm.iSubContractorId = u.iUserId AND um.iRecDeleted <> 1 group by dm.iSubcontractorId ) as devicecount',
        ];

        $this->primary_id = 'u.iUserId';
        $this->columns_list = implode(',', $this->columns);
        $this->column_search = ['u.vFullName','u.vVendorName','u.vEmailId', 'u.vPhoneNumber'];
        $this->column_order = [null, null, 'u.vFullName', 'u.vEmailId', 'u.vPhoneNumber', null, null];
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
                "data" => "vVendorName",
                "orderable" => false,
                "searchable" => true,
                "width" => "15%",
                "className" => "text-center"
            ],
            [
                "data" => "vFullName",
                "orderable" => true,
                "searchable" => true,
                "width" => "15%",
                "className" => "text-center"
            ],
            [
                "data" => "vEmailId",
                "orderable" => true,
                "searchable" => true,
                "width" => "20%",
                "className" => "text-center"
            ],
            // [
            //     "data" => "iTotalDevice",
            //     "orderable" => false,
            //     "searchable" => false,
            //     "width" => "10%",
            //     "className" => "text-center"
            // ],
            [
                "data" => "vPhoneNumber",
                "orderable" => true,
                "searchable" => true,
                "width" => "14%",
                "className" => "text-center"
            ],
            [
                "data" => "eStatus",
                "orderable" => false,
                "searchable" => false,
                "width" => "10%",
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
        $this->applyJoins();
        $this->db->where('u.iRecDeleted <> 1');
        if ($this->session->userdata('vRoleCode') == 'main_contractor') {
            $this->db->where('u.iAdminId', $this->session->userdata('iUserId'));
        } elseif ($this->session->userdata('vRoleCode') == 'admin') {
            $this->db->where('u.iAdminId', $this->session->userdata('iAddedBy'));
        }
        $this->db->where('rm.vRoleCode', 'sub_contractor');

        $this->db->from($this->table);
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
        $this->applyJoins();
        $this->db->where('u.iRecDeleted <> 1');
        $this->db->where('rm.vRoleCode', 'sub_contractor');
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
        $this->db->select('u.iUserId,u.vFullName,u.vVendorName,u.vEmailId,u.vPhoneNumber,u.eStatus,u.vProfileImage,GROUP_CONCAT(j.iJobsiteId) as iJobsiteId,j.vJobSiteName');
        $this->db->where('u.iUserId', $id);
        $this->db->join("jobsite j","FIND_IN_SET(u.iUserId, REPLACE(j.vSubContractor, ' ', ''))","left");
        $this->db->from('user_master u');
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
     * Checks if an email exists in the 'user' table except for a specified ID.
     *
     * @param array $requestData The request data containing email.
     * @param int $id The ID to be excluded while checking.
     * @return int Returns the number of rows found with the given email.
     */
    public function email_check($requestData, $id)
    {
        $this->db->select('vEmailId');
        $this->db->where('vEmailId', $requestData['vEmailId']);
        if (!empty($id) && $id != 0) {
            $this->db->where_not_in('iUserId', $id);
        }
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get('user_master ');
        $rows = $query->num_rows();

        return $rows;
    }

    public function vendor_name_check($requestData, $id)
    {
        $this->db->select('vVendorName');
        $this->db->where('vVendorName', $requestData['vVendorName']);
        if (!empty($id) && $id != 0) {
            $this->db->where_not_in('iUserId', $id);
        }
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get('user_master ');
        $rows = $query->num_rows();

        return $rows;
    }

    /**
     * Checks if an mobile exists in the 'user' table except for a specified ID.
     *
     * @param array $requestData The request data containing email.
     * @param int $id The ID to be excluded while checking.
     * @return int Returns the number of rows found with the given email.
     */
    public function mobile_check($requestData, $id)
    {
        $this->db->select('vPhoneNumber');
        $this->db->where('vPhoneNumber', $requestData['vPhoneNumber']);
        $this->db->where('iRecDeleted <> 1');
        if (!empty($id) && $id != 0) {
            $this->db->where_not_in('iUserId', $id);
        }
        $query = $this->db->get('user_master');
        $rows = $query->num_rows();

        return $rows;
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

    // Retrieves the details of the first device associated with the current user.
    public function get_first_device()
    {
        $this->db->select("iDeviceId, vDeviceSerial");
        $this->db->from("device_master as dm");
        $this->db->where("iRecDeleted <> 1");
        $this->db->where('iSubContractorId', null);
        $this->db->where("iAdminId", $this->session->userdata('iUserId'));
        $this->db->order_by('iDeviceId', 'ASC');

        $query = $this->db->get();
        return $query->row_array();
    }

    // Checks the total number of devices associated with the current user.
    public function check_device_range()
    {
        $this->db->select("COUNT(*) as total_devices");
        $this->db->from("device_master");
        $this->db->where("iRecDeleted <> 1");
        $this->db->where("iSubContractorId IS NULL");
        $this->db->where("iAdminId", $this->session->userdata('iUserId'));

        $query = $this->db->get();
        $result = $query->row_array();

        return $result['total_devices'];
    }

    // Retrieves the details of the last 'range' number of devices associated with the current user.
    public function get_last_device($range)
    {
        $this->db->select("iDeviceId, vDeviceSerial");
        $this->db->from("device_master as dm");
        $this->db->where("iRecDeleted <> 1");
        $this->db->where('iSubContractorId', null);
        $this->db->where("iAdminId", $this->session->userdata('iUserId'));
        $this->db->order_by('iDeviceId', 'ASC');
        $this->db->limit($range);

        $query = $this->db->get();
        return $query->result_array();
    }

    //  Retrieves the details of devices associated with a subcontractor.
    public function get_sub_contractor_devices($subcontractorId)
    {
        $this->db->select("iDeviceId, vDeviceSerial");
        $this->db->from("device_master as dm");
        $this->db->where("iRecDeleted <> 1");
        $this->db->where('iSubContractorId', $subcontractorId);
        $this->db->where("iAdminId", $this->session->userdata('iUserId'));

        $query = $this->db->get();
        return $query->result_array();
    }

    // Retrieves the list of jobsites based on the user's role.
    public function get_jobsite()
    {
        $this->db->select('iJobsiteId,vJobsiteName');
        $this->db->from('jobsite');
        if ($this->session->userdata('vRoleCode') == 'main_contractor') {
            $this->db->where('iAdminId', $this->session->userdata('iUserId'));
        } elseif ($this->session->userdata('vRoleCode') == 'admin') {
            $this->db->where('iAdminId', $this->session->userdata('iAddedBy'));
        }
        $this->db->where('iRecDeleted <> 1');
        $query = $this->db->get();
        return $query->result_array();
    }

    // Updates the jobsite users in batch.
    public function update_jobsite_users_batch($jobsite_batch_update_arr)
    {
        $this->db->update_batch('jobsite', $jobsite_batch_update_arr, 'iJobsiteId');
        return true;
    }
    
    public function get_jobsites_subcontractor($jobsiteId){
        $this->db->select('j.vSubContractor,j.iJobsiteId');
        $this->db->from('jobsite j');
        $this->db->where("FIND_IN_SET(j.iJobsiteId , '$jobsiteId')");
        $query = $this->db->get();
        return $query->result_array();
    }
    // Retrieves the subcontractor details.
    public function get_subcontractor()
    {
        $this->db->select('iJobsiteId,vSubContractor');
        $this->db->from('jobsite');
        $query=$this->db->get();
        return $query->result_array();
    }

    // Retrieves the user data based on the user ID.
    public function get_user_data($id)
    {
        $this->db->select('*');
        $this->db->from('user_master');
        $this->db->where('iUserId', $id);
        $query = $this->db->get();
        return $query->row_array();
    }
    // Retrieves the jobsite IDs associated with a user.
    public function get_user_jobsite($user_id)
    {
        $this->db->select('GROUP_CONCAT(iJobsiteId) as iJobsiteId');
        $this->db->from('jobsite');
        $this->db->where("FIND_IN_SET($user_id, vSubContractor) > 0");
        $this->db->group_by('iRecDeleted');
        $query = $this->db->get();
        return $query->row_array();
    }
    // Retrieves the jobsites associated with a subcontractor.
    public function get_jobsites_by_subcontrcator($user_id)
    {
        $this->db->select('j.vSubContractor,j.iJobsiteId');
        $this->db->from('jobsite j');
        $this->db->where("FIND_IN_SET($user_id, j.vSubContractor)");
        $query = $this->db->get();
        return $query->result_array();
    }
    
}
