<?php

declare(strict_types=1);

$DASHBOARD_MENUS = [
    'admin' => [
        ['title' => 'Dashboard', 'items' => ['Overview', 'Students', 'Staff', 'Fees', 'Attendance']],
        ['title' => 'Quick Actions', 'items' => ['Add Student', 'Create Invoice', 'Mark Attendance']],
        ['title' => 'Notifications', 'items' => ['Pending Fees', 'Upcoming Exams', 'Leaves']],
        ['title' => 'Settings', 'items' => ['Institute Profile', 'Academic Year', 'Fees Settings', 'Grading & Exams', 'Roles & Permissions', 'Account Settings', 'Rules & Regulations', 'Backup & Restore']],
        ['title' => 'Academic', 'items' => ['Classes', 'All Classes', 'Add New', 'Sections Management', 'Subjects', 'Classes With Subject', 'Assign Subjects', 'Subject Categories']],
        ['title' => 'Students', 'items' => ['All Students', 'Add New', 'Attendance', 'Admission', 'Promotion', 'ID Cards', 'Behaviour Logs', 'Class Report', 'Manage Login']],
        ['title' => 'Employees', 'items' => ['All Employees', 'Add New', 'Attendance', 'Payroll', 'ID Cards', 'Job Letters', 'Manage Login']],
        ['title' => 'Finance', 'items' => ['Fees', 'Generate Invoice', 'Collect Fees', 'Fees Paid Slip', 'Fees Defaulters', 'Fee Reports', 'Delete Fees', 'Accounts', 'Add Income', 'Add Expense', 'Account Statement', 'Cash Book', 'Ledger Book', 'Financial Reports', 'Payroll', 'Pay Salary', 'Salary Paid Slip', 'Salary Report', 'Salary Reports', 'Allowances & Deductions']],
        ['title' => 'Exams', 'items' => ['Create Exam', 'Exam Schedule', 'Add Marks', 'Result Card', 'Result Sheet']],
        ['title' => 'Reports', 'items' => ['Progress Reports', 'Students', 'Employees', 'Attendance Reports', 'Fees Reports', 'Accounts Reports', 'Exam Reports', 'Custom Reports']],
        ['title' => 'Certificates', 'items' => ['Generate Certificate']],
        ['title' => 'Transport', 'items' => ['Vehicle List', 'Driver Info', 'Routes']],
        ['title' => 'Hostel', 'items' => ['Hostel List', 'Room Management', 'Assign Students']],
        ['title' => 'Account', 'items' => ['Log out']],
    ],
    'teacher' => [
        ['title' => 'Dashboard', 'items' => ['Overview', 'Classes', 'Students', 'Attendance', 'Notifications', 'Pending Assignments', 'Upcoming Exams', 'My Classes']],
        ['title' => 'Classes', 'items' => ['All Classes Assigned', 'Class Students', 'Timetable']],
        ['title' => 'Attendance', 'items' => ['Mark Attendance', 'Attendance Report', 'Per Class', 'Per Student']],
        ['title' => 'Exams & Grades', 'items' => ['Create Marks', 'Exam Schedule', 'Result Card', 'Result Sheet']],
        ['title' => 'Assignments', 'items' => ['Add Homework', 'View Submissions', 'Grade Submissions']],
        ['title' => 'Account', 'items' => ['View Profile', 'Update Profile', 'Change Password', 'Logout']],
    ],
    'student' => [
        ['title' => 'Dashboard', 'items' => ['Overview', 'Attendance', 'Upcoming Exams', 'Pending Fees']],
        ['title' => 'My Classes', 'items' => ['View Classes', 'Subjects', 'Timetable']],
        ['title' => 'Attendance', 'items' => ['My Attendance Report']],
        ['title' => 'Exams & Results', 'items' => ['Exam Schedule', 'My Results']],
        ['title' => 'Assignments', 'items' => ['View Assigned Homework', 'Submit Homework']],
        ['title' => 'Fees', 'items' => ['Pending Fees', 'Download Fee Slip', 'Online Payment']],
        ['title' => 'Account', 'items' => ['View Profile', 'Update Profile', 'Change Password', 'Logout']],
    ],
];
