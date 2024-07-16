<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header">
                <a href="<?php echo base_url('alerts_management/alert_type/add'); ?>">
                    <button type="button" class="btn btn-primary module_add_btn">Add</button>
                </a>
            </div>
            <div class="card-body">
                <table id="alert_type" class="table datatable table-bordered dt-responsive align-middle" style="width:100%">
                    <thead>
                        <tr>
                            <th>Sr.no.</th>
                            <th>Alert Type</th>
                            <th>Status</th>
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

        ajaxUrl = "<?php echo base_url('alerts_management/alert_type/getAjaxData'); ?>";
        exportUrl = "<?php echo base_url('alerts_management/alert_type/exportData'); ?>";
        columns = <?php echo $list_config ?>;
        initializeDataTable('#alert_type', ajaxUrl, exportUrl, columns, lengthMenu, pageLength);

        $(document).on("click", ".delete_alertType", function() {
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
                    var urldata = "<?= base_url('alerts_management/alert_type/deletealertType'); ?>";
                    $.ajax({
                        type: 'POST',
                        async: false,
                        url: urldata,
                        data: {
                            'iAlertTypeId': id
                        },
                        dataType: 'JSON',
                        success: function(result) {
                            if (result.status == 'success') {
                                setNotify('success', result.message);
                                reloadData();
                            } else {
                                Swal.fire({
                                    title: 'Alert Exists',
                                    text: 'Alert Type cannot be deleted as you have sent alerts of this type',
                                    icon: 'error',
                                    confirmButtonColor: '#3085d6' 
                                });
                            }
                        }
                    });
                }
            });
        });

    });
</script>