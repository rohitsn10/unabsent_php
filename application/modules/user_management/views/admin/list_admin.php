<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header">
                <a href="<?php echo base_url('user_management/admin/add_admin') ?>">
                    <button type="button" class="btn btn-primary module_add_btn">Add</button>
                </a>
                <button type="button" class="btn btn-success" id="bulkActive">Active</button>
                <button type="button" class="btn btn-danger" id="bulkInative">Inactive</button>
            </div>
            <div class="card-body">
                <table id="admin" class="datatable table table-bordered dt-responsive align-middle" style="width:100%">
                    <thead>
                        <tr>
                            <th><input type="checkbox" id="checkAll"></th>
                            <th>Sr.No.</th>
                            <th>Full name</th>
                            <th>Email</th>
                            <th>Phone Number</th>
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
    function go_to_location(btn) {
        var id = $(btn).data(id);
        var href = $(btn).data(href);

        var expirationDate = new Date();
        expirationDate.setTime(expirationDate.getTime() + (1 * 60 * 60 * 1000));
        document.cookie = "selectedTabIndex=" + href.id + ";expires=" + expirationDate.toUTCString() + "; path=/";
        document.location.href = href.href;
    }
    $(document).ready(function() {
        ajaxUrl = "<?php echo base_url('user_management/admin/getAjaxData') ?>";
        exportUrl = "<?php echo base_url('user_management/admin/exportData'); ?>";
        bulkUpdateStatusUrl = "<?php echo base_url('user_management/admin/bulk_update_status'); ?>";
        columns = <?php echo $list_config ?>;
        columns.unshift({
            "data": "checkbox",
            "orderable": false,
            "searchable": false,
            "width": "5%",
            "className": "text-center",
        });

        initializeDataTable('#admin', ajaxUrl, exportUrl, columns, lengthMenu, pageLength);

        $(document).on("click", ".delete_user", function() {
            var id = $(this).attr('data-id');
            Swal.fire({
                title: 'Are you sure?',
                text: 'You won\'t be able to revert this!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    var urldata = "<?= base_url('user_management/admin/delete_admin'); ?>";
                    $.ajax({
                        type: 'POST',
                        async: false,
                        url: urldata,
                        data: {
                            'id': id
                        },
                        dataType: 'JSON',
                        success: function(result) {
                            if (result.success) {
                                setNotify("success", result.message);
                                reloadData();
                            } else {
                                setNotify("error", result.message);
                            }
                        }
                    });
                }
            });
        });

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
                    title: 'No admin selected',
                    text: 'Please select admin for bulk ' + action + '.',
                    customClass: {
                        confirmButton: 'btn btn-primary'
                    }
                });
            }
        }

        // Function to delete a cookie by setting its expiration to the past
        function deleteCookie(cookieName) {
            var pastDate = new Date(0);
            document.cookie = cookieName + "=; expires=" + pastDate.toUTCString() + "; path=/";
        }

        // Example: Delete a cookie named "yourCookieName"
        deleteCookie('selectedTabIndex');

    });
</script>