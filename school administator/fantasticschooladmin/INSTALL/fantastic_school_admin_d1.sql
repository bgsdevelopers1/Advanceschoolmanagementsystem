-- SQLite / Cloudflare D1 Schema & Seed Data for Fantastic School Admin (asms)

CREATE TABLE IF NOT EXISTS `branch` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `Name` TEXT NOT NULL,
  `AccountNumber` TEXT NOT NULL
);

INSERT OR IGNORE INTO `branch` (`id`, `Name`, `AccountNumber`) VALUES
(1, 'Equity Bank', '351672718822'),
(2, 'KCB Bank', '98262891719');

CREATE TABLE IF NOT EXISTS `classattendance` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `Subject` INTEGER NOT NULL,
  `Student` INTEGER NOT NULL,
  `RegNo` INTEGER DEFAULT NULL,
  `Class` INTEGER DEFAULT NULL,
  `Stream` INTEGER DEFAULT NULL,
  `Attended` TEXT DEFAULT NULL,
  `Date` TEXT DEFAULT NULL
);
CREATE INDEX IF NOT EXISTS `idx_classattendance_Subject` ON `classattendance` (`Subject`);
CREATE INDEX IF NOT EXISTS `idx_classattendance_Student` ON `classattendance` (`Student`);

CREATE TABLE IF NOT EXISTS `classes` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `Name` TEXT NOT NULL
);

INSERT OR IGNORE INTO `classes` (`id`, `Name`) VALUES
(1, 'Form One'),
(2, 'Form Two');

CREATE TABLE IF NOT EXISTS `events` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `Name` TEXT NOT NULL,
  `Date` TEXT NOT NULL,
  `Details` TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS `examcategories` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `Name` TEXT NOT NULL
);

INSERT OR IGNORE INTO `examcategories` (`id`, `Name`) VALUES
(1, 'End Term 1');

CREATE TABLE IF NOT EXISTS `examresults` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `student` INTEGER NOT NULL,
  `RegNo` INTEGER DEFAULT NULL,
  `Class` INTEGER DEFAULT NULL,
  `Stream` INTEGER DEFAULT NULL,
  `Category` INTEGER DEFAULT NULL,
  `Subject` INTEGER DEFAULT NULL,
  `Marks` INTEGER NOT NULL,
  `Term` INTEGER NOT NULL,
  `AcademicYear` INTEGER DEFAULT NULL
);
CREATE INDEX IF NOT EXISTS `idx_examresults_student` ON `examresults` (`student`);
CREATE INDEX IF NOT EXISTS `idx_examresults_Category` ON `examresults` (`Category`);
CREATE INDEX IF NOT EXISTS `idx_examresults_Subject` ON `examresults` (`Subject`);
CREATE INDEX IF NOT EXISTS `idx_examresults_Term` ON `examresults` (`Term`);

CREATE TABLE IF NOT EXISTS `feescollection` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `Student` INTEGER NOT NULL,
  `Class` INTEGER DEFAULT NULL,
  `Session` INTEGER NOT NULL,
  `PaidAmount` INTEGER NOT NULL,
  `Balance` INTEGER DEFAULT NULL,
  `Branch` INTEGER NOT NULL,
  `Date` TEXT DEFAULT NULL,
  `Remarks` TEXT DEFAULT NULL
);
CREATE INDEX IF NOT EXISTS `idx_feescollection_Student` ON `feescollection` (`Student`);
CREATE INDEX IF NOT EXISTS `idx_feescollection_Session` ON `feescollection` (`Session`);
CREATE INDEX IF NOT EXISTS `idx_feescollection_Branch` ON `feescollection` (`Branch`);

INSERT OR IGNORE INTO `feescollection` (`id`, `Student`, `Class`, `Session`, `PaidAmount`, `Balance`, `Branch`, `Date`, `Remarks`) VALUES
(1, 1, 1, 1, 1000, 1, 1, '2018-05-02', NULL),
(2, 1, 1, 1, 3000, 1, 2, '2018-05-03', NULL);

CREATE TABLE IF NOT EXISTS `hostels` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `Name` TEXT NOT NULL,
  `Status` TEXT NOT NULL
);

INSERT OR IGNORE INTO `hostels` (`id`, `Name`, `Status`) VALUES
(1, 'Reez', 'Available');

CREATE TABLE IF NOT EXISTS `membership_grouppermissions` (
  `permissionID` INTEGER PRIMARY KEY AUTOINCREMENT,
  `groupID` INTEGER DEFAULT NULL,
  `tableName` TEXT DEFAULT NULL,
  `allowInsert` INTEGER DEFAULT NULL,
  `allowView` INTEGER NOT NULL DEFAULT 0,
  `allowEdit` INTEGER NOT NULL DEFAULT 0,
  `allowDelete` INTEGER NOT NULL DEFAULT 0
);

