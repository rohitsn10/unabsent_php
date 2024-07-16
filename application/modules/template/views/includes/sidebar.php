<?php
// $path = 'application/modules/';
// $map  = directory_map($path);
// $HmvcMenu   = array();
// if (is_array($map) && sizeof($map) > 0) {
//     foreach ($map as $key => $value) {
//         $menu = str_replace("\\", '/', $path . $key . 'config/menu.php');
//         if (file_exists($menu)) {
//             @include($menu);
//         }
//     }
// }

// if (isset($HmvcMenu) && $HmvcMenu != null && sizeof($HmvcMenu) > 0) {
//     ksort($HmvcMenu);
// }

$jsonpath = $this->config->item('BASE_PATH') . '/menu.json';
// pr($jsonpath,1);
if(file_exists($jsonpath)){
    $HmvcMenu = json_decode(file_get_contents($jsonpath),true);
    // pr($json,1);
}else{
    echo "No Menu Json Found";
    exit;
}

// pr($HmvcMenu,1);
?>
<div class="xp-leftbar">
    <div class="xp-sidebar">
        <div class="xp-logobar text-center">
            <a href="<?= base_url() ?>" class="xp-logo"><img src="<?= get_image("setting", $setting->logo, "list", "url") ?>" class="img-fluid" alt="logo" style="max-width: 75% !important;"></a>
        </div>
        <div class="xp-navigationbar">
            <ul class="xp-vertical-menu">
                <li class="<?php echo (($this->uri->segment(1) == 'dashboard') ? "active" : null) ?>">
                    <a href="<?= base_url("dashboard/home/index") ?>">
                        <i class="icon-speedometer"></i>
                        <span class="menu-title">Dashboard</span>
                    </a>
                </li>
                <?php
                foreach ($HmvcMenu as $moduleName => $moduleData) {
                    if ($this->permission->module($moduleName)->access()) {
                ?>
                        <li class="<?php echo (($this->uri->segment(1) == $moduleName) ? "active" : null) ?>">
                            <a href="javaScript:void();">
                                <?= isset($moduleData['icon']) ? $moduleData['icon'] : '' ?>
                                <span class="menu-title"><?= display($moduleName) ?></span>
                                <i class="icon-arrow-right pull-right"></i>
                            </a>
                            <ul class="xp-vertical-submenu">
                                <?php
                                foreach ($moduleData as $groupLabel => $label) {
                                    if ($groupLabel != 'icon') {
                                        if ((isset($label['controller']) && $label['controller'] != null) && ($label['method'] != null)) {
                                            if ($this->permission->check_label($groupLabel)->access()) {
                                ?>
                                                <li class="<?php echo (($this->uri->segment(1) == $moduleName && $this->uri->segment(2) == $label['controller']) ? "active" : null) ?>">
                                                    <a href="<?php echo base_url($moduleName . "/" . $label['controller'] . "/" . $label['method']) ?>">
                                                        <?= display($label['controller']) ?>
                                                    </a>
                                                </li>
                                <?php
                                            }
                                        }
                                    }
                                }
                                ?>
                            </ul>
                        </li>
                <?php
                    }
                }
                ?>
            </ul>
        </div>

    </div>
</div>