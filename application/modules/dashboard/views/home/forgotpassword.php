<div class="row">
    <div class="col-md-6 offset-md-4">
        <a href="<?= base_url() ?>"><img src="<?= get_image("setting", $setting->logo, "list", "url") ?>" class="img-fluid" alt="logo" style="max-width: 50% !important; margin-bottom:50px;"></a>
    </div>
    <div class="col-lg-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">
                    <?= $title ?>
                </h4>
            </div>
            <form id="forgotpassword" name="forgotpassword" method="POST" enctype="multipart/form-data">
                <div class="card-body">
                    <input type="hidden" value="1" name="otp_sent" id="otp_sent">
                    <div class="form-group">
                        <input type="text" class="form-control form-control-lg" id="email" placeholder="Email" name="email">
                    </div>
                    <div class="form-group">
                        <input type="text" class="form-control form-control-lg" id="otp" placeholder="OTP" name="otp"  style="display: none;">
                    </div>
                    <div class="form-group">
                        <input type="password" class="form-control form-control-lg" id="password" placeholder="New Password" name="password"  style="display: none;">
                    </div>
                    <div class="form-group">
                        <input type="password" class="form-control form-control-lg" id="confirmpassword" placeholder="Confirm Password" name="confirmpassword"  style="display: none;">
                    </div>
                </div>
                <div class="card-footer">
                    <button class="btn add_btn btn-primary mr-2 final_btn" type="submit"  style="display: none;">Update Password</button>
                    <button class="btn add_btn btn-primary mr-2 send_otp" type="button"> Send OTP </button>
                    <a href="<?= base_url('login') ?>"> <button class="btn btn-light" type="button">Cancel</button></a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {


        
        ajax_from_url = "<?= base_url('dashboard/auth/forgot_password_action') ?>";
        login_url = "<?= base_url('login') ?>";

        $("#otp").hide();
        $("#password").hide();
        $("#confirmpassword").hide();
        $(".final_btn").hide();

        $('.send_otp').on('click', function(e) {
            e.preventDefault();
            $("#forgotpassword").submit();
        });



        function setNewValidation() {
            $.validator.addMethod("otp", function(value, element) {
                var otpPattern = /^\d{4,}$/;
                return !otpPattern.test(value);
            }, "Please enter a valid OTP.");
        }

        $.validator.addMethod(
            "password_validation",
            function(value) {
                var old_password = $("#oldpassword").val();
                if (old_password == "" && value != "") {
                    return /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/.test(value);
                }
                return true;
            },
            "Password must be at least 8 characters long and include 1 uppercase letter, 1 lowercase letter, 1 special symbol, and 1 numeric value."
        );

        $("#forgotpassword").validate({
            rules: {
                email: {
                    required: true,
                    email:true,
                },
                password: {
                    required: true,
                    password_validation: true
                },
                confirmpassword: {
                    required: true
                },
                otp: {
                    required: true
                }
            },
            messages: {
                email: {
                    required: "Email is required.",
                    email:'Inavlid email format',
                },
                password: {
                    required: "Password is required",
                    password_validation: "Password must be at least 8 characters long and include 1 uppercase letter, 1 lowercase letter, 1 special symbol, and 1 numeric value."
                },
                confirmpassword: {
                    required: "Please enter confirm password"
                },
                otp: {
                    required: "Please enter otp"
                },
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
                            setNotify('success', response.message);
                            if (response.otp_sent == 1) {
                                // setNewValidation();
                                $("#otp").show();
                                $("#password").show();
                                $("#confirmpassword").show();
                                $("#otp_sent").val("0");
                                $(".final_btn").show();
                                $(".send_otp").hide();

                            } else {
                                setInterval(function() {
                                document.location.href = login_url;
                            }, 3000);
                            }
                        } else {
                            setNotify('error', response.message);
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('Ajax request failed:', error);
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