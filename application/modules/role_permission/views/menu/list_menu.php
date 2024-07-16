<div class="row">
    <div class="col-lg-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <table id="menu" class="table datatable table-bordered dt-responsive align-middle" style="width:100%">
                    <thead>
                        <tr>
                            <th>Sr.no.</th>
                            <th>Name</th>
                            <th>URL</th>
                            <th>Module</th>
                            <th>Parent Menu</th>
                            <th>Added Date</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        ajaxUrl = "<?php echo base_url('role_permission/menu/getAjaxData'); ?>";
        exportUrl = "<?php echo base_url('role_permission/menu/exportData'); ?>";
        columns = <?php echo $list_config ?>;
        initializeDataTable('#menu', ajaxUrl, exportUrl, columns, lengthMenu, pageLength);
    });
</script>