<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header">
                <a href="<?php echo base_url('alerts_management/alerts/add'); ?>">
                    <button type="button" class="btn btn-primary module_add_btn">Add</button>
                </a>
            </div>
            <div class="card-body">
                <table id="alerts_list" class="table datatable table-bordered dt-responsive align-middle" style="width:100%">
                    <thead>
                        <tr>
                            <th>Sr.No.</th>
                            <th>User Name (Role)</th>
                            <th>Alert Type</th>
                            <th>Job sites</th>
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


<div class="modal fade" id="alertPopUp" tabindex="-1" role="dialog" aria-labelledby="alertDetail" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-dark"><strong>Description</strong></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="row mb-3">
                    <label id="tDescription" class="px-3"></label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- To display jobsites in popup -->
<div class="modal fade" id="jobsitePopUp" tabindex="-1" role="dialog" aria-labelledby="jobsiteDetail" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-dark" id="jobsitedata"><strong>Jobsite Details</strong></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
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
        ajaxUrl = "<?php echo base_url('alerts_management/alerts/getAjaxData'); ?>";
        exportUrl = "<?php echo base_url('alerts_management/alerts/exportData'); ?>";
        columns = <?php echo $list_config ?>;
        initializeDataTable('#alerts_list', ajaxUrl, exportUrl, columns, lengthMenu, pageLength);

    });

    function openpopup(obj) {
        var alertsId = $(obj).data('id');
        var ajaxUrl = "<?= base_url('alerts_management/alerts/getalertpopup') ?>";
        $.ajax({
            url: ajaxUrl,
            dataType: 'JSON',
            data: {
                iAlertId: alertsId
            },
            contentType: 'application/json',
            success: function(response) {
                if (response.status === 'success') {
                    data = response.data;
                    $('#tDescription').html(data.tDescription);
                    $('#alertPopUp').modal('show');
                } else {
                    // Handle failure case
                }
            },
            error: function(xhr, status, error) {
                console.error('Ajax request failed:', error);
                setNotify('error', 'Ajax request failed: ' + error);
            }
        });
    }

    function openpopup_jobsite(obj) {
        var alertsId = $(obj).data('id');
        var ajaxUrl = "<?= base_url('alerts_management/alerts/get_alert_jobsite') ?>";
        $.ajax({
            url: ajaxUrl,
            dataType: 'JSON',
            data: {
                iAlertId: alertsId
            },
            contentType: 'application/json',
            success: function(response) {
                if (response.status === 'success') {
                    $('#table_html').html(response.table_html); // Update modal content with the received HTML table
                    $('#jobsitePopUp').modal('show');
                } else {
                    // Handle failure case
                }
            },
            error: function(xhr, status, error) {
                console.error('Ajax request failed:', error);
                setNotify('error', 'Ajax request failed: ' + error);
            }
        });
    }
</script>