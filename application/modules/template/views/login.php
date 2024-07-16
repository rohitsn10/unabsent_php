<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
    <meta name="description" content="<?= (!empty($setting->description) ? $setting->description : null) ?>">
    <meta name="keywords" content="<?= (!empty($setting->keywords) ? $setting->keywords : null) ?>">
    <meta name="author" content="<?= (!empty($setting->author) ? $setting->author : null) ?>">
    <title><?= (!empty($setting->title) ? $setting->title : null) ?> :: <?= (!empty($title) ? $title : null) ?></title>
    <link rel="shortcut icon" href="<?= get_image("setting", $setting->favicon, "list", "url") ?>" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/bootstrap.min.css') ?>" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/icons.css') ?>" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/style.css') ?>" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/overhang.css') ?>" />
    <style>
        .error {
            color: #FF0000;
        }

        .loader-wrapper {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: #494444cc;
            text-align: center;
            line-height: 97vh;
            z-index: 99999;
            display: none;
        }

        .loader {
            width: 48px;
            height: 48px;
            background: #fff;
            border-radius: 50%;
            display: inline-block;
            position: relative;
            box-sizing: border-box;
            animation: rotation 1s linear infinite;
        }

        .loader::after {
            content: "";
            box-sizing: border-box;
            position: absolute;
            left: 6px;
            top: 10px;
            width: 12px;
            height: 12px;
            color: #4c7cf3;
            background: currentColor;
            border-radius: 50%;
            box-shadow: 25px 2px, 10px 22px;
        }

        @keyframes rotation {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }
    </style>
</head>

<body>
    <div id="xp-container" class="xp-container">
        <div class="loader-wrapper">
            <div class="loader"></div>
        </div>

        <div class="xp-authenticate-bg"></div>
        <div class="container">
            <div class="row vh-100 align-items-center">
                <div class="col-lg-12 ">
                    <div class="xp-auth-box">
                        <div class="card">
                            <div class="card-body">
                                <h3 class="text-center mt-0 m-b-15">
                                    <a href="<?= base_url(); ?>" class="xp-web-logo"><img src="<?= get_image("setting", $setting->logo, "list", "url") ?>" height="70" style="margin: 7px 0px !important;" alt="logo"></a>
                                </h3>
                                <div class="p-3">
                                    <form id="loginForm">
                                        <div class="text-center mb-3">
                                            <h4 class="text-black">Sign In !</h4>
                                        </div>
                                        <div class="form-group">
                                            <input type="text" name="email" class="form-control" id="email" placeholder="Email" required>
                                        </div>
                                        <div class="form-group">
                                            <input type="password" name="password" class="form-control" id="password" placeholder="Password" required>
                                        </div>
                                        <div class="form-group">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="terms" id="terms" value="1" required>
                                                <label class="form-check-label" for="terms">
                                                    I agree to the <a href="<?= base_url('data-consent') ?>">Terms and Conditions</a>
                                                </label>
                                            </div>
                                        </div>
                                        <div class="form-row">
                                            <div class="form-group col-12 text-right">
                                                <label class="forgot-psw">
                                                    <a id="forgot-psw" href="<?= base_url("forgot-password") ?>">Forgot Password?</a>
                                                </label>
                                            </div>
                                        </div>
                                        <button type="submit" class="add_btn btn btn-primary btn-rounded btn-lg btn-block">Sign In</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="<?= base_url('assets/js/jquery.min.js') ?>" type="text/javascript"></script>
    <script src="<?= base_url('assets/js/jquery-ui.min.js') ?>" type="text/javascript"></script>
    <script src="<?= base_url('assets/js/popper.min.js') ?>" type="text/javascript"></script>
    <script src="<?= base_url('assets/js/bootstrap.min.js') ?>" type="text/javascript"></script>
    <script src="<?= base_url('assets/js/modernizr.min.js') ?>" type="text/javascript"></script>
    <script src="<?= base_url('assets/js/detect.js') ?>" type="text/javascript"></script>
    <script src="<?= base_url('assets/js/jquery.slimscroll.js') ?>" type="text/javascript"></script>
    <script src="<?= base_url('assets/js/sidebar-menu.js') ?>" type="text/javascript"></script>
    <script src="<?= base_url('assets/plugins/validatejs/validate.min.js') ?>" type="text/javascript"></script>
    <script src="<?= base_url('assets/js/main.js') ?>" type="text/javascript"></script>
    <script src="<?= base_url('assets/js/overhang.js') ?>"></script>
    <script>
        $(document).ready(function() {
            var emailValue = $(this).val();

            // $.validator.addMethod("pwcheck", function(value) {
            //     return /[A-Z]/.test(value) // has uppercase letter
            //         && /[a-z]/.test(value) // has lowercase letter
            //         && /\d/.test(value) // has a digit
            //         && /[^A-Za-z0-9]/.test(value); // has a special character
            // }, "Your password must contain at least one uppercase letter, one lowercase letter, one number, and one special character");

            // Update the value of the hidden input field vEmailId
            $("#vEmailId").val(emailValue);
            $("#loginForm").validate({
                rules: {
                    email: {
                        required: true,
                        email: true
                    },
                    password: {
                        required: true,
                        // minlength: 12,
                        // pwcheck: true
                    },
                    terms: {
                        required: true
                    },
                },
                messages: {
                    email: {
                        required: "Please enter your email address",
                        email: "Please enter a valid email address"
                    },
                    password: {
                        required: "Please enter your password"
                    },
                    terms: {
                        required: "Please agree to the terms and conditions",
                        // minlength: "Your password must be at least 12 characters long",
                        // pwcheck: "Your password must contain at least one uppercase letter, one lowercase letter, one number, and one special character"
                    }
                },
                ignore: [],
                errorPlacement: function(error, element) {
                    if (element.attr("type") === "checkbox") {
                        // If it's a file input, place the error message after the closest '.input-group'
                        error.insertAfter(element.closest('.form-check'));
                    } else {
                        // For other elements, place the error message after the element
                        error.insertAfter(element);
                    }

                },
                submitHandler: function(form) {
                    $('.error').html('');
                    $(".loader-wrapper").show();
                    $('.add_btn').attr('disabled', true);
                    $.ajax({
                        type: 'POST',
                        url: $(form).attr('action'),
                        data: $(form).serialize(),
                        dataType: 'JSON',
                        success: function(response) {
                            if (response.status === 'success') {
                                if (response.redirect) {
                                    window.location.href = response.redirect;
                                }
                            } else {
                                setNotify("error", response.message);
                                $('.error').html(response.message);
                            }
                        },
                        error: function(xhr, status, error) {
                            console.error(xhr.responseText);
                        },
                        complete: function() {
                            $(".loader-wrapper").hide();
                            $('.add_btn').removeAttr('disabled');
                        }
                    });
                }
            });
        });

        function setNotify(type, message) {
            $("body").overhang({
                type: type,
                message: message,
                duration: 8,
                html: true,
            });
        }

        function deleteCookie(name) {
            document.cookie = name + '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/';
        }
        <?php if (!empty($this->input->cookie('exception', true))) { ?>
            setNotify("error", "<?= get_cookie('exception') ?>");
            setInterval(function() {
                deleteCookie('exception');
            }, 1000);
        <?php } ?>
    </script>
</body>

</html>