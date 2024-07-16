<?php

// module name
$HmvcMenu["master"] = array(
    //set icon
    "icon"           => "<i class='icon-globe'></i>",
    "static_pages" => array(
        "controller" => "static_pages",
        "method" => "index",
        "permission" => "create"
    ),
    "system_emails" => array(
        "controller" => "system_emails",
        "method" => "index",
        "permission" => "create"
    ),
    "country" => array(
        "controller" => "country",
        "method" => "index",
        "permission" => "create"
    ),
    "state" => array(
        "controller" => "state",
        "method" => "index",
        "permission" => "create"
    ),
    "city" => array(
        "controller" => "city",
        "method" => "index",
        "permission" => "create"
    ),
);
