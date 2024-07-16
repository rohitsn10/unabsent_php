<div class="row">
    <div class="col-lg-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <div class="table-responsive-lg">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Sr.no.</th>
                                <th>Name</th>
                                <th>Email Id</th>
                                <th>Role</th>
                                <th>Phone Number</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($popupData)) {
                                $i = 1;
                                foreach ($popupData as $key => $value) { ?>
                                    <tr>
                                        <td><?= $i++ ?></td>
                                        <td><?= fill_empty(ucfirst($value['vFullName'])) ?></td>
                                        <td class="text-center"><?= fill_empty($value['vEmailId']) ?></td>
                                        <td><?= $value['vRoleName'] ?></td>
                                        <td><?= formatPhoneNumber($value['vPhoneNumber']) ?></td>
                                    </tr>
                                <?php }
                            } else { ?>
                                <tr>
                                    <td colspan="5" class="text-center">No User Found</td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>