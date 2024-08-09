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
                                <label for="iUserId" class="form-label">MainContractor Name</label>
                                <select name="iUserId" id="iUserId" class="form-control">
                                    <option value="">Select MainContractor</option>
                                    <?php foreach ($main_contractor_arr as $key => $value) { ?>
                                        <option value="<?= $value['iUserId'] ?>" <?= (isset($filterData['iUserId']) && $filterData['iUserId'] == $value['iUserId']) ? 'selected' : '' ?>>
                                            <?= $value['vFullName'] ?>
                                        </option>
                                    <?php } ?>
                                </select>
                            </div>
                        </div>

                        <!-- <div class="col-md-3">
                            <div class="form-group">
                                <label for="iLocationId" class="form-label">Location Name</label>
                                <select name="iLocationId" id="iLocationId" class="form-control">
                                    <option value="">Select Location</option>
                                    <?php foreach ($location_arr as $key => $value) { ?>
                                        <option value="<?= $value['iLocationId'] ?>" <?= (isset($filterData['iLocationId']) && $filterData['iLocationId'] == $value['iLocationId']) ? 'selected' : '' ?>>
                                            <?= $value['vLocationName'] ?>
                                        </option>
                                    <?php } ?>
                                </select>
                            </div>
                        </div> -->

                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="iLocationId" class="form-label">Location Name</label>
                                <select name="iLocationId" id="iLocationId" class="form-control">
                                    <option value="">Select Location</option>
                                    <?php if (isset($filterData['iLocationId']) && $filterData['iLocationId']) : ?>
                                        <option value="<?= $filterData['iLocationId'] ?>" selected><?= $filterData['vLocationName'] ?></option>
                                    <?php endif; ?>
                                </select>
                            </div>
                        </div>



                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="startDate" class="form-label">Start Date</label>
                                <input type="date" class="form-control" name="startDate" id="startDate" value="<?= isset($filterData['startDate']) ? $filterData['startDate'] : '' ?>">
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="endDate" class="form-label">End Date</label>
                                <input type="date" class="form-control" name="endDate" id="endDate" value="<?= isset($filterData['endDate']) ? $filterData['endDate'] : '' ?>">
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
                <table id="usage_reports" class="table datatable table-bordered dt-responsive align-left" style="width:100%">
                    <thead>
                        <tr>
                            <th></th>
                            <th>Sr. No.</th>
                            <th>Main Contractor Name</th>
                            <!-- <th>Location Name</th> -->
                            <th>Total Jobsites</th>
                            <th>Total Users</th>
                            <th>Average Attendance</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="d-none" id="usage_reports_location">
    <table id="usage_reports_clone" class="table table-bordered dt-responsive align-middle" style="width:100%">
        <thead>
            <tr>
                <th>Locations</th>
            </tr>
        </thead>
    </table>
</div>

<script>
    $(document).ready(function() {
        // URL to fetch locations
        var locationUrl = "<?php echo base_url('reports/usage_reports/get_location'); ?>";

        // Fetch the selected location ID and name from PHP
        var selectedLocationId = "<?php echo isset($filterData['iLocationId']) ? $filterData['iLocationId'] : ''; ?>";
        var selectedLocationName = "<?php echo isset($filterData['vLocationName']) ? $filterData['vLocationName'] : ''; ?>";

        // Function to format dates as YYYY-MM-DD
        var formatDate = function(date) {
            var year = date.getFullYear();
            var month = ('0' + (date.getMonth() + 1)).slice(-2);
            var day = ('0' + date.getDate()).slice(-2);
            return year + '-' + month + '-' + day;
        };

        // Calculate current month's start and end dates
        var today = new Date();
        var startDate = new Date(today.getFullYear(), today.getMonth(), 1);
        var endDate = new Date(today.getFullYear(), today.getMonth() + 1, 0);

        // Set default dates if not already set
        if (!$('#startDate').val()) {
            $('#startDate').val(formatDate(startDate));
        }
        if (!$('#endDate').val()) {
            $('#endDate').val(formatDate(endDate));
        }

        // Initialize DataTables and related functionality
        var ajaxUrl = "<?php echo base_url('reports/usage_reports/getAjaxData'); ?>";
        var exportUrl = "<?php echo base_url('reports/usage_reports/exportData'); ?>";
        var filterUrl = "<?php echo base_url('reports/usage_reports/get_filter_data'); ?>";
        var clearFilterUrl = "<?php echo base_url('reports/usage_reports/clear_filter'); ?>";
        var embeddedAjaxUrl = "<?php echo base_url('reports/usage_reports_location/getAjaxData'); ?>";

        var columns = <?php echo $list_config ?>;
        var sub_columns = <?php echo $sub_list_config ?>;
        var htmlData = $("#usage_reports_location").html();

        // Initialize DataTable with expandable rows
        initializeDataTableExpandedRow('#usage_reports', ajaxUrl, exportUrl, columns, lengthMenu, pageLength, embeddedAjaxUrl, sub_columns, htmlData, '#usage_reports_clone');

        // Handle change event for contractor dropdown
        $('#iUserId').on('change', function() {
            var contractorId = $(this).val();
            if (contractorId) {
                $.ajax({
                    url: locationUrl,
                    type: 'POST',
                    data: { maincontractorId: contractorId },
                    dataType: 'JSON',
                    success: function(response) {
                        var $locationSelect = $('#iLocationId');
                        $locationSelect.empty().append('<option value="">Select Location</option>');
                        $.each(response.locations, function(index, location) {
                            var selected = (location.iLocationId == selectedLocationId) ? 'selected' : '';
                            $locationSelect.append('<option value="' + location.iLocationId + '" ' + selected + '>' + location.vLocationName + '</option>');
                        });
                    },
                    error: function(xhr, status, error) {
                        setNotify("error", 'Ajax request failed: ' + error);
                    }
                });
            } else {
                $('#iLocationId').empty().append('<option value="">Select Location</option>');
            }
        });

        // Trigger change event to populate location if contractor is pre-selected
        if ($('#iUserId').val()) {
            $('#iUserId').trigger('change');
        }

        // Handle clear filter button click
        $('#clear_filter').on('click', function(e) {
            e.preventDefault();
            $.ajax({
                url: clearFilterUrl,
                type: 'POST',
                dataType: 'JSON',
                success: function(response) {
                    $('#filter_form').trigger("reset");
                    $('#startDate').val(formatDate(startDate));
                    $('#endDate').val(formatDate(endDate));
                    $('#iLocationId').val('').trigger('change');
                    $('#iUserId').val('').trigger('change'); // Reset MainContractor dropdown
                    reloadData();
                },
                error: function(xhr, status, error) {
                    setNotify("error", 'Ajax request failed: ' + error);
                }
            });
        });

        // Form validation and submission
        $("#filter_form").validate({
            rules: {
                startDate: {
                    required: true,
                },
                endDate: {
                    required: true,
                },
            },
            messages: {
                startDate: {
                    required: "Start Date is required",
                },
                endDate: {
                    required: "End Date is required",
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
                        setNotify("error", 'Ajax request failed: ' + error);
                    }
                });
            }
        });
    });
</script>
