<style>
    #trackingTab .nav-link {
        font-size: 14px !important;
    }
</style>
<div class="row">
    <div class="col-lg-3 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <form id="view_form">
                    <div class="row">
                        <div class="col-md-2" style="padding-right: 0px !important; padding-left: 0px !important;">
                            <label for="jobsite" class="form-label" style="margin-bottom: 0px;padding-top: 7px;">Jobsite</label>
                        </div>
                        <div class="col-md-9" style="padding-right: 0px !important; padding-left: 4px !important;">
                            <select name="jobsite" id="jobsite" class="form-control">
                                <option value=""></option>
                            </select>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card mt-2">
            <div class="card-body">
                <ul class="nav nav-tabs" id="trackingTab" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" id="all-tab" data-toggle="tab" href="#all" role="tab" aria-controls="all" aria-selected="true">All(<span id="all_user_count">0</span>)</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="active-tab" data-toggle="tab" href="#active" role="tab" aria-controls="active" aria-selected="false">Active(<span id="all_active_count">0</span>)</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="inactive-tab" data-toggle="tab" href="#inactive" role="tab" aria-controls="inactive" aria-selected="false">Inactive(<span id="all_inactive_count">0</span>)</a>
                    </li>
                </ul>
                <div class="tab-content mt-3" id="myTabContent">
                    <div class="tab-pane fade show active" id="all" role="tabpanel" aria-labelledby="all-tab">
                        <table class="table table-borderless">
                            <tbody id="all_user">
                                <tr>
                                    <td>No Worker/supervisor not found </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="tab-pane fade" id="active" role="tabpanel" aria-labelledby="active-tab">
                        <table class="table table-borderless">
                            <tbody id="active_user">
                                <tr>
                                    <td>No Active Worker/supervisor not found </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="tab-pane fade" id="inactive" role="tabpanel" aria-labelledby="inactive-tab">
                        <table class="table table-borderless">
                            <tbody id="inactive_user">
                                <tr>
                                    <td>No Inactive Worker/supervisor not found </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-9">
        <div id="map" style="height: 670px"></div>
    </div>
</div>

<script>
    var tJobAddress = '';
    var workers = [];

    function getJobsiteAddress(jobsite_id) {
        $.ajax({
            url: '<?= base_url('tracking_management/tracking/get_jobsite_address') ?>/',
            type: 'GET',
            dataType: 'json',
            data: {
                jobsite_id: jobsite_id
            },
            success: function(response) {
                if (response.status === 'success') {
                    tJobAddress = response.address;
                    workers = response.user;
                    initMap();
                } else {
                    console.error('Failed to fetch jobsite address');
                }
            },
            error: function(xhr, status, error) {
                console.error('Error fetching jobsite address:', error);
            }
        });
    }

    function get_users(jobsite_id) {
        $.ajax({
            url: "<?= base_url('tracking_management/tracking/get_users') ?>",
            type: 'POST',
            data: {
                jobsite_id: jobsite_id
            },
            dataType: 'JSON',
            success: function(response) {
                if (response.status == 'success') {
                    // setNotify("success", response.message);
                    $('#all_user').html(response.all_user);
                    $('#all_user_count').html(response.all_user_count);

                    $('#active_user').html(response.active_user);
                    $('#all_active_count').html(response.all_active_count);

                    $('#inactive_user').html(response.inactive_user);
                    $('#all_inactive_count').html(response.all_inactive_count);
                } else {
                    // setNotify("error", ' No data found ');
                    $('#all_user').html('<tr><td> No user found </td></tr>');
                    $('#all_user_count').html(0);

                    $('#active_user').html('<tr><td> No active user found </td></tr>');
                    $('#all_active_count').html(0);

                    $('#inactive_user').html('<tr><td> No inactive user found </td></tr>');
                    $('#all_inactive_count').html(0);
                }
            },
            error: function(xhr, status, error) {
                console.error(xhr.responseText);
                setNotify('error', error);
            },
        });
    }

    $(document).ready(function() {
        $('body').addClass("xp-toggle-menu");
        $(".tbl-menu-icon").click(function() {
            $(".tbl-menu-item").hide();
            var menu = $(this).parent().find(".tbl-menu-item");
            menu.show();
        });

        $(document).click(function(event) {
            if (!$(event.target).hasClass("tbl-menu-icon")) {
                $(".tbl-menu-item").hide();
            }
        });

        $(".tbl-menu-item").click(function(event) {
            event.stopPropagation();
        });

        jobsite_url = "<?= base_url('tracking_management/tracking/get_jobsite_data?id=') . (!empty($jobsite_id) ? $jobsite_id : 0) ?>";
        initializeLazySelect2("#jobsite", jobsite_url, 'Please select jobsite');

        $('#jobsite').on("change", function(e) {
            var jobsite_id = $(this).val();
            get_users(jobsite_id);
            getJobsiteAddress(jobsite_id);
        });

        setInterval(function() {
            var jobsite_id = $('#jobsite').val();
            if(jobsite_id != ''){
                getJobsiteAddressRefresh(jobsite_id);
                get_users(jobsite_id);
            }
        }, 1000);

        $(document).on("click", ".get_location", function(e) {
            // e.preventDefault();
            var jobsite_id = $('#jobsite').val();
            var user_id = $(this).data('userid');

            getJobsiteAddressRefresh(jobsite_id,user_id);
            setTimeout(function(){
                get_users(jobsite_id);
            },1000);
                
        });

        clearFilterUrl = "<?php echo base_url('tracking_management/tracking/clear_filter'); ?>";

        $(document).on("click", ".btn_session_clear", function(e) {
            e.preventDefault();
            $.ajax({
                url: clearFilterUrl,
                type: 'POST',
                dataType: 'JSON',
                success: function(response) {
                    var jobsite_id = $('#jobsite').val();
                    getJobsiteAddressRefresh(jobsite_id);
                    get_users(jobsite_id);
                },
                error: function(xhr, status, error) {
                    setNotify("error", 'Ajax request failed:' + error);
                },
                complete: function() {}
            });

        })


    });
</script>
<script src="<?= base_url('assets/js/map_track.js') ?>" type="text/javascript"></script>