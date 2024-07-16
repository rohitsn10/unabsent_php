<?php

// module name
$HmvcMenu["attendance_reports"] = array(
    //set icon
    "icon"           => "<i class='icon-docs'></i>",
    "jobsite_wise_attendance_reports" => array(
        "controller" => "jobsite_wise_attendance_reports",
        "method" => "index",
        "permission" => "create"
    ),
    "subcontractor_wise_attendance_reports_export" => array(
        "controller" => "subcontractor_wise_attendance_reports_export",
        "method" => "index",
        "permission" => "create"
    ),
  
);
