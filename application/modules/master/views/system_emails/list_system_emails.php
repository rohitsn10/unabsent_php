<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header">
                <a href="<?php echo base_url('master/system_emails/add'); ?>">
                    <button type="button" class="btn btn-primary module_add_btn">Add</button>
                </a>
            </div>
            <div class="card-body">
                <table id="system_emails" class="table datatable table-bordered dt-responsive align-left" style="width:100%">
                    <thead>
                        <tr>
                            <th>Email Title</th>
                            <th>Email Code</th>
                            <th>From Name</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>
<script>
    $(document).ready(function() {
        ajaxUrl = "<?php echo base_url('master/system_emails/getAjaxData'); ?>";
        exportUrl = "<?php echo base_url('master/system_emails/exportData'); ?>";
        columns = <?php echo $list_config ?>;
        initializeDataTable('#system_emails', ajaxUrl, exportUrl, columns, lengthMenu, pageLength);
    });
</script>