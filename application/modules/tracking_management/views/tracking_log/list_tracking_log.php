<div class="row">
    <div class="col-lg-12">
        <div class="card" style="margin-bottom: 20px;">
            <div id="filter-header" class="card-header collapsed text-light" data-toggle="collapse" data-target="#filterCollapse">
                Filter Option
                <i class="icon-arrow-down pull-right"></i>
            </div>
            <div id="filterCollapse" class="collapse">
                <form name="filter_form" id="filter_form">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="vJobsiteId" class="form-label">JobSite</label>
                                    <select name="vJobsiteId" id="vJobsiteId" class="form-control">
                                        <option></option>
                                    </select>
                                </div>
                            </div>
                            <!-- <div class="col-md-3">
                                <div class="form-group">
                                    <label for="iUserId" class="form-label">Supervisor</label>
                                    <select name="iUserId" id="iUserId" class="form-control" disabled>
                                        <option value="">Select supervisor</option>
                                    </select>
                                </div>
                            </div> -->
                        </div>

                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary" id="submit_filter">Submit</button>
                        <button type="button" class="btn btn-info" id="clear_filter">Clear All</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-body">
                <table id="tracking_log" class="table datatable table-bordered dt-responsive align-left" style="width:100%">
                    <thead>
                        <tr>
                            <th>Sr. No.</th>
                            <th>User Name</th>
                            <th>Contact Number</th>
                            <th>User Type</th>
                            <!-- <th>Device Serial</th> -->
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
        ajaxUrl = "<?php echo base_url('tracking_management/tracking_log/getAjaxData'); ?>";
        exportUrl = "<?php echo base_url('tracking_management/tracking_log/exportData'); ?>";
        filterUrl = "<?php echo base_url('tracking_management/tracking_log/get_filter_data'); ?>";
        clearFilterUrl = "<?php echo base_url('tracking_management/tracking_log/clear_filter'); ?>";
        columns = <?php echo $list_config ?>;

        jobsite_url = "<?= base_url('tracking_management/tracking_log/get_jobsite/') . (isset($data['vJobsiteId']) ? $data['vJobsiteId'] : '0') ?>";
        initializeLazySelect2("#vJobsiteId", jobsite_url, 'Please Select Jobsite');

        // $('#vJobsiteId').on("change", function(e) {
        //     var iJobsiteId = $(this).val();
        //     if (iJobsiteId != 0) {
        //         jobsite_data_url = "<?php echo base_url('tracking_management/tracking_log/get_supervisor/') ?>" + iJobsiteId + "/<?php echo (isset($data['iUserId']) ? $data['iUserId'] : '0') ?>";
        //         $('#iUserId').removeAttr("disabled");
        //         initializeLazySelect2("#iUserId", jobsite_data_url, 'Please select Superviosr');
        //     }
        // });

        initializeDataTable('#tracking_log', ajaxUrl, exportUrl, columns, lengthMenu, pageLength);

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
            rules: {},
            messages: {},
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