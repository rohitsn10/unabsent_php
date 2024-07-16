<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header">
                <a href="<?php echo base_url('area_management/area/add'); ?>">
                    <button type="button" class="btn btn-primary module_add_btn">Add</button>
                </a>
                <button type="button" class="btn btn-success" id="bulkActive">Active</button>
                <button type="button" class="btn btn-danger" id="bulkInative">Inactive</button>
            </div>
            <div class="card-body">
                <table id="area" class="table datatable table-bordered dt-responsive align-left" style="width:100%">
                    <thead>
                        <tr>
                            <th><input type="checkbox" id="checkAll"></th>
                            <th>Sr. No.</th>
                            <th>Area Name</th>
                            <th>Status</th>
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
        ajaxUrl = "<?php echo base_url('area_management/area/getAjaxData'); ?>";
        exportUrl = "<?php echo base_url('area_management/area/exportData'); ?>";
        bulkUpdateStatusUrl = "<?php echo base_url('area_management/area/bulk_update_status'); ?>";
        columns = <?php echo $list_config ?>;
        columns.unshift({
            "data": "checkbox",
            "orderable": false,
            "searchable": false,
            "width": "1%",
            "className": "text-center",
        });
        initializeDataTable('#area', ajaxUrl, exportUrl, columns, lengthMenu, pageLength);

        $('#checkAll').change(function() {
            $('.bulk-checkbox').prop('checked', this.checked);
        });

        $(document).on('change', '.bulk-checkbox', function() {
            if (!this.checked) {
                $('#checkAll').prop('checked', false);
            }
        });

        $('#bulkActive').on('click', function() {
            handleBulkUpdate('active');
        });

        $('#bulkInative').on('click', function() {
            handleBulkUpdate('inactive');
        });

        function handleBulkUpdate(action) {
            var selectedIds = $('.bulk-checkbox:checked').map(function() {
                return $(this).val();
            }).get();

            if (selectedIds.length > 0) {
                $.ajax({
                    type: 'POST',
                    url: bulkUpdateStatusUrl,
                    dataType: "JSON",
                    data: {
                        status: action,
                        selectedIds: selectedIds
                    },
                    success: function(result) {
                        if (result.success) {
                            setNotify("success", result.message);
                            $('#checkAll').prop('checked', false);
                            reloadData();
                        } else {
                            setNotify("error", result.message);
                        }

                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX error:', status, error);
                    }
                });
            } else {
                Swal.fire({
                    icon: 'info',
                    title: 'No area selected',
                    text: 'Please select area for bulk ' + action + '.',
                    customClass: {
                        confirmButton: 'btn btn-primary'
                    }
                });
            }
        }

    });
</script>