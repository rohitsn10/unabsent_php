<table id="log_table" class="table datatable table-bordered dt-responsive align-middle" style="width:100%">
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
        ajaxUrl = "<?php echo base_url('contractors_management/subcontractor_log/getAjaxData/') . (isset($user_id) ? $this->general->encrypt($user_id) : '0') ?>";
        exportUrl = "<?php echo base_url('contractors_management/subcontractor_log/exportData/') . (isset($user_id) ? $this->general->encrypt($user_id) : '0') ?>";
        columns = <?php echo $list_config ?>;
        initializeDataTable('#log_table', ajaxUrl, exportUrl, columns, lengthMenu, pageLength);
    });
</script>