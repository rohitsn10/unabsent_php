<div class="row">
    <div class="col-lg-12 grid-margin stretch-card">
        <div class="card">
            <form id="view_form" name="view_form" method="POST">
                <div class="card-body">
                    <input type="hidden" name="iJobsiteId" id="iJobsiteId" value="<?= isset($data['iJobsiteId']) ? $this->general->encrypt($data['iJobsiteId']) : 0 ?>" />
                    <input type="hidden" name="tJobAddress" id="tJobAddress" value='<?= isset($data["tJobAddress"]) ? $data["tJobAddress"] : "" ?>' />
                    <input type="hidden" name="vPhoneCode" id="vPhoneCode" value="<?= isset($data['vPhoneCode']) ? $data['vPhoneCode'] : '+91' ?>" />

                    <?php if ($this->session->userdata('vRoleCode') == 'sub_contractor') { ?>
                        <input type="hidden" name="iAdminId" id="iAdminId" value="<?= $this->session->userdata('iUserId') ?>" />
                        <input type="hidden" name="iAddedBy" id="iAddedBy" value="<?= $this->session->userdata('iUserId') ?>" />
                    <?php } ?>

                    <table class="table table-borderless">
                        <tbody>
                            <tr>
                                <td>Jobsite Name :</td>
                                <td><strong><?= isset($data['vJobSiteName']) ? ucfirst($data['vJobSiteName']) : '-' ?> </td>
                            </tr>
                            <tr>
                                <td>Jobsite Address :</td>
                                <td>
                                    <div id="map" style="width: 250px; height:250px;"></div>
                                </td>
                            </tr>
                            <tr>
                                <td>Jobsite Contact Number :</td>
                                <td><strong><?= isset($data['vContact']) ? formatPhoneNumber($data['vContact']) : '-' ?></td>
                            </tr>
                            <tr>
                                <td>Subcontractor :</td>
                                <td><strong><?= isset($data['sub_contractor']) ? ucfirst($data['sub_contractor']) : '-' ?></td>
                            </tr>
                            <tr>
                                <td>Jobsite Code :</td>
                                <td><strong><?= isset($data['vJobsiteCode']) ? ucfirst($data['vJobsiteCode']) : '-' ?></td>
                            </tr>
                            <tr>
                                <td>Jobsite Stage :</td>
                                <td><strong> <?= isset($data['vJobName']) ? ucfirst($data['vJobName']) : '-' ?> </td>
                            </tr>
                            <tr>
                                <td>Jobsite Status :</td>
                                <td><strong> <?= isset($data['eStatus']) ? ucfirst($data['eStatus']) : '-' ?> </td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="card-footer">
                        <a href="<?= base_url('jobsite_management/jobsite/') ?>" class="btn btn-primary">Cancel</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
    var tJobAddress = $('#tJobAddress').val();
    $(document).ready(function() {
        $("#info_supervisor").tooltip({
            show: null,
            position: {
                my: "left top",
                at: "left bottom"
            },
            open: function(event, ui) {
                ui.tooltip.animate({
                    top: ui.tooltip.position().top + 10
                }, "fast");
            }
        });

        ajax_from_url = "<?= base_url('jobsite_management/jobsite/update') ?>";
        list_url = "<?= base_url('jobsite_management/jobsite/') ?>";

        var selectedSubcontractor = '<?= isset($data['vSubContractor']) ? $data['vSubContractor'] : '0' ?>';
        supervisior_url = "<?= base_url('jobsite_management/jobsite/get_superwiser?id=') ?>" + selectedSubcontractor + "&supervisor_id=<?= isset($data['vSupervisor']) ? $data['vSupervisor'] : '0' ?>";
        initializeLazySelect2("#vSupervisor", supervisior_url, "Please select the supervisor");

        // var selectedSupervisior = "<?= isset($data['vSupervisor']) ? $data['vSupervisor'] : '0' ?>";
        // get_workers(selectedSupervisior);

        // $("#vSupervisor").off('change');
        // $("#vSupervisor").on('change', function() {
        //     var selectedSupervisior = $(this).val();
        //     get_workers(selectedSupervisior);
        // });

        $("#view_form").validate({
            rules: {
                "vSupervisor[]": {
                    required: true,
                },
                "vWorker[]": {
                    required: true
                },
            },
            messages: {
                "vSupervisor[]": {
                    required: "Supervisor is required",
                },
                "vWorker[]": {
                    required: "Worker is required",
                },
            },
            ignore: [],
            errorPlacement: function(error, element) {
                if (element.is("select") && element.hasClass("select2-hidden-accessible")) {
                    // If it's a select2 element, place the error message after the next span element
                    error.insertAfter(element.next("span"));
                } else if (element.attr("name") === "vPhoneNumber") {
                    // If it's a file input, place the error message after the closest '.input-group'
                    error.insertAfter(element.closest('.input-group'));
                } else if (element.hasClass("datetimepicker-input")) {
                    // If it's a datetimepicker input, place the error message after the closest '.input-group'
                    error.insertAfter(element.closest('.input-group'));
                } else {
                    // For other elements, place the error message after the element
                    error.insertAfter(element);
                }

            },
            submitHandler: function(form, event) {
                event.preventDefault();
                $(".loader-wrapper").show();
                $('.add_btn').attr('disabled', true);
                var formData = new FormData(form);

                $.ajax({
                    url: ajax_from_url,
                    type: 'POST',
                    data: formData,
                    dataType: 'JSON',
                    contentType: false,
                    processData: false,
                    success: function(response) {
                        if (response.status == 'success') {
                            setNotify("success", response.message);
                            setInterval(function() {
                                document.location.href = list_url;
                            }, 1000);
                        } else {
                            setNotify("error", response.message);
                        }
                    },
                    error: function(xhr, status, error) {
                        setNotify('error', error);
                    },
                    complete: function() {
                        $(".loader-wrapper").hide();
                        $('.add_btn').attr('disabled', false);
                    }
                });
            }
        });
    });

    function get_workers(selectedSupervisior) {
        worker_url = "<?= base_url('jobsite_management/jobsite/get_worker?id=') ?>" + selectedSupervisior + "&worker_id=<?= isset($data['vWorker']) ? $data['vWorker'] : '0' ?>";
        $(".loader-wrapper").show();

        $.ajax({
            url: worker_url,
            dataType: 'json',
            success: function(res) {

                if (res.status == 'success') {
                    // Initialize Select2 for the worker dropdown
                    $("#vWorker").select2({
                        data: res.data,
                        placeholder: 'Please select the worker',
                        allowClear: true,
                        multiple: true,
                    });
                } else {
                    $("#vWorker").val(null).trigger('change');
                }

            },
            error: function(xhr, status, error) {
                console.error('Error fetching worker data:', error);
            },
            complete: function() {
                $(".loader-wrapper").hide();
            }
        });
    }
</script>
<script src="<?= base_url('assets/js/map_draw.js') ?>" type="text/javascript"></script>