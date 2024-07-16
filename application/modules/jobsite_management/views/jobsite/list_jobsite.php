<div class="row">
    <div class="col-lg-12">
        <div class="card">
                <?php
                $roleCode = $this->session->userdata('vRoleCode');
                if ($roleCode != 'sub_contractor' ) {
                ?>
                    <div class="card-header">
                        <a href="<?php echo base_url('jobsite_management/jobsite/add'); ?>">
                            <button type="button" class="btn btn-primary module_add_btn">Add</button>
                        </a>
                    </div>
                <?php } ?>

            <div class="card-body">
                <table id="jobsite" class="table datatable table-bordered dt-responsive align-left" style="width:100%">
                    <thead>
                        <tr>
                            <th>Sr. No.</th>
                            <th>Jobsite Code</th>
                            <th>JobSite Name</th>
                            <th>Stage</th>
                            <th>Users</th>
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
        ajaxUrl = "<?php echo base_url('jobsite_management/jobsite/getAjaxData'); ?>";
        exportUrl = "<?php echo base_url('jobsite_management/jobsite/exportData'); ?>";
        columns = <?php echo $list_config ?>;
        initializeDataTable('#jobsite', ajaxUrl, exportUrl, columns, lengthMenu, pageLength);

        $(document).on("click", ".delete_jobsite", function() {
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
                    var urldata = "<?= base_url('jobsite_management/jobsite/deleteJobsite'); ?>";
                    $.ajax({
                        type: 'POST',
                        async: false,
                        url: urldata,
                        data: {
                            'iJobsiteId': id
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
        });

    });
</script>