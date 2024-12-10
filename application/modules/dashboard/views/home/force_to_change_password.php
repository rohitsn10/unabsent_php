<style>
    /* Style all input fields */
    input {
        width: 100%;
        padding: 12px;
        border: 1px solid #ccc;
        border-radius: 4px;
        box-sizing: border-box;
        margin-top: 6px;
        margin-bottom: 16px;
    }

    /* Style the submit button */
    input[type=submit] {
        background-color: #04AA6D;
        color: white;
    }

    /* The message box is shown when the user clicks on the password field */
    #message-new,
    #message-confirm {
        display: none;
        background: #d9e9ff;
        color: #000;
        position: relative;
        padding: 20px;
        margin-top: 10px;
    }

    #message-new p,
    #message-confirm p {
        padding: 10px 35px;
        font-size: 18px;
    }

    /* Add a green text color and a checkmark when the requirements are right */
    .valid {
        color: green;
    }

    .valid:before {
        position: relative;
        left: -35px;
        content: "✔";
    }

    /* Add a red text color and an "x" when the requirements are wrong */
    .invalid {
        color: red;
    }

    .invalid:before {
        position: relative;
        left: -35px;
        content: "✖";
    }

    .position-relative {
        position: relative;
    }

    .eye-icon {
        position: absolute;
        top: 50%;
        right: 10px;
        transform: translateY(-50%);
        cursor: pointer;
        z-index: 1;
    }

    .form-control {
        position: relative;
    }

    /* Ensuring footer doesn't overlap */
    body,
    html {
        height: 100%;
        margin: 0;
    }

    #xp-container {
        display: flex;
        flex-direction: column;
        min-height: 100vh;
        /* Ensure full height */
    }

    /* Main content area will grow and push the footer down */
    .xp-rightbar {
        flex-grow: 1;
        /* Allow the content to take up remaining space */
    }

    /* Make the footer stick at the bottom if content is short */
    .xp-footerbar {
        position: relative;
        /* Default position */
        margin-top: 250px;
        /* Pushes footer to the bottom of the container */
    }

    .footer {
        position: relative;
        bottom: 0;
    }
</style>

