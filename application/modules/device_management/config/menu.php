<?php

// module name
$HmvcMenu["device_management"] = array(
    //set icon
    "icon"           => "<i class='icon-globe'></i>",
    "device" => array(
        "controller" => "device",
        "method" => "index",
        "permission" => "create"
    ),
    "device_health" => array(
        "controller" => "device_health",
        "method" => "index",
        "permission" => "create"
    ),
);
