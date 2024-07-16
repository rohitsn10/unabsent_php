<div class="row">
    <div class="col-lg-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-header">
                <a href="<?php echo base_url('alerts_management/alerts/index'); ?>">
                    <button type="button" class="btn btn-primary module_add_btn">Back</button>
                </a>
            </div>
            <div class="card-body">
                <table id="alert_log" class="table datatable table-bordered dt-responsive align-middle" style="width:100%">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Sent On</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        ajaxUrl = "<?php echo base_url('alerts_management/alert_log/getAjaxData/') . (isset($alert_id) ? $this->general->encrypt($alert_id) : '0') ?>";
        exportUrl = "<?php echo base_url('alerts_management/alert_log/exportData/') . (isset($alert_id) ? $this->general->encrypt($alert_id) : '0') ?>";
        columns = <?php echo $list_config ?>;
        initializeDataTable('#alert_log', ajaxUrl, exportUrl, columns, lengthMenu, pageLength);
    });
</script>