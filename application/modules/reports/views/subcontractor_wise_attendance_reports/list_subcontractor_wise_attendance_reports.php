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
                                <label for="filter_type" class="form-label">Range</label>
                                <select class="form-control" name="range" id="range">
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
                                <label for="iUserId" class="form-label">Vendor Name</label>
                                <select name="iUserId" id="iUserId" class="form-control">
                                    <option value="">Select vendor name</option>
                                    <?php foreach ($subcontractor_arr as $key => $value) { ?>
                                        <option value="<?= $value['iUserId'] ?>" <?= (isset($filterData['iUserId']) && $filterData['iUserId'] == $value['iUserId']) ? 'selected' : '' ?>>
                                            <?= $value['vVendorName'] ?>
                                        </option>
                                    <?php } ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="filter_type_hours" class="form-label">Working hour</label>
                                <select class="form-control" name="hours" id="hours">
                                    <option value="">Select hours</option>
                                    <?php foreach ($filter_arr_hours as $key => $value) { ?>
                                        <option value="<?= $key ?>" <?= (isset($filterData['hours']) && $filterData['hours'] == $key) ? 'selected' : '' ?>>
                                            <?= $value ?>
                                        </option>
                                    <?php } ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3" id="start_date_container" <?= (isset($filterData['range']) && $filterData['range'] == 'custom') ? '' : 'style="display: none;"' ?>>
                            <div class="form-group">
                                <label for="start_date" class="form-label">Start Date</label>
                                <input type="date" class="form-control" name="start_date" id="start_date" value="<?= isset($filterData['start_date']) ? $filterData['start_date'] : '' ?>">
                            </div>
                        </div>
                        <div class="col-md-3" id="end_date_container" <?= (isset($filterData['range']) && $filterData['range'] == 'custom') ? '' : 'style="display: none;"' ?>>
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
                    <b id="totalHours" style="font-size: 20px; margin-left: 35px; color: #4c7cf3;"></b>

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
                <table id="subcontractor_wise_attendance_reports" class="table datatable table-bordered dt-responsive align-left" style="width:100%">
                    <thead>
                        <tr>
                            <th>Sr. No.</th>
                            <th>Full Name</th>
                            <th>User Type (Worker / Supervisor)</th>
                            <th>Phone Number</th>
                            <th>Total Working Hours</th>
                        </tr>
                    </thead>
                    <!-- <tfoot>
                        <tr>
                            <td colspan="4" style="text-align: right;"><b>Total:</b></td>
                            <td><b id="totalHours"></b></td>
                        </tr>
                    </tfoot> -->
                </table>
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

        var todayFormatted = formatDate(today);

        // Set the default values for start_date and end_date to empty
        $('#start_date').val('');
        $('#end_date').val('');

        //This code is for display for custom date selection
        $('#range').change(function() {
            var startDateContainer = $('#start_date_container');
            var endDateContainer = $('#end_date_container');

            if ($(this).val() === 'custom') {
                startDateContainer.show(); // Show the start date container
                endDateContainer.show(); // Show the end date container
                $('#start_date').val(''); // Clear the start date value
                $('#end_date').val(''); // Clear the end date value
            } else {
                startDateContainer.hide(); // Hide the start date container
                endDateContainer.hide(); // Hide the end date container
                $('#start_date').val(formatDate(firstDay)); // Set default start date
                $('#end_date').val(formatDate(lastDay)); // Set default end date
            }
        });

        ajaxUrl = "<?php echo base_url('reports/subcontractor_wise_attendance_reports/getAjaxData'); ?>";
        exportUrl = "<?php echo base_url('attendance_reports/subcontractor_wise_attendance_reports_export/exportData'); ?>";
        filterUrl = "<?php echo base_url('reports/subcontractor_wise_attendance_reports/get_filter_data'); ?>";
        clearFilterUrl = "<?php echo base_url('reports/subcontractor_wise_attendance_reports/clear_filter'); ?>";
        columns = <?php echo $list_config ?>;

        initializeDataTable('#subcontractor_wise_attendance_reports', ajaxUrl, exportUrl, columns, lengthMenu, pageLength);

        $('#subcontractor_wise_attendance_reports').on('xhr.dt', function(e, settings, json, xhr) {
            const totalHoursLabel = "Total Working Hours: ";
            $('#totalHours').text(totalHoursLabel + json.totalHours);
            $('#totalHoursFooter').text(json.totalHours);
        });

        $('#clear_filter').on('click', function(e) {
            e.preventDefault();
            $.ajax({
                url: clearFilterUrl,
                type: 'POST',
                dataType: 'JSON',
                success: function(response) {
                    $('#filter_form')[0].reset();
                    $('#range').html('<?php foreach ($filter_arr as $key => $value) { ?><option value="<?= $key ?>"><?= $value ?></option><?php } ?>');
                    // $('#range').html('<option value="daily">Daily</option><?php foreach ($filter_arr as $key => $value) { ?><option value="<?= $key ?>"><?= $value ?></option><?php } ?>');
                    $('#start_date_container').hide();
                    $('#end_date_container').hide();
                    $('#start_date').val('');
                    $('#end_date').val('');
                    $('#range').val('daily');
                    reloadData();
                },
                error: function(xhr, status, error) {
                    setNotify("error", 'Ajax request failed:' + error);
                }
            });
        });

        $.validator.addMethod("endDateAfterStartDate", function(value, element) {
            var startDate = $('#start_date').val();
            if (startDate) {
                return new Date(value) >= new Date(startDate);
            }
            return true;
        }, "End date must be greater than start date");

        // $.validator.addMethod("notEqualDates", function(value, element) {
        //     var startDate = $('#start_date').val();
        //     if (startDate) {
        //         return new Date(value).getTime() !== new Date(startDate).getTime();
        //     }
        //     return true;
        // }, "Start date and end date cannot be the same");

        $.validator.addMethod("notToday", function(value, element) {
            return value !== todayFormatted; // Ensure the end date is not today's date
        }, "Cannot be today's date");

        $("#filter_form").validate({
            rules: {
                range: {
                    required: true,
                },
                start_date: {
                    required: function(element) {
                        return $('#range').val() === 'custom';
                    },
                    notToday: true
                },
                end_date: {
                    required: function(element) {
                        return $('#range').val() === 'custom';
                    },
                    endDateAfterStartDate: true,
                    notToday: true
                    // notEqualDates: true
                },
            },
            messages: {
                range: {
                    required: "Range is required",
                },
                start_date: {
                    required: "Start date is required",
                    notToday: "Start date cannot be today's date",
                },
                end_date: {
                    required: "End date is required",
                    endDateAfterStartDate: "End date must be after start date",
                    notToday: "End date cannot be today's date",
                    // notEqualDates: "Start date and end date cannot be the same"
                },
            },
            ignore: [],

            submitHandler: function(form, event) {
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
                    }
                });
            },
        });
    });
</script>