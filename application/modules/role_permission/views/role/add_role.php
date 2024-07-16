<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-body">
                <form id="add_update_form" name="add_update_form" method="POST">
                    <input type="hidden" name="iRoleId" id="iRoleId" value="<?= isset($roleData['iRoleId']) ? $this->general->encrypt($roleData['iRoleId']) : 0 ?>" />
                    <input type="hidden" name="dtAddedDate" id="dtAddedDate" value="<?= isset($roleData['dtAddedDate']) ? $roleData['dtAddedDate'] : date('Y-m-d H:i:s') ?>" />
                    <div class="row mb-3">
                        <div class="col-lg-3">
                            <label for="vRoleName" class="form-label">Role <span style="color:red;">*</span> </label>
                        </div>
                        <div class="col-lg-5">
                            <input class=" form-control" id="vRoleName" value="<?= isset($roleData['vRoleName']) ? $roleData['vRoleName'] : '' ?>" name="vRoleName" type="text" />
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-lg-3">
                            <label for="vRoleCode" class="form-label">Role Code<span style="color:red;"></span> </label>
                        </div>
                        <div class="col-lg-5">
                            <label><?= isset($roleData['vRoleCode']) ? $roleData['vRoleCode'] : '' ?></label>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <?php $m = 0; ?>
                        <?php foreach ($modules as $value) {

                            $menu_item = $this->db->select('*')->from('menu_master')->where('vModuleName', $value->vModuleName)->get()->result();
                        ?>
                            <input type="hidden" name="vModuleName[]" value="<?= $value->vModuleName; ?>">
                            <table class="table table-bordered table-hover" id="iMenuId">
                                <h2><?= @display($value->vModuleName) ?></h2>
                                <thead>
                                    <tr>
                                        <th>Sr.no.</th>
                                        <th>Menu Title</th>
                                        <th class="text-center">Add</th>
                                        <th class="text-center">View</th>
                                        <th class="text-center">Update</th>
                                        <th class="text-center">Delete</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <?php if (!empty($menu_item)) ?>
                                    <?php $sl = 0; ?>
                                    <?php foreach ($menu_item as $value) {
                                        if (isset($roleData['iRoleId'])) {
                                            $ck_data = $this->db->select('*')->where('iMenuId', $value->iMenuId)->where('iRoleId', $roleData['iRoleId'])->get('user_rights')->row();
                                        } else {
                                            $ck_data = [];
                                        }
                                    ?>
                                        <tr>
                                            <td><?= $sl + 1; ?></td>
                                            <td class="text-<?= ($value->iParentId ? 'left' : 'left') ?>"><?= display($value->vMenuName); ?></td>
                                            <td>
                                                <div class="checkbox checkbox-success text-center">
                                                    <input type="checkbox" name="create[<?= $m ?>][<?= $sl ?>][]" value="1" <?= ((@$ck_data->bAdd == 1) ? "checked" : null) ?> id="create[<?= $m ?>]<?= $sl ?>">
                                                    <label for="create[<?= $m ?>]<?= $sl ?>"></label>
                                                </div>
                                            </td>

                                            <td>
                                                <div class="checkbox checkbox-success text-center">
                                                    <input type="checkbox" name="read[<?= $m ?>][<?= $sl ?>][]" value="1" <?= ((@$ck_data->bView == 1) ? "checked" : null) ?> id="read[<?= $m ?>]<?= $sl ?>">
                                                    <label for="read[<?= $m ?>]<?= $sl ?>"></label>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="checkbox checkbox-success text-center">
                                                    <input type="checkbox" name="edit[<?= $m ?>][<?= $sl ?>][]" value="1" <?= ((@$ck_data->bUpdate == 1) ? "checked" : null) ?> id="update[<?= $m ?>]<?= $sl ?>">
                                                    <label for="edit[<?= $m ?>]<?= $sl ?>"></label>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="checkbox checkbox-success text-center">
                                                    <input type="checkbox" name="delete[<?= $m ?>][<?= $sl ?>][]" value="1" <?= ((@$ck_data->bDelete == 1) ? "checked" : null) ?> id="delete[<?= $m ?>]<?= $sl ?>">
                                                    <label for="delete[<?= $m ?>]<?= $sl ?>"></label>
                                                </div>
                                            </td>

                                            <input type="hidden" name="iMenuId[<?= $m ?>][<?= $sl ?>][]" value="<?= $value->iMenuId ?>">

                                        </tr>
                                        <?php $sl++ ?>
                                    <?php } ?>
                                </tbody>
                            </table>
                            <?php $m++ ?>
                        <?php } ?>
                    </div>
                    <div class="row mb-3">
                        <div class="col-lg-5">
                            <button class="btn add_btn btn-primary" type="submit"> <?= $btn_label ?> </button>
                            <a href="<?= base_url('role_permission/role/') ?>"> <button class="btn btn-default" type="button">Cancel</button></a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        ajax_from_url = "<?= base_url('role_permission/role/add_action') ?>";
        list_url = "<?= base_url('role_permission/role/') ?>";

        $("#add_update_form").validate({
            rules: {
                vRoleName: {
                    required: true,
                },
            },
            messages: {
                vRoleName: {
                    required: "Please enter the role name",
                },
            },
            ignore: [],
            submitHandler: function(form, event) {
                event.preventDefault();
                $(".loader-wrapper").show();
                $('.add_btn').attr('disabled', true);
                $.ajax({
                    url: ajax_from_url,
                    type: 'POST',
                    data: $(form).serialize(),
                    dataType: 'JSON',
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
                        setNotify("error", 'Ajax request failed:' + error);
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