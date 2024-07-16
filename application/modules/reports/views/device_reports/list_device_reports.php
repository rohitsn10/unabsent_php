<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-body">
                <table id="device_reports" class="table datatable table-bordered dt-responsive align-left" style="width:100%">
                    <thead>
                        <tr>
                            <th>Sr. No.</th>
                            <th>Device Code</th>
                            <th>Device Serial Number</th>
                            <th>Assigned User</th>
                            <!-- <th>Device Battery</th> -->
                            <!-- <th>No. of time device switch off</th> -->
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        ajaxUrl = "<?php echo base_url('reports/device_reports/getAjaxData'); ?>";
        exportUrl = "<?php echo base_url('reports/device_reports/exportData'); ?>";
        filterUrl = "<?php echo base_url('reports/device_reports/get_filter_data'); ?>";
        clearFilterUrl = "<?php echo base_url('reports/device_reports/clear_filter'); ?>";
        columns = <?php echo $list_config ?>;

        initializeDataTable('#device_reports', ajaxUrl, exportUrl, columns, lengthMenu, pageLength);

        $('#clear_filter').on('click', function(e) {
            e.preventDefault();
            $.ajax({
                url: clearFilterUrl,
                type: 'POST',
                dataType: 'JSON',
                success: function(response) {
                    $('#filter_form').trigger("reset");
                    reloadData();
                },
                error: function(xhr, status, error) {
                    setNotify("error", 'Ajax request failed:' + error);
                },
                complete: function() {}
            });

        })

        $("#filter_form").validate({
            rules: {
                range: {
                    required: true,
                },
            },
            messages: {
                range: {
                    required: "Range is required",
                },
            },
            ignore: [],
            submitHandler: function(form, event) {
                event.preventDefault();
                $.ajax({
                    url: filterUrl,
                    type: 'POST',
                    data: $(form).serialize(),
                    dataType: 'JSON',
                    success: function(response) {
                        reloadData();
                    },
                    error: function(xhr, status, error) {
                        setNotify("error", 'Ajax request failed:' + error);
                    },
                    complete: function() {}
                });

            },
        });
    });
</script>