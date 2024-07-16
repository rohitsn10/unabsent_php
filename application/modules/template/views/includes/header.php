<div class="xp-topbar">

    <!-- Start XP Row -->
    <div class="row">

        <!-- Start XP Col -->
        <div class="col-2 col-md-1 col-lg-1 order-2 order-md-1 align-self-center">
            <div class="xp-menubar">
                <a class="xp-menu-hamburger" href="javascript:void();">
                    <i class="icon-menu font-20 text-white"></i>
                </a>
            </div>
        </div>
        <!-- End XP Col -->

        <!-- Start XP Col -->
        <div class="col-10 col-md-11 col-lg-11 order-1 order-md-2">
            <div class="xp-profilebar text-right">
                <ul class="list-inline mb-0">
                    <?php
                    if (!empty($this->session->userdata('old_session'))) { ?>
                        <li class="list-inline-item mr-5">
                            <a href="<?= base_url("dashboard/auth/backtosuperadmin") ?>" class="btn btn-sm btn-info"><span class="icon-logout mr-2"></span>Back to <?= $this->session->userdata('previous_role') ?></a>
                        </li>
                    <?php } ?>
                    <li class="list-inline-item mr-0">
                        <div class="dropdown xp-userprofile">
                            <a class="dropdown-toggle text-light" href="#" role="button" id="xp-userprofile" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <img src="<?= get_image("users", $this->session->userdata("vProfileImage"), "list", "url") ?>" alt="user-profile" class="rounded-circle img-fluid">
                                <span class="xp-user-live"></span>
                                <span class="xp-user-name text-white">
                                    <strong><?= $this->session->userdata('vFullName') ?> </strong> ( <?= $this->session->userdata('vRoleName') ?> )
                                </span>
                            </a>
                            <div class="dropdown-menu dropdown-menu-right" aria-labelledby="xp-userprofile">
                                <a class="dropdown-item py-3 text-white text-center font-16" href="#">Welcome, <?= $this->session->userdata('vFullName') . '(' .  $this->session->userdata('vRoleName') . ')' ?></a>
                                <?php if ($this->session->userdata('vRoleCode') != 'superadmin') { ?>
                                    <a class="dropdown-item" href="<?= base_url("dashboard/home/changepassword") ?>"><i class="ri-key-2-fill"></i>Change Password</a>
                                <?php } ?>
                                <a class="dropdown-item" href="<?= base_url("logout") ?>"><i class="icon-power text-danger mr-2"></i> Logout</a>
                            </div>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
        <!-- End XP Col -->

    </div>
    <!-- End XP Row -->
</div>

<div class="xp-breadcrumbbar">
    <div class="row">
        <div class="col-md-6 col-lg-6">
            <h4 class="xp-page-title"><?= $title ?></h4>
        </div>
        <div class="col-md-6 col-lg-6">
            <div class="xp-breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="#"><i class="icon-home"></i></a></li>
                    <li class="breadcrumb-item"><a href="#"><?= display($module) ?></a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= $title ?></li>
                </ol>
            </div>
        </div>
    </div>
</div>