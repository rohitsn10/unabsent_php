<form id="add_update_form" name="add_update_form" method="POST">
    <input type="hidden" name="iUserId" id="iUserId" value="<?= isset($data['iUserId']) ? $this->general->encrypt($data['iUserId']) : 0 ?>" />
    <input type="hidden" name="iAddedBy" id="iAddedBy" value="<?= $this->session->userdata('iUserId') ?>" />
    <?php if ($this->session->userdata('vRoleCode') == 'admin') { ?>
        <input type="hidden" name="iAdminId" id="iAdminId" value="<?= $this->session->userdata('iAddedBy') ?>" />
    <?php } else { ?>
        <input type="hidden" name="iAdminId" id="iAdminId" value="<?= $this->session->userdata('iUserId') ?>" />
    <?php } ?>
    <input type="hidden" name="vPhoneCode" id="vPhoneCode" value="<?= isset($data['vPhoneCode']) ? $data['vPhoneCode'] : '+91' ?>" />
    <input type="hidden" name="iRoleId" id="iRoleId" value="<?= isset($data['iRoleId']) ? $this->general->get_role_code($data['iRoleId']) : 'sub_contractor' ?>" />

    <div class="form-group">
        <label for="vVendorName" class="form-label">Vendor Name<span style="color:red;">*</span> </label>
        <input class=" form-control" id="vVendorName" value="<?= isset($data['vVendorName']) ? $data['vVendorName'] : '' ?>" name="vVendorName" type="text" autocomplete="false" />
    </div>

    <div class="form-group">
        <label for="vFullName" class="form-label">Contact Person Name <span style="color:red;">*</span> </label>
        <input class=" form-control" id="vFullName" value="<?= isset($data['vFullName']) ? $data['vFullName'] : '' ?>" name="vFullName" type="text" autocomplete="false" />
    </div>

    <div class="form-group">
        <label for="vEmailId" class="form-label">Email</label>
        <?php if (isset($data['vEmailId'])) { ?>
            <input type="email" disabled="true" name="vEmailId" id="vEmailId" class="form-control" value="<?= isset($data['vEmailId']) ? $data['vEmailId'] : '' ?>" />
            <input type="hidden" name="vEmailId" id="vEmailId" value="<?= isset($data['vEmailId']) ? $data['vEmailId'] : '' ?>" />

        <?php } else { ?>
            <input type="email" name="vEmailId" id="vEmailId" class="form-control" value="<?= isset($data['vEmailId']) ? $data['vEmailId'] : '' ?>" autocomplete="false" />
        <?php } ?>
    </div>

    <div class="form-group">
        <label for="vPhoneNumber" class="form-label">Phone Number</label>
        <div class="input-group">
            <div class="input-group-prepend">
                <span class="input-group-text" id="vPhoneNumberAddon">+91</span>
            </div>
            <input class="form-control phone-validation" id="vPhoneNumber" value="<?= isset($data['vPhoneNumber']) ? $data['vPhoneNumber'] : '' ?>" name="vPhoneNumber" type="text" maxlength="10" onkeyup="return allowNumbers(this)" aria-label="Phone Number" aria-describedby="vPhoneNumberAddon" />
        </div>
    </div>

    <div class="form-group">
        <label for="vJobsiteId" class="form-label">Select Jobsite </label>
        <select name="vJobsiteId[]" id="vJobsiteId" class="form-control" multiple="multiple">
        </select>
    </div>

    <div class="form-group row">
        <div class="col-lg-10">
            <label for="vProfileImage" class="form-label">Profile Image </label>
            <input type="file" accept="image/png, image/gif, image/jpeg" class="form-control image_input" value="<?= isset($data['vProfileImage']) ? $data['vProfileImage'] : '' ?>" name="vProfileImage" id="vProfileImage">
        </div>
        <div class="col-lg-2 <?php echo !isset($data['vProfileImage']) ? 'd-none' : '' ?>" id="imagePreviewContainer">
            <img class="img-thumbnail form-image" id="imagePreview" src="<?php echo isset($data['vProfileImage']) ? get_image('users', $data['vProfileImage'], 'form') : '' ?>"></img>
        </div>
    </div>


    <div class="card-footer">
        <button class="btn add_btn btn-primary" type="submit"> <?= $btn_label ?> </button>
        <a href="<?= base_url('contractors_management/sub_contractors/') ?>"> <button class="btn btn-light" type="button">Cancel</button></a>
    </div>
</form>

<script>
    $(document).ready(function() {
        list_url = "<?= base_url('contractors_management/sub_contractors/') ?>";

        email_check_url = "<?= base_url('contractors_management/sub_contractors/email_check/') . (isset($data['iUserId']) ? $this->general->encrypt($data['iUserId']) : 0); ?>";
        vendor_name_url = "<?= base_url('contractors_management/sub_contractors/vendor_name_check/') . (isset($data['iUserId']) ? $this->general->encrypt($data['iUserId']) : 0); ?>";
        contact_check_url = "<?= base_url('contractors_management/sub_contractors/mobile_check/') . (isset($data['iUserId']) ? $this->general->encrypt($data['iUserId']) : 0); ?>";
        ajax_from_url = "<?= base_url('contractors_management/sub_contractors/add_action') ?>";

        jobsite_url = "<?= base_url('contractors_management/sub_contractors/get_jobsite?jobsite_id=') . (isset($data['iJobsiteId']) ? $data['iJobsiteId'] : '0') ?>";
        initializeLazySelect2("#vJobsiteId", jobsite_url, "Please select the jobsite");

        $.validator.addMethod("contact", function(value, element) {
            var contactPattern = /^\d{10}(-\d{4})?$/;
            return this.optional(element) || contactPattern.test(value);
        }, "Please enter a Phone Number.");

        $.validator.addMethod("strictEmail", function(value, element) {
            
            var strictEmailPattern = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
            return this.optional(element) || strictEmailPattern.test(value);
        }, "Please enter a valid email address.");

        $("#add_update_form").validate({
            rules: {
                vFullName: {
                    required: true,
                },
                vVendorName: {
                    required: true,
                    remote: {
                        url: vendor_name_url,
                        type: "post",
                        data: {
                            type_name: function() {
                                return $("#vVendorName").val();
                            }
                        }
                    }
                },
                iRoleId: {
                    required: true,
                },
                vProfileImage: {
                    required: false,
                },
                vEmailId: {
                    required: false,
                    email: true,
                    strictEmail: true,
                    remote: {
                        url: email_check_url,
                        type: "post",
                        data: {
                            type_name: function() {
                                return $("#vEmailId").val();
                            }
                        }
                    }
                },
                vPhoneNumber: {
                    required: false,
                    contact: true,
                    remote: {
                        url: contact_check_url,
                        type: "post",
                        data: {
                            type_name: function() {
                                return $("#vPhoneNumber").val();
                            }
                        }
                    }
                },
            },
            messages: {
                vFullName: {
                    required: "Contact person name is required",
                },
                vVendorName: {
                    required: "Vendor Name is required",
                    remote: "Vendor name already exists"
                },
                vPhoneNumber: {
                    // required: "Please enter the phone number",
                    contact: "Please enter valid phone number",
                    remote: "Phone number already exists, please use a different one.",

                },
                vEmailId: {
                    // required: "Please enter email address",
                    email: 'Inavlid email format',
                    strictEmail: "Inavlid email format",
                    remote: "Email already exists",
                },
                iRoleId: {
                    required: "Role is required",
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
                } else if (element.hasClass("phone-validation")) {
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

            },
        });
    });
</script>