INSERT OR IGNORE INTO `membership_grouppermissions` (`permissionID`, `groupID`, `tableName`, `allowInsert`, `allowView`, `allowEdit`, `allowDelete`) VALUES
(1, 2, 'students', 1, 3, 3, 3),
(2, 2, 'feescollection', 1, 3, 3, 3),
(3, 2, 'branch', 1, 3, 3, 3),
(4, 2, 'teachers', 1, 3, 3, 3),
(5, 2, 'subjects', 1, 3, 3, 3),
(6, 2, 'classes', 1, 3, 3, 3),
(7, 2, 'streams', 1, 3, 3, 3),
(8, 2, 'hostels', 1, 3, 3, 3),
(9, 2, 'timetable', 1, 3, 3, 3),
(10, 2, 'events', 1, 3, 3, 3),
(11, 2, 'notices', 1, 3, 3, 3),
(12, 2, 'examresults', 1, 3, 3, 3),
(13, 2, 'parents', 1, 3, 3, 3),
(14, 2, 'examcategories', 1, 3, 3, 3),
(15, 2, 'sessions', 1, 3, 3, 3),
(16, 2, 'studentcategories', 1, 3, 3, 3),
(17, 2, 'classattendance', 1, 3, 3, 3),
(18, 2, 'fee_structure', 1, 3, 3, 3),
(19, 2, 'fee_structure', 1, 3, 3, 3),
(20, 2, 'fee_structure', 1, 3, 3, 3),
(21, 2, 'schoolmoney', 1, 3, 3, 3),
(40, 3, 'students', 0, 3, 0, 0),
(41, 3, 'feescollection', 0, 3, 0, 0),
(42, 3, 'branch', 1, 3, 0, 0),
(43, 3, 'teachers', 0, 3, 0, 0),
(44, 3, 'subjects', 0, 3, 0, 0),
(45, 3, 'classes', 0, 3, 0, 0),
(46, 3, 'streams', 0, 3, 0, 0),
(47, 3, 'hostels', 0, 3, 0, 0),
(48, 3, 'timetable', 0, 3, 0, 0),
(49, 3, 'events', 1, 3, 0, 0),
(50, 3, 'notices', 0, 3, 0, 0),
(51, 3, 'examresults', 0, 3, 0, 0),
(52, 3, 'parents', 0, 3, 0, 0),
(53, 3, 'examcategories', 0, 3, 0, 0),
(54, 3, 'sessions', 0, 3, 0, 0),
(55, 3, 'studentcategories', 0, 3, 0, 0),
(56, 3, 'classattendance', 0, 3, 0, 0),
(57, 3, 'schoolmoney', 0, 3, 0, 0);

CREATE TABLE IF NOT EXISTS `membership_groups` (
  `groupID` INTEGER PRIMARY KEY AUTOINCREMENT,
  `name` TEXT DEFAULT NULL,
  `description` TEXT,
  `allowSignup` INTEGER DEFAULT NULL,
  `needsApproval` INTEGER DEFAULT NULL
);

INSERT OR IGNORE INTO `membership_groups` (`groupID`, `name`, `description`, `allowSignup`, `needsApproval`) VALUES
(1, 'anonymous', 'Anonymous group created automatically on 2018-05-02', 0, 0),
(2, 'Admins', 'Admin group created automatically on 2018-05-02', 0, 1),
(3, 'users', 'all test users', 1, 0);

