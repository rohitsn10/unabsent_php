<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <?php
            $roleCode = $this->session->userdata('vRoleCode');
            if ($roleCode != 'sub_contractor') {
            ?>
                <div class="card-header">
                    <a href="<?php echo base_url('user_management/users/add_user'); ?>">
                        <button type="button" class="btn btn-primary module_add_btn">Add</button>
                    </a>
                    <button type="button" class="btn btn-success" id="bulkActive">Active</button>
                    <button type="button" class="btn btn-danger" id="bulkInative">Inactive</button>
                </div>
            <?php } ?>
            <div class="card-body">
                <table id="users" class="table datatable table-bordered dt-responsive align-left" style="width:100%">
                    <thead>
                        <tr>
                            <th><input type="checkbox" id="checkAll"></th>
                            <th>Sr.no.</th>
                            <th>Full Name</th>
                            <th>Phone Number</th>
                            <th>Email</th>
                            <th>Role</th>
                            <!-- <th>Device Serial Number</th> -->
                            <!-- <th>Battery Percentage</th> -->
                            <th>Status</th>
                            <?php if ($roleCode != 'sub_contractor') { ?>
                                <th>Action</th>
                            <?php } ?>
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
        ajaxUrl = "<?php echo base_url('user_management/users/getAjaxData'); ?>";
        exportUrl = "<?php echo base_url('user_management/users/exportData'); ?>";
        bulkUpdateStatusUrl = "<?php echo base_url('user_management/users/bulk_update_status'); ?>";
        columns = <?php echo $list_config ?>;
        columns.unshift({
            "data": "checkbox",
            "orderable": false,
            "searchable": false,
            "width": "5%",
            "className": "text-center",
        });
        initializeDataTable('#users', ajaxUrl, exportUrl, columns, lengthMenu, pageLength);

        /* $(document).on("click", ".delete_users", function() {
            var id = $(this).attr('data-id');
            Swal.fire({
                title: 'Are you sure?',
                text: 'To delete the users',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    var urldata = "<?= base_url('user_management/users/deleteusers'); ?>";
                    $.ajax({
                        type: 'POST',
                        async: false,
                        url: urldata,
                        data: {
                            'iUserId': id
                        },
                        dataType: 'JSON',
                        success: function(result) {
                            if (result.status == 'success') {
                                setNotify('success', result.message);
                                reloadData();
                            } else {
                                setNotify('error', result.message);
                            }
                        }
                    });
                }
            });
        }); */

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
                    text: 'Please select users for bulk ' + action + '.',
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