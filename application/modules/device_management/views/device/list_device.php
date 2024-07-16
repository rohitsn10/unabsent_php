<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header">
                <a href="<?php echo base_url('device_management/device/add'); ?>">
                    <button type="button" class="btn btn-primary module_add_btn">Add</button>
                </a>
            </div>
            <div class="card-body">
                <table id="device" class="table datatable table-bordered dt-responsive align-left" style="width:100%">
                    <thead>
                        <tr>
                            <th>Sr. No.</th>
                            <th>Device Code</th>
                            <th>Device Serial Number</th>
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
        ajaxUrl = "<?php echo base_url('device_management/device/getAjaxData'); ?>";
        exportUrl = "<?php echo base_url('device_management/device/exportData'); ?>";
        columns = <?php echo $list_config ?>;
        initializeDataTable('#device', ajaxUrl, exportUrl, columns, lengthMenu, pageLength);

        $(document).on("click", ".delete_device", function() {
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
                    var urldata = "<?= base_url('device_management/device/deleteDevice'); ?>";
                    $.ajax({
                        type: 'POST',
                        async: false,
                        url: urldata,
                        data: {'iDeviceId' : id },
                        dataType: 'JSON',
                        success: function(result) {
                            if(result.status == 'success'){
                                setNotify('success',result.message);
                                reloadData();
                            }else{
                                setNotify('error',result.message);
                            }
                        }
                    });
                }
            });
        });



    });
</script>