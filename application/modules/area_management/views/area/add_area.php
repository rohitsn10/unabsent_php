<div class="row">
    <div class="col-lg-12 grid-margin stretch-card">
        <div class="card">
            <form id="add_update_form" name="add_update_form" method="POST">
                <div class="card-body">
                    <input type="hidden" name="iAreaId" id="iAreaId" value="<?= isset($data['iAreaId']) ? $this->general->encrypt($data['iAreaId']) : 0 ?>" />
                    <?php if ($this->session->userdata('vRoleCode') == 'main_contractor') { ?>
                        <input type="hidden" name="iAdminId" id="iAdminId" value="<?= $this->session->userdata('iUserId') ?>" />
                        <input type="hidden" name="iAddedBy" id="iAddedBy" value="<?= $this->session->userdata('iUserId') ?>" />
                    <?php } elseif ($this->session->userdata('vRoleCode') == 'admin') { ?>
                        <input type="hidden" name="iAdminId" id="iAdminId" value="<?= $this->session->userdata('iAddedBy') ?>" />
                        <input type="hidden" name="iAddedBy" id="iAddedBy" value="<?= $this->session->userdata('iUserId') ?>" />
                    <?php } ?>


                    <div class="form-group">
                        <label for="vAreaName" class="form-label">Area Name <span style="color:red;">*</span> </label>
                        <input class=" form-control" id="vAreaName" value="<?= isset($data['vAreaName']) ? $data['vAreaName'] : '' ?>" name="vAreaName" type="text" autocomplete="false" />
                    </div>

                    <div class="form-group">
                        <div class="row">
                            <div class="col-md-3">
                                <label for="tAreaAddress" class="form-label">Area Address <span style="color:red;">*</span></label><br>
                                <input type="hidden" name="tAreaAddress" id="tAreaAddress" value='<?= isset($data["tAreaAddress"]) ? $data["tAreaAddress"] : "" ?>' />
                            </div>
                            <div class="col-md-3">
                                <button class="btn btn-primary" type="button" id="tAreaAddress" onclick="openpopup()">Select Area</button>
                            </div>
                            <div class="col-md-6">
                                <div id="map" style="width: 250px; height:250px; display:none"></div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="eStatus" class="form-label">Status<span style="color:red;">*</span></label>
                        <select name="eStatus" id="eStatus" class="form-control">
                            <option value="active" <?php echo isset($data['eStatus']) ? is_selected($data['eStatus'], 'active') : '' ?>>Active</option>
                            <option value="inactive" <?php echo isset($data['eStatus']) ? is_selected($data['eStatus'], 'inactive') : '' ?>>On Hold</option>
                        </select>
                    </div>
                </div>

                <div class="card-footer">
                    <button class="btn add_btn btn-primary" type="submit"> <?= $btn_label ?> </button>
                    <a href="<?= base_url('area_management/area/') ?>"> <button class="btn btn-light" type="button">Cancel</button></a>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="areaaddress" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl " role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><strong>Select Area</strong></h5>
            </div>
            <div class="modal-body modal-body-map" id="main-map">
            </div>
            <div class="modal-footer">
                <div class="container">
                    <div class="row justify-content-center">
                        <div class="col-auto">
                            <button id="save_map" type="button" class="btn btn-primary">Save</button>
                        </div>
                        <div class="col-auto">
                            <button id="reset_map" type="button" class="btn btn-secondary">Reset</button>
                        </div>
                        <div class="col-auto">
                            <button id="close" type="button" class="btn btn-danger" data-dismiss="modal">Close</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function openpopup() {
        $('#areaaddress').modal('show');
    }

    var tAreaAddress = $('#tAreaAddress').val();

    $(document).ready(function() {
        ajax_from_url = "<?= base_url('area_management/area/add_action') ?>";
        list_url = "<?= base_url('area_management/area/') ?>";

        $("#add_update_form").validate({
            rules: {
                vAreaName: {
                    required: true,
                },
                tAreaAddress: {
                    required: true,
                },
            },
            messages: {
                vAreaName: {
                    required: "area name is required",
                },
                tAreaAddress: {
                    required: "area address is required",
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
<script src="<?= base_url('assets/js/area_draw.js') ?>" type="text/javascript"></script>