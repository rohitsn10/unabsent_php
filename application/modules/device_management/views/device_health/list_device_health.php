<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header">
                <h5 class="text-primary"><?= ($device_count != 0)? $device_count." Devices Assigned": "No Devices Assigned" ?></h5>
            </div>
            <div class="card-body">
                <table id="device_health" class="table datatable table-bordered dt-responsive align-left" style="width:100%">
                    <thead>
                        <tr>
                            <th>Sr.No.</th>
                            <th>Device Code</th>
                            <th>Device Serial Number</th>
                            <!-- <th>Battery Percentage</th> -->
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
        ajaxUrl = "<?php echo base_url('device_management/device_health/getAjaxData'); ?>";
        exportUrl = "<?php echo base_url('device_management/device_health/exportData'); ?>";
        columns = <?php echo $list_config ?>;
        initializeDataTable('#device_health', ajaxUrl, exportUrl, columns, lengthMenu, pageLength);
    });
</script>