<?php

// module name
$HmvcMenu["jobsite_management"] = array(
    //set icon
    "icon"           => "<i class='icon-globe'></i>",
    "jobsite" => array(
        "controller" => "jobsite",
        "method" => "index",
        "permission" => "create"
    ),
    "jobsite_stage" => array(
        "controller" => "jobsite_stage",
        "method" => "index",
        "permission" => "create"
    ),
    "location" => array(
        "controller" => "location",
        "method" => "index",
        "permission" => "create"
    )
);
