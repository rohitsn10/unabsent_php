<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-body">
                <table id="role" class="datatable table table-bordered dt-responsive align-middle" style="width:100%">
                    <thead>
                        <tr>
                            <th>Sr No</th>
                            <th>Role</th>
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
        ajaxUrl = "<?php echo base_url('role_permission/role/getAjaxData'); ?>";
        exportUrl = "<?php echo base_url('role_permission/role/exportData'); ?>";
        columns = <?php echo $list_config ?>;
        initializeDataTable('#role', ajaxUrl, exportUrl, columns, lengthMenu, pageLength);
        $(document).on("click", ".delete_role", function() {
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
                    var urldata = "<?= base_url('user/role/deleteRole'); ?>";
                    $.ajax({
                        type: 'POST',
                        async: false,
                        url: urldata,
                        data: {
                            'iRoleId': id
                        },
                        dataType: 'JSON',
                        success: function(result) {
                            if (result.status == 'success') {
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
    });
</script>