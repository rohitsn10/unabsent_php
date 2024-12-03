<?php

// module name
$HmvcMenu["user_management"] = array(
    //set icon
    "icon"           => "<i class='icon-people'></i>",
    "main_contractor" => array(
        "controller" => "main_contractor",
        "method"     => "index",
    ),
    "admin" => array(
        "controller" => "admin",
        "method"     => "index",
    ),
    "users" => array(
        "controller" => "users",
        "method"     => "index",
    ),
    "sub_admin" => array(
        "controller" => "sub_admin",
        "method"     => "index",
    ),
);
