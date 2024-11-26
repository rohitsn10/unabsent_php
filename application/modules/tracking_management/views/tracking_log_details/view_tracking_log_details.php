<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header">
                <table class="table table-bordered">
                    <tbody>
                        <tr>
                            <th>Full Name</th>
                            <td><?= isset($data['vFullName']) ? $data['vFullName'] : '' ?></td>
                        </tr>
                        <!-- <tr>
                            <th>Device Serial</th>
                            <td><?= isset($data['vDeviceSerial']) ? $data['vDeviceSerial'] : '--' ?></td>
                        </tr> -->
                        <tr>
                            <th>Total hour</th>
                            <td><?= isset($total_hours) ? $total_hours : '--' ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="card-body">
                <table id="tracking_log_details" class="table datatable table-bordered dt-responsive align-left" style="width:100%">
                    <thead>
                        <tr>
                            <th>Sr. No.</th>
                            <th>Date</th>
                            <th>In Jobsite</th>
                            <th>In Time</th>
                            <th>Out Jobsite</th>
                            <th>Out Time</th>
                            <th>Hours</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {

        ajaxUrl = "<?php echo base_url('tracking_management/tracking_log_details/getAjaxData/') . $iWorkerId  ?>" ;

        exportUrl = "<?php echo base_url('tracking_management/tracking_log_details/exportData/') . $iWorkerId ?>";
        columns = <?php echo $list_config ?>;

        initializeDataTable('#tracking_log_details', ajaxUrl, exportUrl, columns, lengthMenu, pageLength);

    });
</script>