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
                                    <label for="vJobsiteId" class="form-label">JobSite</label>
                                    <select name="vJobsiteId" id="vJobsiteId" class="form-control">
                                        <option value="">Select Jobsite</option>
                                        <?php foreach ($attendence_arr as $key => $value) { ?>
                                            <option value="<?= $value['iJobsiteId'] ?>" <?= (isset($filterData['vJobsiteId']) && $filterData['vJobsiteId'] == $value['iJobsiteId']) ? 'selected' : '' ?>>
                                                <?= $value['vJobSiteName'] ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="subcontractor" class="form-label">SubContractor</label>
                                    <select name="subcontractor" id="subcontractor" class="form-control">
                                        <option value="">Select SubContractor</option>
                                        <?php foreach ($subcontractor_arr as $key => $value) { ?>
                                            <option value="<?= $value['iSubContractorId'] ?>" <?= (isset($filterData['subcontractor']) && $filterData['subcontractor'] == $value['iSubContractorId']) ? 'selected' : '' ?>>
                                                <?= $value['subcontractor'] ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="supervisorname" class="form-label">Supervisor</label>
                                    <select name="supervisorname" id="supervisorname" class="form-control">
                                        <option value="">Select supervisor</option>
                                        <?php foreach ($supervisor_arr as $key => $value) { ?>
                                            <option value="<?= $value['iSupervisorId'] ?>" <?= (isset($filterData['supervisorname']) && $filterData['supervisorname'] == $value['iSupervisorId']) ? 'selected' : '' ?>>
                                                <?= $value['supervisorname'] ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="filter_type" class="form-label">Range</label>
                                    <select class="form-control" name="range"  id="range">
                                        <option value="daily">Daily</option>
                                        <?php foreach ($filter_arr as $key => $value) { ?>
                                            <option value="<?= $key ?>" <?= (isset($filterData['range']) && $filterData['range'] == $key) ? 'selected' : '' ?>>
                                                <?= $value ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3" id="start_date_container" style="display: none;">
                                <div class="form-group">
                                    <label for="start_date" class="form-label">Start Date</label>
                                    <input type="date" class="form-control" name="start_date" id="start_date" value="<?= isset($filterData['start_date']) ? $filterData['start_date'] : '' ?>">
                                </div>
                            </div>
                            <div class="col-md-3" id="end_date_container" style="display: none;">
                                <div class="form-group">
                                    <label for="end_date" class="form-label">End Date</label>
                                    <input type="date" class="form-control" name="end_date" id="end_date" value="<?= isset($filterData['end_date']) ? $filterData['end_date'] : '' ?>">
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
                <table id="attendance_reports" class="table datatable table-bordered dt-responsive align-left" style="width:100%">
                    <thead>
                        <tr>
                            <th>Sr. No.</th>
                            <th>User Name</th>
                            <th>User Type</th>
                            <th>Date</th>
                            <th>In Time</th>
                            <th>In Jobsite</th>
                            <th>In Location</th>
                            <th>Out Jobsite</th>
                            <th>Out Time</th>
                            <th>Out Location</th>
                            <th>Total Working Hours</th>
                            <th>Assigned Jobsite</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>
</div>
</div>

<script>
    $(document).ready(function() {
        // Calculate the first and last day of the current month
        var today = new Date();
        var firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
        var lastDay = new Date(today.getFullYear(), today.getMonth() + 1, 0);

        // Format the dates as YYYY-MM-DD
        var formatDate = function(date) {
            var d = new Date(date),
                month = '' + (d.getMonth() + 1),
                day = '' + d.getDate(),
                year = d.getFullYear();

            if (month.length < 2) month = '0' + month;
            if (day.length < 2) day = '0' + day;

            return [year, month, day].join('-');
        };

        // Set the default values for start_date and end_date
        $('#start_date').val(formatDate(firstDay));
        $('#end_date').val(formatDate(lastDay));

        //This code is for display for custom date selection
        document.getElementById('range').addEventListener('change', function() {
            var startDateContainer = document.getElementById('start_date_container');
            var endDateContainer = document.getElementById('end_date_container');
            if (this.value === 'custom') {
                startDateContainer.style.display = 'block';
                endDateContainer.style.display = 'block';
            } else {
                startDateContainer.style.display = 'none';
                endDateContainer.style.display = 'none';
            }
        });

        ajaxUrl = "<?php echo base_url('reports/attendance_reports/getAjaxData'); ?>";
        exportUrl = "<?php echo base_url('reports/attendance_reports/exportData'); ?>";
        filterUrl = "<?php echo base_url('reports/attendance_reports/get_filter_data'); ?>";
        clearFilterUrl = "<?php echo base_url('reports/attendance_reports/clear_filter'); ?>";
        columns = <?php echo $list_config ?>;

        initializeDataTable('#attendance_reports', ajaxUrl, exportUrl, columns, lengthMenu, pageLength);

        $('#clear_filter').on('click', function(e) {
            e.preventDefault();
            $.ajax({
                url: clearFilterUrl,
                type: 'POST',
                dataType: 'JSON',
                success: function(response) {
                    $('#filter_form').trigger("reset");
                    $('#start_date').val(formatDate(firstDay));
                    $('#end_date').val(formatDate(lastDay));
                    reloadData();
                },
                error: function(xhr, status, error) {
                    setNotify("error", 'Ajax request failed:' + error);
                },
                complete: function() {}
            });

        });

        $.validator.addMethod("endDateAfterStartDate", function(value, element) {
            var startDate = $('#start_date').val();
            if (startDate) {
                return new Date(value) > new Date(startDate);
            }
            return true;
        }, "End date must be greater than start date");

        $.validator.addMethod("notEqualDates", function(value, element) {
            var startDate = $('#start_date').val();
            if (startDate) {
                return new Date(value).getTime() !== new Date(startDate).getTime();
            }
            return true;
        }, "Start date and end date cannot be the same");

        $("#filter_form").validate({
            rules: {
                start_date: {
                    required: true,
                },
                end_date: {
                    required: true,
                    endDateAfterStartDate: true,
                    notEqualDates: true
                },
            },
            messages: {
                start_date: {
                    required: "Start date is required",
                },
                end_date: {
                    required: "End date is required",
                    endDateAfterStartDate: "End date must be after start date",
                    notEqualDates: "Start date and end date cannot be the same"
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