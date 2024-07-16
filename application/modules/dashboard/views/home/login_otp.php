<div id="xp-container" class="xp-container">
    <div class="container">
        <div class="row align-items-center" style="height:88vh;">
            <div class="col-lg-12">
                <div class="xp-auth-box">
                    <div class="card">
                        <div class="card-body">
                            <h3 class="text-center mt-0 m-b-15">
                                <a href="<?= base_url(); ?>" class="xp-web-logo"><img src="<?= get_image("setting", $setting->logo, "list", "url") ?>" height="70" style="margin: 7px 0px !important;" alt="logo"></a>
                            </h3>
                            <p class="text-center">
                                OTP has been sent to your registered email <b><?php echo $this->general->decrypt($email) ?></b>
                            </p>
                            <div class="p-3">
                                <form id="validate_otp" name="validate_otp" method="POST" enctype="multipart/form-data">
                                    <input type="hidden" name="vEmailId" id="vEmailId" value="<?= isset($email) ? $email : '' ?>" />
                                    <div class="form-group">
                                        <label for="vOtp" class="form-label">OTP<span style="color:red;">*</span> </label>
                                        <input type="password" id="vOtp" name="vOtp" class="form-control" />
                                    </div>
                                    <p id="display_remaining"></p>
                                    <button class="btn add_btn1 btn-primary mr-2" type="button" id="resendOtpBtn" disabled>Resend OTP</button>
                                    <button class="btn add_btn btn-primary mr-2" type="submit">Verify</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function resend_enable(countdownNum) {
        setTimeout(function() {
            if (countdownNum != 0) {
                countdownNum--;
                $('.add_btn1').attr('disabled', 'true');
                $('#display_remaining').show();
                $('#display_remaining').html("You can resend OTP after " + countdownNum + " seconds");
                resend_enable(countdownNum);
            } else {
                $('#display_remaining').hide();
                $('.add_btn1').removeAttr('disabled');
            }
        }, 1000);
    }
    var countdownNum = 30;
    resend_enable(countdownNum);

    $(document).ready(function() {
        var ajax_from_url = "<?= base_url('dashboard/auth/verify_otp') ?>";
        var resend_otp_url = "<?= base_url('dashboard/auth/resend_otp') ?>";
        var list_url = "<?= base_url('login') ?>";

        // Function to set custom validation method for OTP
        function setNewValidation() {
            $.validator.addMethod("vOtp", function(value, element) {
                var otpPattern = /^\d{4,}$/;
                return !otpPattern.test(value);
            }, "Please enter a valid OTP.");
        }

        // Form validation and submit handler
        $("#validate_otp").validate({
            rules: {
                vOtp: {
                    required: true
                }
            },
            messages: {
                vOtp: {
                    required: "Please enter OTP"
                },
            },
            submitHandler: function(form, event) {
                event.preventDefault();
                $(".loader-wrapper").show();
                $('.add_btn').attr('disabled', true);
                var formData = new FormData(form);

                // AJAX request to verify OTP
                $.ajax({
                    url: ajax_from_url,
                    type: 'POST',
                    data: formData,
                    dataType: 'JSON',
                    contentType: false,
                    processData: false,
                    success: function(response) {
                        if (response.status == 'success') {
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

        // Button click event for resending OTP
        $("#resendOtpBtn").on("click", function() {
            $(".loader-wrapper").show(); // Show loader
            $.ajax({
                url: resend_otp_url,
                type: 'POST',
                data: {
                    vEmailId: $("#vEmailId").val()
                },
                dataType: 'JSON',
                success: function(response) {
                    $(".loader-wrapper").hide(); // Hide loader
                    
                    if (response.status == 'success') {
                        var countdownNum = 30;
                        resend_enable(countdownNum);
                        setNotify('success', response.message);

                    } else {
                        setNotify('error', response.message);
                    }
                },
                error: function(xhr, status, error) {
                    $(".loader-wrapper").hide(); // Hide loader
                    setNotify('error', 'Ajax request failed:' + error);
                }
            });
        });
    });
</script>

</body>

</html>