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
                                <th>Role</th>
                                <th>Phone Number</th>
                                <th>Email</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($popupData)) {
                                $i=1;
                                foreach ($popupData as $key => $value) { ?>
                                    <tr>
                                        <td><?= $i++ ?></td>
                                        <td><?= ucfirst($value['vFullName']) ?></td>
                                        <td><?= $value['vRoleName'] ?></td>
                                        <td><?= $value['phoneNumber'] ?></td>
                                        <td><?= fill_empty($value['vEmailId']) ?></td>
                                    </tr>
                                <?php }
                            } else { ?>
                                <tr>
                                    <td colspan="5" class="text-center">No Users Found</td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>