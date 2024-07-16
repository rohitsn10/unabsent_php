<?php

// module name
$HmvcMenu["alerts_management"] = array(
    //set icon
    "icon"           => "<i class='icon-globe'></i>",
    "alerts" => array(
        "controller" => "alerts",
        "method" => "index",
        "permission" => "create"
    ),
    "alert_type" => array(
        "controller" => "alert_type",
        "method" => "index",
        "permission" => "create"
    ),
);
