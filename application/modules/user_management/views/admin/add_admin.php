<form id="add_update_form" name="add_update_form" method="POST">
    <input type="hidden" name="iUserId" id="iUserId" value="<?= isset($data['iUserId']) ? $this->general->encrypt($data['iUserId']) : 0 ?>" />
    <input type="hidden" name="iAddedBy" id="iAddedBy" value="<?= $this->session->userdata('iUserId') ?>" />
    <input type="hidden" name="iAdminId" id="iAdminId" value="<?= $this->session->userdata('iUserId') ?>" />
    <input type="hidden" name="vPhoneCode" id="vPhoneCode" value="<?= isset($data['vPhoneCode']) ? $data['vPhoneCode'] : '+91' ?>" />
    <input type="hidden" name="iRoleId" id="iRoleId" value="<?= isset($data['iRoleId']) ? $this->general->get_role_code($data['iRoleId']) : 'admin' ?>" />


    <div class="form-group">
        <label for="vFullName" class="form-label">Full Name <span style="color:red;">*</span> </label>
        <input class=" form-control" id="vFullName" value="<?= isset($data['vFullName']) ? $data['vFullName'] : '' ?>" name="vFullName" type="text" autocomplete="false" />
    </div>

    <div class="form-group">
        <label for="vEmailId" class="form-label">Email <span style="color:red;">*</span> </label>
        <?php if (isset($data['vEmailId'])) { ?>
            <input type="email" disabled="true" name="vEmailId" id="vEmailId" class="form-control" value="<?= isset($data['vEmailId']) ? $data['vEmailId'] : '' ?>" />
            <input type="hidden" name="vEmailId" id="vEmailId" value="<?= isset($data['vEmailId']) ? $data['vEmailId'] : '' ?>" />

        <?php } else { ?>
            <input type="email" name="vEmailId" id="vEmailId" class="form-control" value="<?= isset($data['vEmailId']) ? $data['vEmailId'] : '' ?>" autocomplete="false" />
        <?php } ?>
    </div>

    <div class="form-group">
        <label for="vPhoneNumber" class="form-label">Phone Number<span style="color:red;">*</span> </label>
        <div class="input-group">
            <div class="input-group-prepend">
                <span class="input-group-text" id="vPhoneNumberAddon">+91</span>
            </div>
            <input class="form-control phone-validation" id="vPhoneNumber" value="<?= isset($data['vPhoneNumber']) ? $data['vPhoneNumber'] : '' ?>" name="vPhoneNumber" type="text" aria-label="Phone Number" aria-describedby="vPhoneNumberAddon" maxlength="10" onkeyup="return allowNumbers(this)" />
        </div>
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
        <a href="<?= base_url('user_management/admin/') ?>"> <button class="btn btn-light" type="button">Cancel</button></a>
    </div>
</form>


<script>
    $(document).ready(function() {
        list_url = "<?= base_url('user_management/admin/') ?>";

        email_check_url = "<?= base_url('user_management/admin/email_check/') . (isset($data['iUserId']) ? $this->general->encrypt($data['iUserId']) : 0); ?>";
        contact_check_url = "<?= base_url('user_management/admin/mobile_check/') . (isset($data['iUserId']) ? $this->general->encrypt($data['iUserId']) : 0); ?>";
        ajax_from_url = "<?= base_url('user_management/admin/add_action') ?>";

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
                iRoleId: {
                    required: true,
                },
                vEmailId: {
                    required: true,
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
                vProfileImage: {
                    required: false,
                },
                vPhoneNumber: {
                    required: true,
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
                    required: "Name is required",
                },
                vPhoneNumber: {
                    required: "Please enter the phone number",
                    contact: "Please enter valid phone number",
                    remote: "Phone number already exists, please use a different one.",

                },
                vEmailId: {
                    required: "Please enter email address",
                    email: 'Inavlid email format',
                    remote: "Email already exists",
                    strictEmail: "Please enter a valid email",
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