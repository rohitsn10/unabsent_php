<div class="row">
    <div class="col-lg-12 grid-margin stretch-card">
        <div class="card">
            <form id="add_update_form" name="add_update_form" method="POST">
                <div class="card-body">
                    <input type="hidden" name="iJobsiteId" id="iJobsiteId" value="<?= isset($data['iJobsiteId']) ? $this->general->encrypt($data['iJobsiteId']) : 0 ?>" />
                    <input type="hidden" name="vPhoneCode" id="vPhoneCode" value="<?= isset($data['vPhoneCode']) ? $data['vPhoneCode'] : '+91' ?>" />
                    <?php if ($this->session->userdata('vRoleCode') == 'main_contractor') { ?>
                        <input type="hidden" name="iAdminId" id="iAdminId" value="<?= $this->session->userdata('iUserId') ?>" />
                        <input type="hidden" name="iAddedBy" id="iAddedBy" value="<?= $this->session->userdata('iUserId') ?>" />
                    <?php } elseif ($this->session->userdata('vRoleCode') == 'admin') { ?>
                        <input type="hidden" name="iAdminId" id="iAdminId" value="<?= $this->session->userdata('iAddedBy') ?>" />
                        <input type="hidden" name="iAddedBy" id="iAddedBy" value="<?= $this->session->userdata('iUserId') ?>" />
                    <?php } ?>


                    <input type="hidden" name="vSupervisorData" id="vSupervisorData" value="" />
                    <input type="hidden" name="vWorkerData" id="vWorkerData" value="" />

                    <div class="form-group">
                        <label for="iLocationId" class="form-label">Select Location<span style="color:red;">*</span> </label>
                        <select name="iLocationId" id="iLocationId" class="form-control">
                            <option></option>
                        </select>
                    </div>


                    <div class="form-group">
                        <label for="vJobSiteName" class="form-label">Jobsite Name <span style="color:red;">*</span> </label>
                        <input class=" form-control" id="vJobSiteName" value="<?= isset($data['vJobSiteName']) ? $data['vJobSiteName'] : '' ?>" name="vJobSiteName" type="text" autocomplete="false" />
                    </div>

                    <div class="form-group">
                        <div class="row">
                            <div class="col-md-3">
                                <label for="tJobAddress" class="form-label">Jobsite Address <span style="color:red;">*</span></label><br>
                                <input type="hidden" name="tJobAddress" id="tJobAddress" value='<?= isset($data["tJobAddress"]) ? $data["tJobAddress"] : "" ?>' />
                            </div>
                            <div class="col-md-3">
                                <button class="btn btn-primary" type="button" id="tJobAddress" onclick="openpopup()">Select Location</button>
                            </div>
                            <div class="col-md-6">
                                <div id="map" style="width: 250px; height:250px; display:none"></div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="vContact" class="form-label">Jobsite Contact Number</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text" id="vPhoneNumberAddon">+91</span>
                            </div>
                            <input class=" form-control" id="vContact" value="<?= isset($data['vContact']) ? $data['vContact'] : '' ?>" name="vContact" type="text" aria-label="Phone Number" aria-describedby="vPhoneNumberAddon" maxlength="10" onkeyup="return allowNumbers(this)" />
                        </div>
                    </div>


                    <div class="form-group">
                        <label for="vSubContractor" class="form-label">Select Subcontractor<span style="color:red;">*</span> </label>
                        <select name="vSubContractor[]" id="vSubContractor" class="form-control" multiple="multiple">
                        </select>
                    </div>

                    <div class="form-group" id="vSupervisor_div">
                        <label for="vSupervisor" class="form-label">Select Supervisor </label>
                        <select name="vSupervisor[]" id="vSupervisor" class="form-control" multiple="multiple" disabled> </select>
                    </div>

                    <div class="form-group" id="vWorker_div">
                        <label for="vWorker" class="form-label">Select Worker </label>
                        <select name="vWorker[]" id="vWorker" class="form-control" multiple="multiple" disabled>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="vJobsiteCode" class="form-label">Jobsite Code<span style="color:red;">*</span> </label>
                        <input class=" form-control" id="vJobsiteCode" value="<?= isset($data['vJobsiteCode']) ? $data['vJobsiteCode'] : '' ?>" name="vJobsiteCode" type="text" autocomplete="false" />
                    </div>

                    <div class="form-group">
                        <label for="iJobStatusId" class="form-label">Jobsite Stage<span style="color:red;">*</span> </label>
                        <select name="iJobStatusId" id="iJobStatusId" class="form-control">
                            <option></option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="eStatus" class="form-label">Status<span style="color:red;">*</span></label>
                        <select name="eStatus" id="eStatus" class="form-control">
                            <option value="active" <?php echo isset($data['eStatus']) ? is_selected($data['eStatus'], 'active') : '' ?>>Active</option>
                            <option value="onhold" <?php echo isset($data['eStatus']) ? is_selected($data['eStatus'], 'onhold') : '' ?>>On Hold</option>
                            <option value="cancelled" <?php echo isset($data['eStatus']) ? is_selected($data['eStatus'], 'cancelled') : '' ?>>Cancelled</option>
                            <option value="completed" <?php echo isset($data['eStatus']) ? is_selected($data['eStatus'], 'completed') : '' ?>>Completed</option>
                        </select>
                    </div>
                </div>

                <div class="card-footer">
                    <button class="btn add_btn btn-primary" type="submit"> <?= $btn_label ?> </button>
                    <a href="<?= base_url('jobsite_management/jobsite/') ?>"> <button class="btn btn-light" type="button">Cancel</button></a>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="jobsiteaddress" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl " role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><strong>Select Jobsite Area</strong></h5>
            </div>
            <div class="modal-body modal-body-map" id="main-map">
            </div>
            <div class="modal-footer">
                <div class="container">
                    <div class="row justify-content-center">
                        <div class="col-auto">
                            <button id="save_map" type="button" class="btn btn-primary">Save</button>
                        </div>
                        <div class="col-auto">
                            <button id="reset_map" type="button" class="btn btn-secondary">Reset</button>
                        </div>
                        <div class="col-auto">
                            <button id="close" type="button" class="btn btn-danger" data-dismiss="modal">Close</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function openpopup() {
        // Check if geolocation is supported
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                function(position) { // Success callback
                    // If location is obtained, open the modal
                    $('#jobsiteaddress').modal('show');
                },
                function(error) { // Failure callback
                    // Handle the error, e.g., permission denied, etc.
                    alert("Please grant location permission to add jobsite location.");
                }
            );
        } else {
            // Browser does not support geolocation
            alert("Sorry, your browser does not support geolocation services.");
        }
    }

    var tJobAddress = $('#tJobAddress').val();

    $(document).ready(function() {
        ajax_from_url = "<?= base_url('jobsite_management/jobsite/add_action') ?>";
        list_url = "<?= base_url('jobsite_management/jobsite/') ?>";
        jobsite_code_check_url = "<?= base_url('jobsite_management/jobsite/jobsiteCode_check/') . (isset($data['iJobsiteId']) ? $this->general->encrypt($data['iJobsiteId']) : 0); ?>";

        location_url = "<?= base_url('jobsite_management/jobsite/getlocation/') . (isset($data['iLocationId']) ? $data['iLocationId'] : '0') ?>";
        initializeLazySelect2("#iLocationId", location_url, "Please select the location");

        sub_contractor_url = "<?= base_url('jobsite_management/jobsite/get_subcontractor?subcontractor_id=') . (isset($data['vSubContractor']) ? $data['vSubContractor'] : '0') ?>";
        initializeLazySelect2("#vSubContractor", sub_contractor_url, "Please select the subcontractor");

        $("#vSubContractor").change(function() {
            var selectedSubcontractor = $(this).val();

            supervisor_url = "<?= base_url('jobsite_management/jobsite/get_supervisor?supervisor_id=') . (isset($data['vSupervisor']) ? $data['vSupervisor'] : '0') ?>&subcontractor_id=" + selectedSubcontractor;
            $('#vSupervisor_div').html('<label for="vSupervisor" class="form-label">Select Supervisor </label> <select name="vSupervisor[]" id="vSupervisor" class="form-control" multiple="multiple"  disabled> </select>');
            initializeLazySelect2("#vSupervisor", supervisor_url, "Please select the supervisor");

            worker_url = "<?= base_url('jobsite_management/jobsite/get_worker?worker_id=') . (isset($data['vWorker']) ? $data['vWorker'] : '0') ?>&subcontractor_id=" + selectedSubcontractor;
            $('#vWorker_div').html('<label for="vWorker" class="form-label">Select Worker </label> <select name="vWorker[]" id="vWorker" class="form-control" multiple="multiple" disabled> </select>');
            initializeLazySelect2("#vWorker", worker_url, "Please select the worker");
        });

        jobstatus_url = "<?= base_url('jobsite_management/jobsite/getjobstatus/') . (isset($data['iJobStatusId']) ? $data['iJobStatusId'] : '0') ?>";
        initializeLazySelect2("#iJobStatusId", jobstatus_url, "Please select stage");

        $.validator.addMethod("contact", function(value, element) {
            var contactPattern = /^\d{10}(-\d{4})?$/;
            return this.optional(element) || contactPattern.test(value);
        }, "Please enter a Phone Number.");

        $("#add_update_form").validate({
            rules: {
                iLocationId: {
                    required: true,
                },
                vJobSiteName: {
                    required: true,
                },
                tJobAddress: {
                    required: true,
                },
                vContact: {
                    required: false,
                    contact: true,
                },
                "vSubContractor[]": {
                    required: true,
                },
                iJobStatusId: {
                    required: true,
                },
                vJobsiteCode: {
                    required: true,
                    remote: {
                        url: jobsite_code_check_url,
                        type: "post",
                        data: {
                            type_name: function() {
                                return $("#vJobsiteCode").val();
                            }
                        }
                    }
                },
            },
            messages: {
                iLocationId: {
                    required: "Please select the location",
                },
                vJobSiteName: {
                    required: "Jobsite name is required",
                },
                tJobAddress: {
                    required: "Jobsite address is required",
                },
                vContact: {
                    contact: "Please enter valid Phone Number",
                },
                "vSubContractor[]": {
                    required: "Please select subcontractor"
                },
                iJobStatusId: {
                    required: "Please select stage status",
                },
                vJobsiteCode: {
                    required: "Jobsite code is  required",
                    remote: "Jobsite Code already exists, please use a different one"

                },
            },
            ignore: [],
            errorPlacement: function(error, element) {
                if (element.is("select") && element.hasClass("select2-hidden-accessible")) {
                    // If it's a select2 element, place the error message after the next span element
                    error.insertAfter(element.next("span"));
                } else if (element.attr("type") === "file") {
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

                var selectedSupervisors = $('#vSupervisor').val();
                // Set the captured values into the hidden input field vSupervisorData
                $('#vSupervisorData').val(selectedSupervisors.join(','));

                var selectedWorker = $('#vWorker').val();
                // Set the captured values into the hidden input field vWorkerData
                $('#vWorkerData').val(selectedWorker.join(','));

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

            },
        });
    });
</script>
<script src="<?= base_url('assets/js/map_draw.js') ?>" type="text/javascript"></script>