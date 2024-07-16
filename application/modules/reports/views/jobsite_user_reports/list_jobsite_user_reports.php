<div class="row">
    <div class="col-lg-12">
        <div class="card" style="margin-bottom: 20px;">
            <div id="filter-header" class="card-header collapsed text-light" data-toggle="collapse" data-target="#filterCollapse">
                Filter Option
                <!-- <i class="icon-arrow-down pull-right"></i> -->
            </div>
            <!-- <div id="filterCollapse" class="collapse"> -->
                <form name="filter_form" id="filter_form">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label class="form-label">Range</label>
                                    <select class="form-control" name="range">
                                        <option value="">Select a Range</option>
                                        <?php foreach ($filter_arr as $key => $value) { ?>
                                            <option value="<?= $key ?>" <?= (isset($filterData['range']) && $filterData['range'] == $key) ? 'selected' : '' ?>>
                                                <?= $value ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="vJobsiteId" class="form-label">JobSite</label>
                                    <select name="vJobsiteId" id="vJobsiteId" class="form-control">
                                        <option value="">Select Jobsite</option>
                                        <?php foreach ($jobsite_arr as $key => $value) { ?>
                                            <option value="<?= $value['iJobsiteId'] ?>" <?= (isset($filterData['vJobsiteId']) && $filterData['vJobsiteId'] == $value['iJobsiteId']) ? 'selected' : '' ?>>
                                                <?= $value['vJobSiteName'] ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary" id="submit_filter">Submit</button>
                        <button type="button" class="btn btn-info" id="clear_filter">Clear All</button>
                    </div>
                </form>
            <!-- </div> -->
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-body">
                <table id="jobsite_user_reports" class="table datatable table-bordered dt-responsive align-left" style="width:100%">
                    <thead>
                        <tr>
                            <th>Sr. No.</th>
                            <th>User Name</th>
                            <th>User Type</th>
                            <th>Contact Number</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        ajaxUrl = "<?php echo base_url('reports/jobsite_user_reports/getAjaxData'); ?>";
        exportUrl = "<?php echo base_url('reports/jobsite_user_reports/exportData'); ?>";
        filterUrl = "<?php echo base_url('reports/jobsite_user_reports/get_filter_data'); ?>";
        clearFilterUrl = "<?php echo base_url('reports/jobsite_user_reports/clear_filter'); ?>";
        columns = <?php echo $list_config ?>;

        // jobsite_url = "<?= base_url('reports/jobsite_user_reports/get_jobsite/') . (isset($data['iJobsiteId']) ? $data['iJobsiteId'] : '0') ?>";
        // initializeLazySelect2("#iJobsiteId", jobsite_url, 'Please Select Jobsite');

        initializeDataTable('#jobsite_user_reports', ajaxUrl, exportUrl, columns, lengthMenu, pageLength);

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