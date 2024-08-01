<?php

// module name
$HmvcMenu["reports"] = array(
    //set icon
    "icon"           => "<i class='icon-docs'></i>",
    "main_contractor_reports" => array(
        "controller" => "main_contractor_reports",
        "method" => "index",
        "permission" => "create"
    ),
    "contractor_reports" => array(
        "controller" => "contractor_reports",
        "method" => "index",
        "permission" => "create"
    ),
    "users_reports" => array(
        "controller" => "users_reports",
        "method" => "index",
        "permission" => "create"
    ),
    "working_hours_reports" => array(
        "controller" => "working_hours_reports",
        "method" => "index",
        "permission" => "create"
    ),
    "jobsite_user_reports" => array(
        "controller" => "jobsite_user_reports",
        "method" => "index",
        "permission" => "create"
    ),
    "device_reports" => array(
        "controller" => "device_reports",
        "method" => "index",
        "permission" => "create"
    ),
    "jobsite_reports" => array(
        "controller" => "jobsite_reports",
        "method" => "index",
        "permission" => "create"
    ),
    "attendance_reports" => array(
        "controller" => "attendance_reports",
        "method" => "index",
        "permission" => "create"
    ),
    "subcontractor_wise_attendance_reports" => array(
        "controller" => "subcontractor_wise_attendance_reports",
        "method" => "index",
        "permission" => "create"
    ),
    "jobsite_wise_attendance_reports" => array(
        "controller" => "jobsite_wise_attendance_reports",
        "method" => "index",
        "permission" => "create"
    ),
    "usage_reports" => array(
        "controller" => "usage_reports",
        "method" => "index",
        "permission" => "create"
    ),
);
