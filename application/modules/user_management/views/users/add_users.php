<form id="add_update_form" name="add_update_form" method="POST">
    <input type="hidden" name="iUserId" id="iUserId" value="<?= isset($data['iUserId']) ? $this->general->encrypt($data['iUserId']) : 0 ?>" />
    <input type="hidden" name="vPhoneCode" id="vPhoneCode" value="<?= isset($data['vPhoneCode']) ? $data['vPhoneCode'] : '+91' ?>" />
    <input type="hidden" name="iAddedBy" id="iAddedBy" value="<?= $this->session->userdata('iUserId') ?>" />
    <?php if ($this->session->userdata('vRoleCode') != 'main_contractor') { ?>
        <input type="hidden" name="iAdminId" id="iAdminId" value="<?= $this->session->userdata('iAddedBy') ?>" />
    <?php } else { ?>
        <input type="hidden" name="iAdminId" id="iAdminId" value="<?= $this->session->userdata('iUserId') ?>" />
    <?php } ?>

    <div class="form-group">
        <label for="iRoleId" class="form-label">User Role <span style="color:red;">*</span> </label>
        <select name="iRoleId" id="iRoleId" class="form-control">
            <option></option>
        </select>
    </div>

    <div class="form-group">
        <label for="vFullName" class="form-label">Full Name <span style="color:red;">*</span> </label>
        <input class=" form-control" id="vFullName" value="<?= isset($data['vFullName']) ? $data['vFullName'] : '' ?>" name="vFullName" type="text" autocomplete="false" />
    </div>

    <div class="form-group">
        <label for="vEmailId" class="form-label">Email <span id="email_req" style="color:red; display:none;">*</span> </label>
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
            <input class=" form-control" id="vPhoneNumber" value="<?= isset($data['vPhoneNumber']) ? $data['vPhoneNumber'] : '' ?>" name="vPhoneNumber" type="text" aria-label="Phone Number" aria-describedby="vPhoneNumberAddon" maxlength="10" onkeyup="return allowNumbers(this)" />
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

    <div class="form-group">
        <label for="iSubContractorId" class="form-label">Assign Sub Contractor<span style="color:red;">*</span></label>
        <select name="iSubContractorId" id="iSubContractorId" class="form-control">
            <option></option>
        </select>
    </div>

    <div class="form-group" id="jobsite_div">
        <label for="iJobsiteId" class="form-label">Jobsites</label>
        <select name="iJobsiteId[]" id="iJobsiteId" class="form-control" multiple="multiple" readonly>
        </select>
        <!-- <input type="hidden" name="iJobsiteId_input[]" id="iJobsiteId_input" /> -->

    </div>

    <!-- <div class="form-group">
        <label for="iTrackingDeviceId" class="form-label">Assign Device</label>
        <select name="iTrackingDeviceId" id="iTrackingDeviceId" class="form-control">
            <option></option>
        </select>
    </div> -->

    <div class="form-group row">
        <div class="col-lg-10">
            <label for="vAadharImage" class="form-label">Aadhaar Card</label>
            <input type="file" accept="image/png, image/gif, image/jpeg" class="form-control image_input" value="<?= isset($data['vAadharImage']) ? $data['vAadharImage'] : '' ?>" name="vAadharImage" id="vAadharImage">
        </div>
        <div class="col-lg-2 <?php echo !isset($data['vAadharImage']) ? 'd-none' : '' ?>" id="imagePreviewContainer">
            <img class="img-thumbnail form-image" id="imagePreview" src="<?php echo isset($data['vAadharImage']) ? get_image('aadhaar_card', $data['vAadharImage'], 'form') : '' ?>"></img>
        </div>
    </div>

    <div class="form-group">
        <label for="vAadharNumber" class="form-label">Aadhaar Card Number<span style="color:red;">*</span> </label>
        <?php
        $maskedAadhar = '';
        if (isset($data['vAadharNumber'])) {
            $aadharNumber = ($data['vAadharNumber'] == $this->general->encrypt($data['vAadharNumber'])) 
                    ? $data['vAadharNumber'] 
                    : $this->general->decrypt($data['vAadharNumber']);

            if (strlen($aadharNumber) === 12) {
                $maskedAadhar = substr(str_repeat('X', 8), 0, 4) . '-' . substr(str_repeat('X', 8), 4, 4) . '-' . substr($aadharNumber, -4);
            }
        }
        ?>
        <input class="form-control" id="vAadharNumber" value="<?= $maskedAadhar ?>" name="vAadharNumber" type="text" maxlength="19" onkeyup="return allowNumbers(this)" />
    </div>


    <div class="form-group">
        <label for="dtDateOfBirth" class="form-label">DOB<span style="color:red;">*</span></label>
        <input class=" form-control" id="dtDateOfBirth" value="<?= isset($data['dtDateOfBirth']) ? $data['dtDateOfBirth'] : '' ?>" name="dtDateOfBirth" type="date" />
    </div>

    <div class="form-group">
        <label for="eGender" class="form-label">Gender</label>
        <div class="form-check form-check-inline ml-2">
            <input class="form-check-input" type="radio" name="eGender" value="male" <?php echo (isset($data['eGender']) && $data['eGender'] == 'male') ? 'checked' : '' ?>>
            <label class="form-check-label" for="male">Male</label>
        </div>
        <div class="form-check form-check-inline ml-2">
            <input class="form-check-input" type="radio" name="eGender" value="female" <?php echo (isset($data['eGender']) && $data['eGender'] == 'female') ? 'checked' : '' ?>>
            <label class="form-check-label" for="female">Female</label>
        </div>
    </div>

    <div class="form-group">
        <label for="eBloodGroup" class="form-label">Blood Group</label>
        <select name="eBloodGroup" id="eBloodGroup" class="form-control">
            <option></option>
        </select>
    </div>

    <div class="form-group">
        <label for="iCountry" class="form-label">Country</label>
        <select name="iCountry" id="iCountry" class="form-control">
            <option></option>
        </select>
    </div>

    <div class="form-group">
        <label for="iState" class="form-label">State</label>
        <select name="iState" id="iState" class="form-control" disabled>
            <option></option>
        </select>
    </div>

    <div class="form-group">
        <label for="iCity" class="form-label">City</label>
        <select name="iCity" id="iCity" class="form-control" disabled>
            <option></option>
        </select>
    </div>

    <div class="form-group">
        <label for="tAddress" class="form-label">Address</label>
        <textarea class="form-control" id="tAddress" name="tAddress" type="text"><?php echo isset($data['tAddress']) ? $data['tAddress'] : '' ?></textarea>
    </div>

    <div class="form-group">
        <label for="eStatus" class="form-label">Status<span style="color:red;">*</span></label>
        <select name="eStatus" id="eStatus" class="form-control">
            <option value="active" <?php echo isset($data['eStatus']) ? is_selected($data['eStatus'], 'active') : '' ?>>Active</option>
            <option value="inactive" <?php echo isset($data['eStatus']) ? is_selected($data['eStatus'], 'inactive') : '' ?>>Inactive</option>
        </select>
    </div>

    <div class="card-footer">
        <button class="btn add_btn btn-primary" type="submit"> <?= $btn_label ?> </button>
        <a href="<?= base_url('user_management/users/') ?>"> <button class="btn btn-light" type="button">Cancel</button></a>
    </div>
