<div class="row">
    <div class="col-lg-12 grid-margin stretch-card">
        <div class="card">
            <form id="add_update_form" name="add_update_form" method="POST" enctype="multipart/form-data">
                <div class="card-body">
                    <input type="hidden" name="iDeviceId" id="iDeviceId" value="<?= isset($data['iDeviceId']) ? $this->general->encrypt($data['iDeviceId']) : 0 ?>" />
                    <input type="hidden" name="iAddedBy" id="iAddedBy" value="<?= $this->session->userdata('iUserId') ?>" />
                    <input type="hidden" name="vDeviceCode" id="vDeviceCode" value="<?= isset($data['vDeviceCode']) ? $data['vDeviceCode'] : $this->general->generate_device_code() ?>" />


                    <div class="form-group">
                        <label for="vDeviceSerial" class="form-label">Device Serial Number<span style="color:red;">*</span> </label>
                        <input class="form-control" id="vDeviceSerial" value="<?php echo isset($data['vDeviceSerial']) ? $data['vDeviceSerial'] : '' ?>" name="vDeviceSerial" type="text" <?php echo isset($data['iDeviceId']) ? 'disabled' : 'onkeyup="return allowNumbers(this)"'; ?> />
                    </div>


                    <div class="form-group">
                        <label for="vIpAddress" class="form-label">IP Address </label>
                        <input class="form-control" id="vIpAddress" value="<?php echo isset($data['vIpAddress']) ? $data['vIpAddress'] : '' ?>" name="vIpAddress" type="text" disabled />
                    </div>

                    <div class="form-group">
                        <label for="vSimNumber" class="form-label">Sim Number </label>
                        <input class="form-control" id="vSimNumber" value="<?php echo isset($data['vSimNumber']) ? $data['vSimNumber'] : '' ?>" name="vSimNumber" type="text" disabled />
                    </div>

                    <div class="form-group">
                        <label for="vPhoneNumber" class="form-label">Phone Number </label>
                        <input class="form-control" id="vPhoneNumber" value="<?php echo isset($data['vPhoneNumber']) ? $data['vPhoneNumber'] : '' ?>" name="vPhoneNumber" type="text" onkeyup="return allowNumbers(this)" maxlength="10" />
                    </div>

                    <div class="form-group">
                        <label for="iAdminId" class="form-label">Select Main Contractor <span style="color:red;">*</span> </label>
                        <select name="iAdminId" id="iAdminId" class="form-control">
                            <option></option>
                        </select>
                    </div>

                </div>
                <div class="card-footer">
                    <button class="btn add_btn btn-primary mr-2" type="submit"> <?= $btn_label ?> </button>
                    <a href="<?= base_url('device_management/device/') ?>"> <button class="btn btn-light" type="button">Cancel</button></a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        ajax_from_url = "<?= base_url('device_management/device/add_action') ?>";
        list_url = "<?= base_url('device_management/device/') ?>";

        device_serial_check_url = "<?= base_url('device_management/device/deviceSerial_check/') . (isset($data['iDeviceId']) ? $this->general->encrypt($data['iDeviceId']) : 0); ?>";

        admin_url = "<?= base_url('device_management/device/get_main_contractor/') . (isset($data['iAdminId']) ? $this->general->encrypt($data['iAdminId']) : 0) ?>";
        initializeLazySelect2("#iAdminId", admin_url, 'Select Main Contractor');

        $.validator.addMethod("ip", function(value, element) {
            return this.optional(element) || /^\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}$/.test(value);
        }, "Please enter a valid IP address.");


        $("#add_update_form").validate({
            rules: {
                vDeviceSerial: {
                    required: true,
                    remote: {
                        url: device_serial_check_url,
                        type: "post",
                        data: {
                            type_name: function() {
                                return $("#vDeviceSerial").val();
                            }
                        }
                    }
                },
                vDeviceCode: {
                    required: true,
                },
                iAdminId: {
                    required: true
                }
            },
            messages: {
                vDeviceSerial: {
                    required: "Please enter device serial",
                    remote: "Device serial already exists, please use a different one"
                },
                vDeviceCode: {
                    required: "Please enter device code",
                },
                iAdminId: {
                    required: "Please select admins",
                }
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