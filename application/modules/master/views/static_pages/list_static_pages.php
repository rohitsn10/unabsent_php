<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-body">
                <table id="static_pages" class="table datatable table-bordered dt-responsive align-middle" style="width:100%">
                    <thead>
                        <tr>
                            <th>Page Title</th>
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
        ajaxUrl = "<?php echo base_url('master/static_pages/getAjaxData'); ?>";
        exportUrl = "<?php echo base_url('master/static_pages/exportData'); ?>";
        columns = <?php echo $list_config ?>;
        initializeDataTable('#static_pages',ajaxUrl, exportUrl, columns, lengthMenu, pageLength);
    });
</script>