<table id="userlog" class="table datatable table-bordered dt-responsive align-middle" style="width:100%">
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
        ajaxUrl = "<?php echo base_url('user_management/user_log/getAjaxData/') . (isset($user_id) ? $this->general->encrypt($user_id) : '0') ?>";
        exportUrl = "<?php echo base_url('user_management/user_log/exportData/') . (isset($user_id) ? $this->general->encrypt($user_id) : '0') ?>";
        columns = <?php echo $list_config ?>;
        initializeDataTable('#userlog', ajaxUrl, exportUrl, columns, lengthMenu, pageLength);
    });
</script>