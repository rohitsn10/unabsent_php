<style>
    .exportbtn {
        display: none;
    }
</style>

<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header">
                <a href="<?php echo base_url('jobsite_management/location/add'); ?>">
                    <button type="button" class="btn btn-primary module_add_btn">Add</button>
                </a>
            </div>
            <div class="card-body">
                <table id="location" class="table datatable table-bordered dt-responsive align-middle" style="width:100%">
                    <thead>
                        <tr>
                            <th>Sr.no.</th>
                            <th>Location</th>
                            <th>Status</th>
                            <th>Added Date</th>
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
        ajaxUrl = "<?php echo base_url('jobsite_management/location/getAjaxData'); ?>";
        exportUrl = "<?php echo base_url('jobsite_management/location/exportData'); ?>";
        columns = <?php echo $list_config ?>;
        initializeDataTable('#location', ajaxUrl, exportUrl, columns, lengthMenu, pageLength);
    });
</script>