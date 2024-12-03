<div class="row">
    <div class="col-md-12 grid-margin transparent">
        <div class="row">
            <?php if ($this->session->userdata('vRoleCode') == 'main_contractor') { ?>
                <!-- <a href="<?= base_url("device_management/device_health/index") ?>" class="col-md-3 mb-4 stretch-card transparent">
                    <div class="card card-tale shadow">
                        <div class="card-body">
                            <p class="mb-4">Total Devices</p>
                            <p class="fs-30 mb-2"><?= $total_device ?></p>
                        </div>
                    </div>
                </a> -->
                <a href="<?= base_url("alerts_management/alerts/index") ?>" class="col-md-3 mb-4 stretch-card transparent">
                    <div class="card card-tale shadow">
                        <div class="card-body">
                            <p class="mb-4">Total Alerts</p>
                            <p class="fs-30 mb-2"><?= $total_alerts ?></p>
                        </div>
                    </div>
                </a>
                <a href="<?= base_url("contractors_management/sub_contractors/index") ?>" class="col-md-3 mb-4 stretch-card transparent">
                    <div class="card card-tale shadow">
                        <div class="card-body">
                            <p class="mb-4">Total Sub contractors</p>
                            <p class="fs-30 mb-2"><?= $total_sub_contractor ?></p>
                        </div>
                    </div>
                </a>
                <a href="<?= base_url("jobsite_management/jobsite/index") ?>" class="col-md-3 mb-4 stretch-card transparent">
                    <div class="card card-light-blue shadow">
                        <div class="card-body">
                            <p class="mb-4">Total JobSites</p>
                            <p class="fs-30 mb-2"><?= $total_jobsite ?></p>
                        </div>
                    </div>
                </a>
                <!-- <a href="<?= base_url("tracking_management/tracking/index") ?>" class="col-md-3 mb-4 stretch-card transparent">
                    <div class="card card-light-danger shadow">
                        <div class="card-body">
                            <p class="mb-4">Total Active Users</p>
                            <p class="fs-30 mb-2"><?= $total_active_users ?></p>
                        </div>
                    </div>
                </a> -->
                <a href="<?= base_url("user_management/users/index") ?>" class="col-md-3 mb-4 stretch-card transparent">
                    <div class="card card-dark-blue shadow">
                        <div class="card-body">
                            <p class="mb-4">Total Users</p>
                            <p class="fs-30 mb-2"><?= $total_user ?></p>
                        </div>
                    </div>
                </a>
                <a href="<?= base_url("user_management/admin/index") ?>" class="col-md-3 mb-4 stretch-card transparent">
                    <div class="card card-dark-blue shadow">
                        <div class="card-body">
                            <p class="mb-4">Total Admins</p>
                            <p class="fs-30 mb-2"><?= $total_employee ?></p>
                        </div>
                    </div>
                </a>
            <?php } elseif ($this->session->userdata('vRoleCode') == 'sub_contractor') { ?>
                <a href="<?= base_url("alerts_management/alerts/index") ?>" class="col-md-3 mb-4 stretch-card transparent">
                    <div class="card card-tale shadow">
                        <div class="card-body">
                            <p class="mb-4">Total Alerts</p>
                            <p class="fs-30 mb-2"><?= $total_alerts ?></p>
                        </div>
                    </div>
                </a>
                <a href="<?= base_url("jobsite_management/jobsite/index") ?>" class="col-md-3 mb-4 stretch-card transparent">
                    <div class="card card-light-blue shadow">
                        <div class="card-body">
                            <p class="mb-4">Total JobSites</p>
                            <p class="fs-30 mb-2"><?= $total_jobsite ?></p>
                        </div>
                    </div>
                </a>
                <!-- <a href="<?= base_url("tracking_management/tracking/index") ?>" class="col-md-3 mb-4 stretch-card transparent">
                    <div class="card card-light-danger shadow">
                        <div class="card-body">
                            <p class="mb-4">Total Active Users</p>
                            <p class="fs-30 mb-2"><?= $total_active_users ?></p>
                        </div>
                    </div>
                </a> -->
                <a href="<?= base_url("user_management/users/index") ?>" class="col-md-3 mb-4 stretch-card transparent">
                    <div class="card card-dark-blue shadow">
                        <div class="card-body">
                            <p class="mb-4">Total Users</p>
                            <p class="fs-30 mb-2"><?= $total_user ?></p>
                        </div>
                    </div>
                </a>
            <?php } elseif ($this->session->userdata('vRoleCode') == 'superadmin') { ?>
                <a href="<?= base_url("user_management/main_contractor/index") ?>" class="col-md-3 mb-4 stretch-card transparent">
                    <div class="card card-light-danger shadow">
                        <div class="card-body">
                            <p class="mb-4">Total Main contractors</p>
                            <p class="fs-30 mb-2"><?= $total_contractor ?></p>
                        </div>
                    </div>
                </a>
                <!-- <a href="<?= base_url("device_management/device_health/index") ?>" class="col-md-3 mb-4 stretch-card transparent">
                    <div class="card card-dark-blue shadow">
                        <div class="card-body">
                            <p class="mb-4">Total Devices</p>
                            <p class="fs-30 mb-2"><?= $total_device ?></p>
                        </div>
                    </div>
                </a> -->
                <a href="<?= base_url("role_permission/role/index") ?>" class="col-md-3 mb-4 stretch-card transparent">
                    <div class="card card-dark-blue shadow">
                        <div class="card-body">
                            <p class="mb-4">Total Roles</p>
                            <p class="fs-30 mb-2"><?= $total_role ?></p>
                        </div>
                    </div>
                </a>
            <?php } elseif ($this->session->userdata('vRoleCode') == 'admin') { ?>
                <!-- <a href="<?= base_url("device_management/device_health/index") ?>" class="col-md-3 mb-4 stretch-card transparent">
                    <div class="card card-tale shadow">
                        <div class="card-body">
                            <p class="mb-4">Total Devices</p>
                            <p class="fs-30 mb-2"><?= $total_device ?></p>
                        </div>
                    </div>
                </a> -->
                <a href="<?= base_url("alerts_management/alerts/index") ?>" class="col-md-3 mb-4 stretch-card transparent">
                    <div class="card card-tale shadow">
                        <div class="card-body">
                            <p class="mb-4">Total Alerts</p>
                            <p class="fs-30 mb-2"><?= $total_alerts ?></p>
                        </div>
                    </div>
                </a>
                <a href="<?= base_url("contractors_management/sub_contractors/index") ?>" class="col-md-3 mb-4 stretch-card transparent">
                    <div class="card card-tale shadow">
                        <div class="card-body">
                            <p class="mb-4">Total Sub contractors</p>
                            <p class="fs-30 mb-2"><?= $total_sub_contractor ?></p>
                        </div>
                    </div>
                </a>
                <a href="<?= base_url("jobsite_management/jobsite/index") ?>" class="col-md-3 mb-4 stretch-card transparent">
                    <div class="card card-light-blue shadow">
                        <div class="card-body">
                            <p class="mb-4">Total JobSites</p>
                            <p class="fs-30 mb-2"><?= $total_jobsite ?></p>
                        </div>
                    </div>
                </a>
                <!--    <a href="<?= base_url("tracking_management/tracking/index") ?>" class="col-md-3 mb-4 stretch-card transparent">
                    <div class="card card-light-danger shadow">
                        <div class="card-body">
                            <p class="mb-4">Total Active Users</p>
                            <p class="fs-30 mb-2"><?= $total_active_users ?></p>
                        </div>
                    </div>
                </a> -->
                <a href="<?= base_url("user_management/users/index") ?>" class="col-md-3 mb-4 stretch-card transparent">
                    <div class="card card-dark-blue shadow">
                        <div class="card-body">
                            <p class="mb-4">Total Users</p>
                            <p class="fs-30 mb-2"><?= $total_user ?></p>
                        </div>
                    </div>
                </a>
            <?php } elseif ($this->session->userdata['vRoleCode'] == 'sub_admin') { ?>
                <a href="<?= base_url("user_management/main_contractor/index") ?>" class="col-md-3 mb-4 stretch-card transparent">
                    <div class="card card-light-danger shadow">
                        <div class="card-body">
                            <p class="mb-4">Total Main contractors</p>
                            <p class="fs-30 mb-2"><?= $total_contractor ?></p>
                        </div>
                    </div>
                </a>
            <?php } ?>
        </div>
    </div>
</div>