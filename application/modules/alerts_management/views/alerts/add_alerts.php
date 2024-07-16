<div class="row">
    <div class="col-lg-12 grid-margin stretch-card">
        <div class="card">
            <form id="add_update_form" name="add_update_form" method="POST" enctype="multipart/form-data">
                <div class="card-body">
                    <input type="hidden" name="iAlertId" id="iAlertId" value="<?= isset($data['iAlertId']) ? $this->general->encrypt($data['iAlertId']) : 0 ?>" />
                    <input type="hidden" name="iAddedBy" id="iAddedBy" value="<?= $this->session->userdata('iUserId') ?>" />
                    <input type="hidden" name="iUserId" id="iUserId" value="<?= $this->session->userdata('iUserId') ?>" />
                    <?php if ($this->session->userdata('vRoleCode') == 'main_contractor') { ?>
                        <input type="hidden" name="iAdminId" id="iAdminId" value="<?= $this->session->userdata('iUserId') ?>" />
                    <?php } else { ?>
                        <input type="hidden" name="iAdminId" id="iAdminId" value="<?= $this->session->userdata('iAddedBy') ?>" />
                    <?php } ?>


                    <div class="form-group">
                        <label for="iAlertTypeId" class="form-label">Alert Type<span style="color:red;">*</span></label>
                        <select name="iAlertTypeId" id="iAlertTypeId" class="form-control">
                            <option></option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="vJobsiteId" class="form-label">Select Job Site<span style="color:red;">*</span> </label>
                        <select name="vJobsiteId[]" id="vJobsiteId" class="form-control" multiple>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="tDescription" class="form-label">Description<span style="color:red;">*</span></label>
                        <textarea class="form-control" id="tDescription" name="tDescription" type="text"><?php echo isset($data['tDescription']) ? $data['tDescription'] : '' ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="eStatus" class="form-label">Status<span style="color:red;">*</span></label>
                        <select name="eStatus" id="eStatus" class="form-control">
                            <option value="high" <?php echo isset($data['eStatus']) ? is_selected($data['eStatus'], 'high') : '' ?>>High</option>
                            <option value="medium" <?php echo isset($data['eStatus']) ? is_selected($data['eStatus'], 'medium') : '' ?>>Medium</option>
                            <option value="low" <?php echo isset($data['eStatus']) ? is_selected($data['eStatus'], 'low') : '' ?>>Low</option>
                        </select>
                    </div>

                </div>
                <div class="card-footer">
                    <button class="btn add_btn btn-primary mr-2" type="submit"> <?= $btn_label ?> </button>
                    <a href="<?= base_url('alerts_management/alerts/') ?>"> <button class="btn btn-light" type="button">Cancel</button></a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        ajax_from_url = "<?= base_url('alerts_management/alerts/add_action') ?>";
        list_url = "<?= base_url('alerts_management/alerts/') ?>";

        alert_type_url = "<?= base_url('alerts_management/alerts/get_alert_type/') . (isset($data['iAlertTypeId']) ? $data['iAlertTypeId'] : '0') ?>";
        initializeLazySelect2("#iAlertTypeId", alert_type_url, 'Select Alert Type');


        jobsite_url = "<?= base_url('alerts_management/alerts/get_jobsite_data?id=') . (!empty($data['vJobsiteId']) ? $data['vJobsiteId'] : 0) ?>";
        initializeLazySelect2("#vJobsiteId", jobsite_url, 'Please select jobsite');

        $("#add_update_form").validate({
            rules: {
                iAlertTypeId: {
                    required: true,
                },
                'vJobsiteId[]': {
                    required: true,
                },
                tDescription: {
                    required: true,
                },

            },
            messages: {
                iAlertTypeId: {
                    required: "Please select alert type",
                },
                'vJobsiteId[]': {
                    required: "Please select JobSites",
                },
                tDescription: {
                    required: "Please select Alert text",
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
                tinyMCE.triggerSave(true, true);
                var formData = new FormData(form);

                $.ajax({
                    url: ajax_from_url,
                    type: 'POST',
                    data: formData,
                    dataType: 'JSON',
                    contentType: false,
                    processData: false,
                    success: function(response) {
                        if (response.status) {
                            setNotify('success', response.message);
                            setInterval(function() {
                                document.location.href = list_url;
                            }, 1000);
                        } else {
                            setNotify('error', response.message);
                        }
                    },
                    error: function(xhr, status, error) {
                        setNotify('error', 'Ajax request failed:' + error);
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