</form>

<script>
    function maskAadhar(input) {
        // Remove any non-numeric characters
        var aadharNumber = input.value.replace(/\D/g, '');

        // If Aadhaar number is of correct length
        if (aadharNumber.length === 12) {
            // Mask Aadhaar number
            var maskedAadhar = aadharNumber.slice(0, 4) + '-' + aadharNumber.slice(4, 8) + '-' + aadharNumber.slice(8, 12);
            input.value = maskedAadhar;
        }
    }
    $(document).ready(function() {
        ajax_from_url = "<?= base_url('user_management/users/add_action') ?>";
        list_url = "<?= base_url('user_management/users/') ?>";
        contact_check_url = "<?= base_url('user_management/users/mobile_check/') . (isset($data['iUserId']) ? $this->general->encrypt($data['iUserId']) : 0); ?>";
        email_check_url = "<?php echo base_url('user_management/users/email_check/') . (isset($data['iUserId']) ? $this->general->encrypt($data['iUserId']) : 0); ?>";

        blood_Group_url = "<?php echo base_url('user_management/users/get_bloodGroup/') . (isset($data['eBloodGroup']) ? urlencode($data['eBloodGroup']) : '') ?>";
        initializeLazySelect2("#eBloodGroup", blood_Group_url, 'Please Select Blood Group');

        device_data_url = "<?= base_url('user_management/users/get_devicename/') . (isset($data['iTrackingDeviceId']) ? $data['iTrackingDeviceId'] : '0') ?>";
        initializeLazySelect2("#iTrackingDeviceId", device_data_url, 'Please Select Device');

        role_url = "<?php echo base_url('user_management/users/get_role_name/') . (isset($data['vRoleCode']) ? $data['vRoleCode'] : '') ?>";
        initializeLazySelect2("#iRoleId", role_url, 'Please Select User Role');

        sub_contractor_url = "<?= base_url('user_management/users/get_subcontractor/') . (isset($data['iSubContractorId']) ? $data['iSubContractorId'] : '0') ?>";
        initializeLazySelect2("#iSubContractorId", sub_contractor_url, "Please select the subcontractor");

        $("#iSubContractorId").change(function() {
            var selectedSubcontractor = $(this).val();
            jobsite_url = "<?= base_url('user_management/users/get_jobsite/') ?>" + selectedSubcontractor + "?jobsite_id=<?= isset($data['iJobsiteId']) ? $data['iJobsiteId'] : '0' ?>";
            if ($("#iJobsiteId").data('select2')) {
                $("#jobsite_div").html('<label for="iJobsiteId" class="form-label">Jobsites<span style="color:red;">*</span> </label><select name="iJobsiteId[]" id="iJobsiteId" class="form-control" multiple="multiple" readonly></select>');
            }
            initializeLazySelect2("#iJobsiteId", jobsite_url, "Please select the Jobsite");
            // $("#iJobsiteId_input").val($("#iJobsiteId").val());
        });


        $("#iRoleId").change(function() {
            var roleCode = $(this).val();
            if (roleCode == 'supervisor') {
                $('#email_req').show();
            } else {
                $('#email_req').hide();
            }
        });

        country_data_url = "<?php echo base_url('user_management/users/get_country/') . (isset($data['iCountry']) ? $data['iCountry'] : '0') ?>";
        initializeLazySelect2("#iCountry", country_data_url, 'Please Select Country');

        $('#iCountry').on("change", function(e) {
            var iCountry = $(this).val();
            state_data_url = "<?php echo base_url('user_management/users/get_state/') ?>" + iCountry + "/<?php echo (isset($data['iState']) ? $data['iState'] : '0') ?>";
            $('#iState').removeAttr("disabled");
            initializeLazySelect2("#iState", state_data_url, 'Please Select State');

        });

        $('#iState').on("change", function(e) {
            var iState = $(this).val();
            city_data_url = "<?php echo base_url('user_management/users/get_city/') ?>" + iState + "/<?php echo (isset($data['iCity']) ? $data['iCity'] : '0') ?>";
            $('#iCity').removeAttr("disabled");
            initializeLazySelect2("#iCity", city_data_url, 'Please Select City');
        });

        $(function() {
            var dtToday = new Date();
            var month = dtToday.getMonth() + 1;
            var day = dtToday.getDate();
            var year = dtToday.getFullYear();

            if (month < 10)
                month = '0' + month.toString();
            if (day < 10)
                day = '0' + day.toString();

            var maxDate = year + '-' + month + '-' + day;
            $('#dtDateOfBirth').attr('max', maxDate);
        });

        $.validator.addMethod("contact", function(value, element) {
            var contactPattern = /^\d{10}(-\d{4})?$/;
            return this.optional(element) || contactPattern.test(value);
        }, "Please enter a Phone Number.");

        $.validator.addMethod("ageCheck", function(value, element) {
            // Get the selected date of birth
            var dob = new Date($("#dtDateOfBirth").val());
            // Calculate the age
            var ageDiffMs = Date.now() - dob.getTime();
            var ageDate = new Date(ageDiffMs);
            var age = Math.abs(ageDate.getUTCFullYear() - 1970);
            // Check if age is greater than or equal to 18
            return age >= 18;
        }, "User must be above 18 years old.");

        $.validator.addMethod("strictEmail", function(value, element) {
            
            var strictEmailPattern = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
            return this.optional(element) || strictEmailPattern.test(value);
        }, "Please enter a valid email address.");

        var existingImage = "<?= isset($data['vAadharImage']) ? $data['vAadharImage'] : '' ?>";
        var validationRules = {
            vFullName: {
                required: true,
            },
            vEmailId: {
                required: function() {
                    var roleCode = $('#iRoleId').val();
                    if (roleCode == 'supervisor') {
                        return true;
                    }
                    return false;
                },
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
            vAadharImage: {
                required: false,
            },
            vAadharNumber: {
                required: true,
            },
            iRoleId: {
                required: true,
            },
            iSubContractorId: {
                required: true,
            },
            dtDateOfBirth: {
                required: true,
                ageCheck: true,
            },
        };

        if (existingImage !== '') {
            // If there's an existing image, remove validation for vAadharImage
            delete validationRules.vAadharImage;
        }


        $("#add_update_form").validate({
            rules: validationRules,
            messages: {
                vFullName: {
                    required: "Name is required",
                },
                vPhoneNumber: {
                    required: "Phone Number is required",
                    contact: "Please enter valid Phone Number",
                    remote: "Phone number already exists, please use a different one.",

                },
                vEmailId: {
                    required: "Email is required",
                    email: "Please enter a valid email",
                    remote: "Email already exists",
                    strictEmail: "Please enter a valid email",
                },
                vAadharImage: {
                    required: "Aadhaar image is required",
                },
                vAadharNumber: {
                    required: "Aadhaar Number is required",
                },
                iRoleId: {
                    required: "Please select User Role",
                },
                "iJobsiteId[]": {
                    required: "Please select Jobsite",
                },
                iSubContractorId: {
                    required: "Please select Sub Contractor",
                },
                dtDateOfBirth: {
                    required: 'DOB is required',
                    ageCheck: "User must be atleast 18 years old",
                },
            },
            ignore: [],
            errorPlacement: function(error, element) {
                if (element.is("select") && element.hasClass("select2-hidden-accessible")) {
                    error.insertAfter(element.next("span"));
                } else if (element.attr("name") === "vPhoneNumber") {
                    error.insertAfter(element.closest('.input-group'));
                } else if (element.hasClass("datetimepicker-input")) {
                    error.insertAfter(element.closest('.input-group'));
                } else {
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