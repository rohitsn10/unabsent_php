<div class="row">
    <div class="col-lg-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title"><?= $title ?></h4>
            </div>
            <form id="add_update_form" name="add_update_form" method="POST" enctype="multipart/form-data">
                <div class="card-body">
                    <input type="hidden" name="iEmailTemplateId" id="iEmailTemplateId" value="<?= isset($data['iEmailTemplateId']) ? $this->general->encrypt($data['iEmailTemplateId']) : 0 ?>" />
                    <input type="hidden" name="iAddedBy" id="iAddedBy" value="<?= $this->session->userdata('iUserId') ?>" />

                    <div class="form-group">
                        <label for="vEmailTitle" class="form-label">Email Title<span style="color:red;">*</span> </label>
                        <input class="form-control" id="vEmailTitle" value="<?= isset($data['vEmailTitle']) ? $data['vEmailTitle'] : '' ?>" name="vEmailTitle" type="text" />
                    </div>

                    <div class="form-group">
                        <label for="vEmailCode" class="form-label">Email Code<span style="color:red;">*</span> </label>
                        <input class="form-control" id="vEmailCode" value="<?php echo isset($data['vEmailCode']) ? $data['vEmailCode'] : '' ?>" name="vEmailCode" type="text" />
                    </div>

                    <div class="form-group">
                        <label for="vEmailSubject" class="form-label">Email Subject<span style="color:red;">*</span> </label>
                        <input class="form-control" id="vEmailSubject" value="<?php echo isset($data['vEmailSubject']) ? $data['vEmailSubject'] : '' ?>" name="vEmailSubject" type="text" />
                    </div>

                    <div class="form-group">
                        <label for="vFromName" class="form-label">From Name<span style="color:red;">*</span> </label>
                        <input class="form-control" id="vFromName" value="<?php echo isset($data['vFromName']) ? $data['vFromName'] : '' ?>" name="vFromName" type="text" />
                    </div>

                    <div class="form-group">
                        <label for="vFromEmail" class="form-label">From Email<span style="color:red;">*</span> </label>
                        <input class="form-control" id="vFromEmail" value="<?php echo isset($data['vFromEmail']) ? $data['vFromEmail'] : '' ?>" name="vFromEmail" type="text" />
                    </div>

                    <div class="form-group">
                        <label for="vCcEmail" class="form-label">Add Cc<span style="color:red;">*</span> </label>
                        <input class="form-control" id="vCcEmail" value="<?php echo isset($data['vCcEmail']) ? $data['vCcEmail'] : '' ?>" name="vCcEmail" type="text" />
                    </div>

                    <div class="form-group">
                        <label for="vBccEmail" class="form-label">Add Bcc<span style="color:red;">*</span> </label>
                        <input class="form-control" id="vBccEmail" value="<?php echo isset($data['vBccEmail']) ? $data['vBccEmail'] : '' ?>" name="vBccEmail" type="text" />
                    </div>

                    <div class="form-group">
                        <label for="tEmailMessage">Email Message</label>
                        <textarea class="tinymce" id="tEmailMessage" name="tEmailMessage"><?php echo isset($data['tEmailMessage']) ? $data['tEmailMessage'] : '' ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="email_var">Template Variables</label>
                        <input class="tags" id="email_var" value="<?php echo isset($data['email_var']) ? $data['email_var'] : '' ?>" name="email_var" type="text" />
                    </div>

                </div>
                <div class="card-footer">
                    <button class="btn add_btn btn-primary mr-2" type="submit"> <?= $btn_label ?> </button>
                    <a href="<?= base_url('master/system_emails/') ?>"> <button class="btn btn-light" type="button">Cancel</button></a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        $('#email_var').tagsInput({
            width:'auto',
            defaultText: "Add Email Vars"
        });
        ajax_from_url = "<?= base_url('master/system_emails/add_action') ?>";
        list_url = "<?= base_url('master/system_emails/') ?>";

        $("#add_update_form").validate({
            rules: {
                vEmailTitle: {
                    required: true,
                },
                vEmailCode: {
                    required: true,
                },
                vEmailSubject: {
                    required: true,
                },
            },
            messages: {
                vEmailTitle: {
                    required: "Please enter Email Title",
                },
                vEmailCode: {
                    required: "Please enter Email Code",
                },
                vEmailSubject: {
                    required: "Please enter Email Subject",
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
                            setInterval(function(){
                                document.location.href = list_url;
                            },1000);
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