<table id="devicelog" class="table datatable table-bordered dt-responsive align-middle" style="width:100%">
    <thead>
        <tr>
            <th>Action</th>
            <th>Action By</th>
            <th>Changes</th>
            <th>Modified Date</th>
        </tr>
    </thead>
</table>


<script>
    $(document).ready(function() {
        ajaxUrl = "<?php echo base_url('device_management/device_log/getAjaxData/') . (isset($device_id) ? $device_id : '0') ?>";
        exportUrl = "<?php echo base_url('device_management/device_log/exportData/'). (isset($device_id) ? $device_id : '0') ?>";
        columns = <?php echo $list_config ?>;
        initializeDataTable('#devicelog', ajaxUrl, exportUrl, columns, lengthMenu, pageLength);
    });
</script>