CREATE TABLE IF NOT EXISTS `membership_userpermissions` (
  `permissionID` INTEGER PRIMARY KEY AUTOINCREMENT,
  `memberID` TEXT NOT NULL,
  `tableName` TEXT DEFAULT NULL,
  `allowInsert` INTEGER DEFAULT NULL,
  `allowView` INTEGER NOT NULL DEFAULT 0,
  `allowEdit` INTEGER NOT NULL DEFAULT 0,
  `allowDelete` INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS `membership_userrecords` (
  `recID` INTEGER PRIMARY KEY AUTOINCREMENT,
  `tableName` TEXT DEFAULT NULL,
  `pkValue` TEXT DEFAULT NULL,
  `memberID` TEXT DEFAULT NULL,
  `dateAdded` INTEGER DEFAULT NULL,
  `dateUpdated` INTEGER DEFAULT NULL,
  `groupID` INTEGER DEFAULT NULL
);
CREATE UNIQUE INDEX IF NOT EXISTS `idx_membership_userrecords_tableName_pkValue` ON `membership_userrecords` (`tableName`, `pkValue`);
CREATE INDEX IF NOT EXISTS `idx_membership_userrecords_pkValue` ON `membership_userrecords` (`pkValue`);
CREATE INDEX IF NOT EXISTS `idx_membership_userrecords_tableName` ON `membership_userrecords` (`tableName`);
CREATE INDEX IF NOT EXISTS `idx_membership_userrecords_memberID` ON `membership_userrecords` (`memberID`);
CREATE INDEX IF NOT EXISTS `idx_membership_userrecords_groupID` ON `membership_userrecords` (`groupID`);

INSERT OR IGNORE INTO `membership_userrecords` (`recID`, `tableName`, `pkValue`, `memberID`, `dateAdded`, `dateUpdated`, `groupID`) VALUES
(1, 'classes', '1', 'admin', 1525280850, 1525280850, 2),
(2, 'classes', '2', 'admin', 1525280867, 1525280867, 2),
(3, 'streams', '1', 'admin', 1525280880, 1525280880, 2),
(4, 'streams', '2', 'admin', 1525280893, 1525280893, 2),
(5, 'branch', '1', 'admin', 1525280912, 1525280912, 2),
(6, 'branch', '2', 'admin', 1525280926, 1525280926, 2),
(7, 'sessions', '1', 'admin', 1525280952, 1525314825, 2),
(8, 'fee_structure', '1', 'admin', 1525281199, 1525281199, 2),
(9, 'students', '1', 'admin', 1525281461, 1525306816, 2),
(10, 'feescollection', '1', 'admin', 1525281522, 1525306950, 2),
(11, 'hostels', '1', 'admin', 1525281663, 1525281663, 2),
(12, 'subjects', '1', 'admin', 1525294277, 1525294277, 2),
(13, 'schoolmoney', '1', 'admin', 1525306280, 1525306280, 2),
(14, 'examcategories', '1', 'admin', 1525310012, 1525310012, 2),
(15, 'feescollection', '2', 'admin', 1525314888, 1525314888, 2),
(16, 'teachers', '1', 'admin', 1525315184, 1525315184, 2);

CREATE TABLE IF NOT EXISTS `membership_users` (
  `memberID` TEXT PRIMARY KEY NOT NULL,
  `passMD5` TEXT DEFAULT NULL,
  `email` TEXT DEFAULT NULL,
  `signupDate` TEXT DEFAULT NULL,
  `groupID` INTEGER DEFAULT NULL,
  `isBanned` INTEGER DEFAULT NULL,
  `isApproved` INTEGER DEFAULT NULL,
  `custom1` TEXT,
  `custom2` TEXT,
  `custom3` TEXT,
  `custom4` TEXT,
  `comments` TEXT,
  `pass_reset_key` TEXT DEFAULT NULL,
  `pass_reset_expiry` INTEGER DEFAULT NULL
);
CREATE INDEX IF NOT EXISTS `idx_membership_users_groupID` ON `membership_users` (`groupID`);

INSERT OR IGNORE INTO `membership_users` (`memberID`, `passMD5`, `email`, `signupDate`, `groupID`, `isBanned`, `isApproved`, `custom1`, `custom2`, `custom3`, `custom4`, `comments`, `pass_reset_key`, `pass_reset_expiry`) VALUES
('admin', 'af359ab8f3da5f33ffa01f6736e8c02d', 'ronniengoda@gmail.com', '2018-05-02', 2, 0, 1, NULL, NULL, NULL, NULL, 'Admin member created automatically on 2018-05-02
Record updated automatically on 2018-05-03', NULL, NULL),
('guest', NULL, NULL, '2018-05-02', 1, 0, 1, NULL, NULL, NULL, NULL, 'Anonymous member created automatically on 2018-05-02', NULL, NULL),
('kelvin', 'bdf0a027d5e138c2428f5acd68d7d600', 'kevo@gmail.com', '2018-05-03', 3, 0, 1, '', '', '', '', 'member signed up through the registration form.', NULL, NULL);

CREATE TABLE IF NOT EXISTS `notices` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `Name` TEXT NOT NULL,
  `Date` TEXT NOT NULL,
  `Details` TEXT NOT NULL,
  `Posted_By` TEXT DEFAULT NULL
);

CREATE TABLE IF NOT EXISTS `parents` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `Name` TEXT NOT NULL,
  `Phone` TEXT NOT NULL,
  `Email` TEXT DEFAULT NULL,
  `HomeAddress` TEXT DEFAULT NULL
);