<div class="row">
    <div class="col-md-6 offset-md-4">
        <a href="<?= base_url() ?>"><img src="<?= get_image("setting", $setting->logo, "list", "url") ?>" class="img-fluid" alt="logo" style="max-width: 50% !important; margin-bottom:50px;"></a>
    </div>
    <div class="col-lg-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title mb-0">
                    <?= $title ?>
                </h4>
            </div>
            <form id="changepassword" name="changepassword" method="POST" enctype="multipart/form-data">
                <div class="card-body">
                    <input type="hidden" name="iUserId" value="<?= $this->session->userdata('iUserId') ?>" />

                    <div class="form-group">
                        <label for="old_password" class="form-label">Old Password<span style="color:red;">*</span> </label>
                        <input class="form-control" id="old_password" name="old_password" type="password" required />
                    </div>

                    <div class="form-group">
                        <label for="new_password" class="form-label">New Password<span style="color:red;">*</span> </label>
                        <div class="position-relative">
                            <input class="form-control" id="new_password" name="new_password" type="password" required />
                        </div>
                    </div>
                    <div id="message-new">
                        <p id="letter-new" class="invalid">A <b>lowercase</b> letter</p>
                        <p id="capital-new" class="invalid">A <b>capital (uppercase)</b> letter</p>
                        <p id="number-new" class="invalid">A <b>number</b></p>
                        <p id="special-new" class="invalid">A <b>special character</b></p>
                        <p id="length-new" class="invalid">Minimum <b>12 characters</b></p>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password" class="form-label">Confirm Password<span style="color:red;">*</span> </label>
                        <div class="position-relative">
                            <input class="form-control" id="confirm_password" name="confirm_password" type="password" required />
                        </div>
                    </div>
                    <div id="message-confirm">
                        <p id="letter-confirm" class="invalid">A <b>lowercase</b> letter</p>
                        <p id="capital-confirm" class="invalid">A <b>capital (uppercase)</b> letter</p>
                        <p id="number-confirm" class="invalid">A <b>number</b></p>
                        <p id="special-confirm" class="invalid">A <b>special character</b></p>
                        <p id="length-confirm" class="invalid">Minimum <b>12 characters</b></p>
                    </div>
                </div>
                <div class="card-footer">
                    <button class="btn add_btn btn-primary mr-2" type="submit"> Change Password </button>
                    <a href="<?= base_url('dashboard/home') ?>"> <button class="btn btn-light" type="button">Cancel</button></a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        ajax_from_url = "<?= base_url('dashboard/home/change_password_action') ?>";
        list_url = "<?= base_url('dashboard/home/') ?>";


        var newPasswordInput = document.getElementById("new_password");
        var confirmPasswordInput = document.getElementById("confirm_password");

        var letterNew = document.getElementById("letter-new");
        var capitalNew = document.getElementById("capital-new");
        var numberNew = document.getElementById("number-new");
        var lengthNew = document.getElementById("length-new");

        var letterConfirm = document.getElementById("letter-confirm");
        var capitalConfirm = document.getElementById("capital-confirm");
        var numberConfirm = document.getElementById("number-confirm");
        var lengthConfirm = document.getElementById("length-confirm");


        var letterNew = document.getElementById("letter-new");
        var capitalNew = document.getElementById("capital-new");
        var numberNew = document.getElementById("number-new");
        var specialNew = document.getElementById("special-new");
        var lengthNew = document.getElementById("length-new");

        var letterConfirm = document.getElementById("letter-confirm");
        var capitalConfirm = document.getElementById("capital-confirm");
        var numberConfirm = document.getElementById("number-confirm");
        var specialConfirm = document.getElementById("special-confirm");
        var lengthConfirm = document.getElementById("length-confirm");

        // Function to validate password criteria
        function validatePassword(input, letter, capital, number, special, length) {
            // Validate lowercase letters
            var lowerCaseLetters = /[a-z]/g;
            if (input.value.match(lowerCaseLetters)) {
                letter.classList.remove("invalid");
                letter.classList.add("valid");
            } else {
                letter.classList.remove("valid");
                letter.classList.add("invalid");
            }

            // Validate capital letters
            var upperCaseLetters = /[A-Z]/g;
            if (input.value.match(upperCaseLetters)) {
                capital.classList.remove("invalid");
                capital.classList.add("valid");
            } else {
                capital.classList.remove("valid");
                capital.classList.add("invalid");
            }

            // Validate numbers
            var numbers = /[0-9]/g;
            if (input.value.match(numbers)) {
                number.classList.remove("invalid");
                number.classList.add("valid");
            } else {
                number.classList.remove("valid");
                number.classList.add("invalid");
            }

            // Validate special characters
            var specialCharacters = /[\W_]/g; // \W matches any non-word character, and _ matches underscores
            if (input.value.match(specialCharacters)) {
                special.classList.remove("invalid");
                special.classList.add("valid");
            } else {
                special.classList.remove("valid");
                special.classList.add("invalid");
            }

            // Validate length
            if (input.value.length >= 12) {
                length.classList.remove("invalid");
                length.classList.add("valid");
            } else {
                length.classList.remove("valid");
                length.classList.add("invalid");
            }
        }

        // When the user clicks on the new password field, show the message box
        newPasswordInput.onfocus = function() {
            document.getElementById("message-new").style.display = "block";
        }

        // When the user clicks outside of the new password field, hide the message box
        newPasswordInput.onblur = function() {
            document.getElementById("message-new").style.display = "none";
        }

        // When the user starts to type something inside the new password field
        newPasswordInput.onkeyup = function() {
            validatePassword(newPasswordInput, letterNew, capitalNew, numberNew, specialNew, lengthNew);
        }

        // When the user clicks on the confirm password field, show the message box
        confirmPasswordInput.onfocus = function() {
            document.getElementById("message-confirm").style.display = "block";
        }

        // When the user clicks outside of the confirm password field, hide the message box
        confirmPasswordInput.onblur = function() {
            document.getElementById("message-confirm").style.display = "none";
        }

        // When the user starts to type something inside the confirm password field
        confirmPasswordInput.onkeyup = function() {
            validatePassword(confirmPasswordInput, letterConfirm, capitalConfirm, numberConfirm, specialConfirm, lengthConfirm);
        }

        $("#changepassword").validate({
            rules: {
                old_password: {
                    required: true
                },
                new_password: {
                    required: true
                },
                confirm_password: {
                    required: true,
                    equalTo: "#new_password"
                }
            },
            messages: {
                old_password: {
                    required: "Please enter old password"
                },
                new_password: {
                    required: "Please enter new password"
                },
                confirm_password: {
                    required: "Please enter confirm password",
                    equalTo: "New password and confirm password does not match"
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
                            setNotify('success', response.message);
                            setTimeout(function() {
                                document.location.href = list_url;
                            }, 2000);
                        } else {
                            setNotify('error', response.message);
                        }
                    },
                    error: function(xhr, status, error) {
                        setNotify('error', 'Ajax request failed: ' + error);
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