CREATE TABLE `password_log` (
  `iPasswordId` int(11) NOT NULL,
  `iUserId` int(11) DEFAULT NULL,
  `vOldPassword` varchar(50) DEFAULT NULL,
  `vNewPassword` varchar(50) DEFAULT NULL,
  `dtAddedDate` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `password_log` ADD PRIMARY KEY (`iPasswordId`);
ALTER TABLE `password_log` MODIFY `iPasswordId` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `user_master` ADD `dtLastModifiedDate` DATE NULL DEFAULT NULL AFTER `dtConsentDate`, ADD `iForceToChangePassword` TINYINT(1) NOT NULL DEFAULT '0' AFTER `dtLastModifiedDate`;

INSERT INTO menu_master (iMenuId, vMenuName, iParentId, vMenuCode, vMenuUrl, vMenuIcon, vModuleName, dtAddedDate, iAddedBy, dtModifiedDate, iModifiedBy, iRecDeleted) VALUES (NULL, 'jobsite_wise_attendance_reports', NULL, 'jobsite_wise_attendance_reports', NULL, NULL, 'reports', current_timestamp(), NULL, NULL, NULL, '0'), (NULL, 'subcontractor_wise_attendance_reports', NULL, 'subcontractor_wise_attendance_reports', NULL, NULL, 'reports', current_timestamp(), NULL, NULL, NULL, '0');

ALTER TABLE `user_details` CHANGE `vAadharNumber` `vAadharNumber` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL;

ALTER TABLE `user_master` ADD `vVendorName` VARCHAR(70) NULL AFTER `vFullName`;