CREATE TABLE IF NOT EXISTS `schoolmoney` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `Class` INTEGER NOT NULL,
  `Particulars` TEXT NOT NULL,
  `Total` REAL NOT NULL
);
CREATE INDEX IF NOT EXISTS `idx_schoolmoney_Class` ON `schoolmoney` (`Class`);

INSERT OR IGNORE INTO `schoolmoney` (`id`, `Class`, `Particulars`, `Total`) VALUES
(1, 1, 'All fees-15000', 15000.00);

CREATE TABLE IF NOT EXISTS `sessions` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `Year` TEXT NOT NULL,
  `Term` TEXT NOT NULL,
  `status` TEXT DEFAULT NULL
);

INSERT OR IGNORE INTO `sessions` (`id`, `Year`, `Term`, `status`) VALUES
(1, '2018', '2', 'active');

CREATE TABLE IF NOT EXISTS `streams` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `Name` TEXT NOT NULL
);

INSERT OR IGNORE INTO `streams` (`id`, `Name`) VALUES
(1, 'East'),
(2, 'Central');

CREATE TABLE IF NOT EXISTS `studentcategories` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `Name` TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS `students` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `FullName` TEXT NOT NULL,
  `Gender` TEXT NOT NULL,
  `DOB` TEXT NOT NULL,
  `Photo` TEXT DEFAULT NULL,
  `RegNo` TEXT NOT NULL,
  `Class` INTEGER NOT NULL,
  `Stream` INTEGER DEFAULT NULL,
  `Hostel` INTEGER DEFAULT NULL,
  `DOJ` TEXT NOT NULL,
  `Category` INTEGER DEFAULT NULL,
  `AcademicYear` INTEGER NOT NULL,
  `TotalFees` INTEGER NOT NULL,
  `AdvanceFees` INTEGER NOT NULL,
  `Balance` INTEGER DEFAULT NULL,
  `Parent` INTEGER DEFAULT NULL
);
CREATE UNIQUE INDEX IF NOT EXISTS `idx_students_RegNo_unique` ON `students` (`RegNo`);
CREATE INDEX IF NOT EXISTS `idx_students_Class` ON `students` (`Class`);
CREATE INDEX IF NOT EXISTS `idx_students_Stream` ON `students` (`Stream`);
CREATE INDEX IF NOT EXISTS `idx_students_Hostel` ON `students` (`Hostel`);
CREATE INDEX IF NOT EXISTS `idx_students_Category` ON `students` (`Category`);
CREATE INDEX IF NOT EXISTS `idx_students_AcademicYear` ON `students` (`AcademicYear`);
CREATE INDEX IF NOT EXISTS `idx_students_TotalFees` ON `students` (`TotalFees`);
CREATE INDEX IF NOT EXISTS `idx_students_Parent` ON `students` (`Parent`);

INSERT OR IGNORE INTO `students` (`id`, `FullName`, `Gender`, `DOB`, `Photo`, `RegNo`, `Class`, `Stream`, `Hostel`, `DOJ`, `Category`, `AcademicYear`, `TotalFees`, `AdvanceFees`, `Balance`, `Parent`) VALUES
(1, 'Wafula Chebukati', 'Male', '1916-01-18', NULL, 'IEBC/2017', 1, 2, 1, '2018-05-02', NULL, 1, 1, 10500, 500, NULL);

CREATE TABLE IF NOT EXISTS `subjects` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `Name` TEXT NOT NULL
);

INSERT OR IGNORE INTO `subjects` (`id`, `Name`) VALUES
(1, 'Tec 104');

CREATE TABLE IF NOT EXISTS `teachers` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `Name` TEXT NOT NULL,
  `Gender` TEXT NOT NULL,
  `Age` INTEGER NOT NULL,
  `Phone` TEXT NOT NULL,
  `Email` TEXT DEFAULT NULL,
  `StaffNumber` INTEGER NOT NULL
);

INSERT OR IGNORE INTO `teachers` (`id`, `Name`, `Gender`, `Age`, `Phone`, `Email`, `StaffNumber`) VALUES
(1, 'Benedict Khayati', 'Male', 55, '078191992', 'bnkhayati@gmail.com', 11);

CREATE TABLE IF NOT EXISTS `timetable` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `Time_Table` TEXT NOT NULL,
  `Class` INTEGER NOT NULL,
  `Stream` INTEGER DEFAULT NULL
);
CREATE INDEX IF NOT EXISTS `idx_timetable_Class` ON `timetable` (`Class`);
CREATE INDEX IF NOT EXISTS `idx_timetable_Stream` ON `timetable` (`Stream`);
