<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Usage_reports extends MX_Controller
{
    private $params_arr = [];
    private $module = '';
    private $list_config = '';
    private $sub_list_config = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('usage_reports_model');
        $this->_request_params();
        $this->module = 'reports';
        $this->list_config = $this->usage_reports_model->get_list_config();
        $this->sub_list_config = $this->usage_reports_model->get_sub_list_config();

        // $this->permission->check_label($this->router->class)->redirect();
        // if (!$this->session->userdata('isLogIn'))
        //     redirect('login');
    }

    public function _request_params()
    {
        $this->params_arr = array_merge($this->input->get(NULL, TRUE) ?? [], $this->input->post(NULL, TRUE) ?? []);
    }

    /* 
		To display the list page
	 */
    public function index()
    {
        $data = [
            'title' => "Usage Reports",
            'module' => $this->module,
            'page' => "usage_reports/list_usage_reports",
            'list_config' => $this->list_config,
            'sub_list_config' => $this->sub_list_config,
            'filterData' => $this->session->userdata('usage_reports'),
            // 'location_arr' => $this->usage_reports_model->get_location(),
            'main_contractor_arr' => $this->usage_reports_model->get_main_contractors(),
        ];

        echo Modules::run('template/layout', $data);
    }

    /* 
		To fetch the data for listing
	*/
    public function getAjaxData()
    {
        $list = $this->usage_reports_model->get_datatables($this->params_arr);
        // pr($this->db->last_query(),1);
        $data = $this->formatDataTableData($list);

        $output = [
            "draw" => $this->params_arr['draw'],
            "recordsTotal" => $this->usage_reports_model->count_all(),
            "recordsFiltered" => $this->usage_reports_model->count_filtered($this->params_arr),
            "data" => $data,
        ];
        echo json_encode($output);
    }

    /* 
		Convert the raw data in to required format needed in listing view
	*/
    private function formatDataTableData($list)
    {
        $data = [];
        $no = $this->params_arr['start'] ?? 0;
        $dates = $this->session->userdata('usage_reports');
        $startDate = isset($dates['startDate']) ? $dates['startDate'] : date('Y-m-01');
        $endDate = isset($dates['endDate']) ? $dates['endDate'] : date('Y-m-t');

        $days = $this->general->calculate_days_between_dates($startDate, $endDate);

        foreach ($list as $usage_reports) {
            $invoice_url = base_url('reports/usage_reports/getFormPopup/') . $this->general->encrypt($usage_reports->iUserId) . '/' . $usage_reports->avg_attendance;
            $view_invoice_url = base_url('reports/usage_reports/view_invoice/') . $this->general->encrypt($usage_reports->iUserId);

            $no++;

            $avg_attendance_per_day = $days > 0 ? $usage_reports->avg_attendance / $days : 1;
            $formatted_avg_attendance = number_format($avg_attendance_per_day, 2);

            // Check if the invoice already exists
            $invoice_exists = $this->usage_reports_model->check_existing_invoice($usage_reports->iUserId, $startDate, $endDate, $dates);

            $action_button = $invoice_exists ?
                '<span class="btn btn-success" onclick="openFancyBox(\'' . $view_invoice_url . '\', \'50%\', \'640px\')" data-id = "" title="View Invoice">View Invoice</button>' :
                '<span class="btn btn-primary" onclick="openFancyBox(\'' . $invoice_url . '\', \'50%\', \'600px\')" data-id="' . $this->general->encrypt($usage_reports->iUserId) . '/' . $usage_reports->avg_attendance . '" title="Generate Invoice">Generate Invoice</button>';

            $row = [
                'id' => $usage_reports->iUserId,
                'serial' => $no,
                'vFullName' => fill_empty(ucfirst($usage_reports->vFullName)),
                'jobsite_count' => fill_empty($usage_reports->jobsite_count),
                'users_count' => fill_empty($usage_reports->users_count),
                'avg_attendance' => fill_empty($formatted_avg_attendance),
                'action' => $action_button,
            ];
            $data[] = $row;
        }

        return $data;
    }


    // To export the data in excel format or csv format
    public function exportData()
    {
        ob_start();
        $list = $this->usage_reports_model->get_datatables($this->params_arr);
        $data = $this->formatExportData($list);
        $csvContent = $this->generateCSV($data);

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="usage_reports_' . time() . '.csv"');
        echo $csvContent;
        exit();
    }

    /* 
		To format the export data
	*/
    private function formatExportData($list)
    {
        $data = [];
        $no = 0;
        foreach ($list as $usage_reports) {
            $no++;

            $row = [
                'serial' => $no,
                'vFullName' => fill_empty(ucfirst($usage_reports->vFullName)),
                'dInDate' => display_date($usage_reports->dInDate),
                'fTotalHours' => $usage_reports->fTotalHours,

            ];
            $data[] = $row;
        }
        return $data;
    }

    /* 
		To insert the formated data into CSV with headings
	*/
    private function generateCSV($data)
    {
        $output = fopen('php://output', 'w');
        fputcsv($output, ['User Name', 'Role Name', 'Date', 'In jobsite', 'In Time',  'In Location', 'Out Jobsite', 'Out Time', 'Out Location', 'Total Hours', 'Assigned Jobsite']);
        foreach ($data as $row) {
            fputcsv($output, $row);
        }
        fclose($output);
    }


    // To Get filter data.
    public function get_filter_data()
    {
        $data['usage_reports'] = $this->params_arr;
        $this->session->set_userdata($data);
        echo true;
    }

    // To clear filter data.
    public function clear_filter()
    {
        $this->session->unset_userdata('usage_reports');
        echo true;
    }

    /**
     * Get form popup.
     *
     * @param int $iUserId User ID.
     * @return void
     */
    public function getFormPopup($iUserId, $avg_attendance)
    {
        $data = [
            'avg_attendance' => $avg_attendance,
            'userId' => $iUserId,
            'title' => "Usage Details",
            'module' => $this->module,
            'iframe' => isset($this->params_arr['iframe']) ? $this->params_arr['iframe'] : false,
            'page' => "usage_reports/invoice_form"
        ];
        echo Modules::run('template/layout', $data);
    }

    public function view_invoice($iUserId)
    {
        $userId = $this->general->decrypt($iUserId);
        $this->session->set_userdata('invoice_userId', $userId);
        $invoice_data = $this->usage_reports_model->getInvoiceData($userId);

        $data = [
            'id' => 1,
            'invoice_data' => $invoice_data,
            'title' => 'Invoice Preview',
            'module' => $this->module,
            'iframe' => isset($this->params_arr['iframe']) ? $this->params_arr['iframe'] : false,
            'page' => 'usage_reports/download_invoice',
        ];

        // Load the template with the invoice preview view
        echo Modules::run('template/layout', $data);
    }


    public function download_invoice()
    {
        $filterData = $this->session->userdata('usage_reports');

        $userId = $this->general->decrypt($this->params_arr['userId']);
        $avgAttendance = $this->params_arr['avg_attendance'];
        $rate = $this->params_arr['rate'];
        $startDate = isset($filterData['startDate']) && !empty($filterData['startDate']) ? $filterData['startDate'] : date('Y-m-01');
        $endDate = isset($filterData['endDate']) && !empty($filterData['endDate']) ? $filterData['endDate'] : date('Y-m-t');
        $location_id = isset($filterData['iLocationId']) && !empty($filterData['iLocationId']) ? $filterData['iLocationId'] : '';
        $vMainContractorName = $this->usage_reports_model->getName($userId);
        $days = $this->general->calculate_days_between_dates($startDate, $endDate);

        // Generate a unique transaction ID
        $transactionId = $this->general->generate_invoice_transaction_id();

        // Prepare the data to be inserted into the billing_master table
        $data = [
            'iUserId' => $userId,
            'fAvgAttendance' => $avgAttendance / $days,
            'iRate' => $rate,
            'vTransactionId' => $transactionId,
            'dtStartDate' => $startDate,
            'dtEndDate' => $endDate,
            'iLocationId' => $location_id,
            'fAmount' =>  $avgAttendance / $days * $rate,
            'vMainContractorName' => $vMainContractorName,
            'iAddedBy' => $this->session->userdata('iUserId')
        ];

        // Insert the data into the billing_master table
        $this->usage_reports_model->insert('billing_master', $data);

        $invoice_data = $this->usage_reports_model->getInvoiceData($userId);
        $this->session->set_userdata('invoice_userId', $userId);

        $data = [
            'invoice_data' => $invoice_data,
            'title' => 'Invoice Preview',
            'module' => $this->module,
            'page' => 'usage_reports/download_invoice',  // View file path
        ];

        // Load the template with the invoice preview view
        echo Modules::run('template/layout_blank', $data);
    }

    public function force_download()
    {
        $contractorId = $this->session->userdata('invoice_userId');
        $invoice_data = $this->usage_reports_model->getInvoiceData($contractorId);
        $file_name = "Invoice-" . $invoice_data['vTransactionId'];

        $this->load->helper('pdf_helper');
        generate_pdf('usage_reports/invoice_pdf', $invoice_data, $file_name);
        $this->session->unset_userdata('invoice_userId');
    }

    public function get_location()
    {
        $maincontractorId = $this->params_arr['maincontractorId'];
        $locations = $this->usage_reports_model->get_location($maincontractorId);
        echo json_encode(['locations' => $locations]);
    }
}
