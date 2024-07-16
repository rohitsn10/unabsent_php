<div class="row">
    <div class="col-lg-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <div class="table-responsive-lg">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Sr.no.</th>
                                <th>Jobsite Name</th>
                                <th>Jobsite Code</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($popupData)) {
                                $i=1;
                                foreach ($popupData as $key => $value) { ?>
                                    <tr>
                                        <td><?= $i++ ?></td>
                                        <td><?= $value['vJobSiteName'] ?></td>
                                        <td><?= $value['vJobsiteCode'] ?></td>
                                    </tr>
                                <?php }
                            } else { ?>
                                <tr>
                                    <td colspan="3" class="text-center">No Jobsite Found</td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>