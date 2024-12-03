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
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="form-label">Filter by range</label>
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
                <table id="working_hours_reports" class="table datatable table-bordered dt-responsive align-left" style="width:100%">
                    <thead>
                        <tr>
                            <th>Sr. No.</th>
                            <th>Full Name</th>
                            <th>Phone Number</th>
                            <th>User Type (Worker / Supervisor)</th>
                            <th>Working Hours</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="detailPopup" tabindex="-1" role="dialog" aria-labelledby="Detail Popup" aria-hidden="true">
    <div class="modal-dialog modal-dialog-auto" role="document">
        <div class="modal-content">
            <div id="filter-header" class="modal-header text-light">
                <h5 class="modal-title"><strong id="popup_title"></strong></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span class="text-light" aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="table_html">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        ajaxUrl = "<?php echo base_url('reports/working_hours_reports/getAjaxData'); ?>";
        exportUrl = "<?php echo base_url('reports/working_hours_reports/exportData'); ?>";
        filterUrl = "<?php echo base_url('reports/working_hours_reports/get_filter_data'); ?>";
        clearFilterUrl = "<?php echo base_url('reports/working_hours_reports/clear_filter'); ?>";
        columns = <?php echo $list_config ?>;

        initializeDataTable('#working_hours_reports', ajaxUrl, exportUrl, columns, lengthMenu, pageLength);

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

    function openpopup_attendence(obj) {
        var iuserId = $(obj).data('id');
        var ajaxUrl = "<?= base_url('reports/working_hours_reports/get_attendence') ?>";
        $.ajax({
            url: ajaxUrl,
            dataType: 'JSON',
            data: {
                iUserId: iuserId
            },
            contentType: 'application/json',
            success: function(response) {
                if (response.status === 'success') {
                    $('#popup_title').html("Working Hours Details"); // Update modal content with the received HTML table
                    $('#table_html').html(response.table_html); // Update modal content with the received HTML table
                    $('#detailPopup').modal('show');
                    $('[data-toggle="tooltip"]').tooltip();
                } else {
                    setNotify('success', response.message);
                }
            },
            error: function(xhr, status, error) {
                console.error('Ajax request failed:', error);
                setNotify('error', 'Ajax request failed: ' + error);
            }
        });
    }
</script>