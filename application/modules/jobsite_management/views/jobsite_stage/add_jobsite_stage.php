<div class="row">
    <div class="col-lg-12 grid-margin stretch-card">
        <div class="card">
            <form id="add_update_form" name="add_update_form" method="POST" enctype="multipart/form-data">
                <div class="card-body">
                    <input type="hidden" name="iJobStatusId" id="iJobStatusId" value="<?= isset($data['iJobStatusId']) ? $this->general->encrypt($data['iJobStatusId']) : 0 ?>" />
                    <?php if ($this->session->userdata('vRoleCode') == 'superadmin') { ?>
                        <input type="hidden" name="iAddedBy" id="iAddedBy" value="0" />
                    <?php } else { ?>
                        <input type="hidden" name="iAddedBy" id="iAddedBy" value="<?= $this->session->userdata('iUserId') ?>" />
                    <?php } ?>
                    <input type="hidden" name="iUserId" id="iUserId" value="<?= $this->session->userdata('iUserId') ?>" />
                    <?php if ($this->session->userdata('vRoleCode') == 'admin') { ?>
                        <input type="hidden" name="iAdminId" id="iAdminId" value="<?= $this->session->userdata('iAddedBy')?>" />
                    <?php }else{ ?>
                        <input type="hidden" name="iAdminId" id="iAdminId" value="<?= $this->session->userdata('iUserId')?>" />
                    <?php } ?>


                    <div class="form-group">
                        <label for="vJobName" class="form-label">Stage<span style="color:red;">*</span> </label>
                        <input class="form-control" id="vJobName" value="<?php echo isset($data['vJobName']) ? $data['vJobName'] : '' ?>" name="vJobName" type="text" />
                    </div>

                    <div class="form-group">
                        <label for="eStatus" class="form-label">Status<span style="color:red;">*</span></label>
                        <select name="eStatus" id="eStatus" class="form-control">
                            <option value="active" <?php echo isset($data['eStatus']) ? is_selected($data['eStatus'], 'active') : '' ?>>Active</option>
                            <option value="inactive" <?php echo isset($data['eStatus']) ? is_selected($data['eStatus'], 'inactive') : '' ?>>Inactive</option>
                        </select>
                    </div>

                </div>
                <div class="card-footer">
                    <button class="btn add_btn btn-primary mr-2" type="submit"> <?= $btn_label ?> </button>
                    <a href="<?= base_url('jobsite_management/jobsite_stage/') ?>"> <button class="btn btn-light" type="button">Cancel</button></a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        ajax_from_url = "<?= base_url('jobsite_management/jobsite_stage/add_action') ?>";
        list_url = "<?= base_url('jobsite_management/jobsite_stage/') ?>";
        jobsite_stage_check_url = "<?= base_url('jobsite_management/jobsite_stage/jobsiteStage_check/') . (isset($data['iJobStatusId']) ? $this->general->encrypt($data['iJobStatusId']) : 0); ?>";

        $("#add_update_form").validate({
            rules: {
                vJobName: {
                    required: true,
                    remote: {
                        url: jobsite_stage_check_url,
                        type: "post",
                        data: {
                            type_name: function() {
                                return $("#vJobName").val();
                            }
                        }
                    }
                },
            },
            messages: {
                vJobName: {
                    required: "Jobsite stage is required",
                    remote: "Jobsite Stage already exists, please use a different one"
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