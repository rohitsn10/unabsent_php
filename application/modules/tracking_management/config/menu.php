<?php

// module name
$HmvcMenu["tracking_management"] = array(
    //set icon
    "icon"           => "<i class='icon-globe'></i>",
    "tracking" => array(
        "controller" => "tracking",
        "method" => "index",
        "permission" => "create"
    ),
    "tracking_log" => array(
        "controller" => "tracking_log",
        "method" => "index",
        "permission" => "create"
    ),
);
