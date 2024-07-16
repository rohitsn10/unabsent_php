<div class="row">
    <div class="col-lg-12 grid-margin stretch-card">
        <div class="card">
            <form id="add_update_form" name="add_update_form" method="POST">
                <div class="card-body">
                    <input type="hidden" name="iStaticPageId" id="iStaticPageId" value="<?php echo isset($data['iStaticPageId']) ? $this->general->encrypt($data['iStaticPageId']) : 0 ?>" />
                    <input type="hidden" name="iAddedBy" id="iAddedBy" value="<?php echo $this->session->userdata('iUserId') ?>" />

                    <div class="form-group">
                        <label for="vPageTitle" class="form-label">Page Title</label>
                        <input class=" form-control" id="vPageTitle" value="<?php echo isset($data['vPageTitle']) ? $data['vPageTitle'] : '' ?>" name="vPageTitle" type="text" />
                    </div>

                    <div class="form-group">
                        <label for="tContent" class="form-label">Content</label>
                        <textarea class="tinymce" name="tContent" id="tContent"><?php echo isset($data['tContent']) ? $data['tContent'] : '' ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="tMetaTitle" class="form-label">Meta Title</label>
                        <input class=" form-control" id="tMetaTitle" value="<?php echo isset($data['tMetaTitle']) ? $data['tMetaTitle'] : '' ?>" name="tMetaTitle" type="text" />
                    </div>

                    <div class="form-group">
                        <label for="tMetaKeyword" class="form-label">Meta Keyword</label>
                        <input class=" form-control" id="tMetaKeyword" value="<?php echo isset($data['tMetaKeyword']) ? $data['tMetaKeyword'] : '' ?>" name="tMetaKeyword" type="text" />
                    </div>

                    <div class="form-group">
                        <label for="tMetaDesc" class="form-label">Meta Desc</label>
                        <input class=" form-control" id="tMetaDesc" value="<?php echo isset($data['tMetaDesc']) ? $data['tMetaDesc'] : '' ?>" name="tMetaDesc" type="text" />
                    </div>
                </div>
                <div class="card-footer">
                    <button class="btn add_btn btn-primary mr-2" type="submit">
                        <?= $btn_label ?>
                    </button>
                    <a href="<?= base_url('master/static_pages/') ?>"> <button class="btn btn-light" type="button">Cancel</button></a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        ajax_from_url = "<?php echo base_url('master/static_pages/add_action') ?>";
        list_url = "<?php echo base_url('master/static_pages/') ?>";

        $("#add_update_form").validate({
            rules: {
                vPageCode: {
                    required: true,
                },
            },
            messages: {
                vPageCode: {
                    required: "Please enter the page code",
                },
            },
            ignore: [],
            submitHandler: function(form, event) {
                event.preventDefault();
                $(".loader-wrapper").show();
                $('.add_btn').attr('disabled', true);

                tinyMCE.triggerSave(true, true);
                $.ajax({
                    url: ajax_from_url,
                    type: 'POST',
                    data: $(form).serialize(),
                    dataType: 'JSON',
                    success: function(response) {
                        if (response.success) {
                            setNotify('success', response.message);
                            setTimeout(function() {
                                document.location.href = list_url;
                            }, 1000);
                        } else {
                            setNotify('error', response.message)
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