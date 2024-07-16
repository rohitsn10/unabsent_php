<div class="row">
    <div class="col-lg-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <div class="table-responsive-lg">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Sr.no.</th>
                                <th>Device Serial</th>
                                <th>Device Code</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($popupData)) {
                                $i=1;
                                foreach ($popupData as $key => $value) { ?>
                                    <tr>
                                        <td><?= $i++ ?></td>
                                        <td><?= $value['vDeviceSerial'] ?></td>
                                        <td><?= $value['vDeviceCode'] ?></td>
                                    </tr>
                                <?php }
                            } else { ?>
                                <tr>
                                    <td colspan="3" class="text-center">No Device Found</td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>