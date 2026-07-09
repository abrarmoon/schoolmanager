-- =====================================================
-- School Management System - Complete Database Schema
-- With Demo Data Generation
-- =====================================================

SET FOREIGN_KEY_CHECKS = 0;

-- Drop existing tables (for fresh installs)
DROP TABLE IF EXISTS `attendance`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `marks`;
DROP TABLE IF EXISTS `exams`;
DROP TABLE IF EXISTS `invoices`;
DROP TABLE IF EXISTS `teacher_subjects`;
DROP TABLE IF EXISTS `class_subjects`;
DROP TABLE IF EXISTS `students`;
DROP TABLE IF EXISTS `teachers`;
DROP TABLE IF EXISTS `subjects`;
DROP TABLE IF EXISTS `sections`;
DROP TABLE IF EXISTS `classes`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `roles`;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================
-- 1. ROLES TABLE
-- =====================================================
CREATE TABLE `roles` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(50) NOT NULL UNIQUE,
  `description` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 2. USERS TABLE (Login Accounts)
-- =====================================================
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `role_id` INT NOT NULL,
  `username` VARCHAR(100) NOT NULL UNIQUE,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(100),
  `is_active` BOOLEAN DEFAULT 1,
  `last_login` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT,
  INDEX `idx_username` (`username`),
  INDEX `idx_email` (`email`),
  INDEX `idx_role_id` (`role_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 3. CLASSES TABLE
-- =====================================================
CREATE TABLE `classes` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `class_name` VARCHAR(50) NOT NULL UNIQUE,
  `description` TEXT,
  `capacity` INT DEFAULT 50,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_class_name` (`class_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 4. SECTIONS TABLE
-- =====================================================
CREATE TABLE `sections` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `class_id` INT NOT NULL,
  `section_name` VARCHAR(10) NOT NULL,
  `description` TEXT,
  `strength` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  UNIQUE KEY `unique_class_section` (`class_id`, `section_name`),
  INDEX `idx_class_id` (`class_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 5. SUBJECTS TABLE
-- =====================================================
CREATE TABLE `subjects` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL UNIQUE,
  `description` TEXT,
  `code` VARCHAR(20),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 6. CLASS-SUBJECTS MAPPING
-- =====================================================
CREATE TABLE `class_subjects` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `class_id` INT NOT NULL,
  `subject_id` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  UNIQUE KEY `unique_class_subject` (`class_id`, `subject_id`),
  INDEX `idx_class_id` (`class_id`),
  INDEX `idx_subject_id` (`subject_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 7. TEACHERS TABLE
-- =====================================================
CREATE TABLE `teachers` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `first_name` VARCHAR(50) NOT NULL,
  `last_name` VARCHAR(50) NOT NULL,
  `gender` ENUM('Male', 'Female', 'Other') DEFAULT 'Male',
  `date_of_birth` DATE,
  `phone` VARCHAR(20),
  `qualification` VARCHAR(100),
  `specialization` VARCHAR(100),
  `experience_years` INT DEFAULT 0,
  `joining_date` DATE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_first_name` (`first_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 8. TEACHER-SUBJECTS ASSIGNMENT
-- =====================================================
CREATE TABLE `teacher_subjects` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `teacher_id` INT NOT NULL,
  `subject_id` INT NOT NULL,
  `class_id` INT NOT NULL,
  `section_id` INT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE SET NULL,
  UNIQUE KEY `unique_teacher_subject_class` (`teacher_id`, `subject_id`, `class_id`, `section_id`),
  INDEX `idx_teacher_id` (`teacher_id`),
  INDEX `idx_subject_id` (`subject_id`),
  INDEX `idx_class_id` (`class_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 9. STUDENTS TABLE
-- =====================================================
CREATE TABLE `students` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `class_id` INT NOT NULL,
  `section_id` INT NOT NULL,
  `first_name` VARCHAR(50) NOT NULL,
  `last_name` VARCHAR(50) NOT NULL,
  `date_of_birth` DATE,
  `gender` ENUM('Male', 'Female', 'Other') DEFAULT 'Male',
  `roll_number` VARCHAR(20),
  `admission_number` VARCHAR(30) UNIQUE,
  `admission_date` DATE,
  `parent_name` VARCHAR(100),
  `parent_email` VARCHAR(100),
  `parent_phone` VARCHAR(20),
  `address` TEXT,
  `city` VARCHAR(50),
  `state` VARCHAR(50),
  `postal_code` VARCHAR(10),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE RESTRICT,
  FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE RESTRICT,
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_class_id` (`class_id`),
  INDEX `idx_section_id` (`section_id`),
  INDEX `idx_admission_number` (`admission_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 10. ATTENDANCE TABLE
-- =====================================================
CREATE TABLE `attendance` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `class_id` INT NOT NULL,
  `section_id` INT NOT NULL,
  `attendance_date` DATE NOT NULL,
  `status` ENUM('present', 'absent', 'late', 'leave') DEFAULT 'present',
  `remarks` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE,
  UNIQUE KEY `unique_attendance` (`student_id`, `attendance_date`),
  INDEX `idx_student_id` (`student_id`),
  INDEX `idx_attendance_date` (`attendance_date`),
  INDEX `idx_class_id` (`class_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 11. EXAMS TABLE
-- =====================================================
CREATE TABLE `exams` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT,
  `start_date` DATE,
  `end_date` DATE,
  `status` ENUM('upcoming', 'ongoing', 'completed') DEFAULT 'upcoming',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_name` (`name`),
  INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 12. MARKS TABLE
-- =====================================================
CREATE TABLE `marks` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `exam_id` INT NOT NULL,
  `student_id` INT NOT NULL,
  `subject_id` INT NOT NULL,
  `class_id` INT NOT NULL,
  `section_id` INT NOT NULL,
  `obtained_marks` DECIMAL(5,2),
  `total_marks` DECIMAL(5,2) DEFAULT 100,
  `grade` VARCHAR(5),
  `remarks` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE,
  UNIQUE KEY `unique_marks` (`exam_id`, `student_id`, `subject_id`, `class_id`, `section_id`),
  INDEX `idx_student_id` (`student_id`),
  INDEX `idx_exam_id` (`exam_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 13. INVOICES TABLE (Fees)
-- =====================================================
CREATE TABLE `invoices` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `class_id` INT NOT NULL,
  `section_id` INT NOT NULL,
  `invoice_number` VARCHAR(50) UNIQUE NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `description` TEXT,
  `due_date` DATE,
  `status` ENUM('pending', 'paid', 'overdue', 'cancelled') DEFAULT 'pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE,
  INDEX `idx_student_id` (`student_id`),
  INDEX `idx_status` (`status`),
  INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 14. PAYMENTS TABLE
-- =====================================================
CREATE TABLE `payments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `invoice_id` INT,
  `student_id` INT NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `payment_method` ENUM('cash', 'check', 'online', 'bank_transfer') DEFAULT 'cash',
  `transaction_id` VARCHAR(100),
  `paid_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `remarks` TEXT,
  FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE SET NULL,
  FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  INDEX `idx_student_id` (`student_id`),
  INDEX `idx_paid_at` (`paid_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 15. EMPLOYEES TABLE
-- =====================================================
CREATE TABLE `employees` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT,
  `first_name` VARCHAR(50) NOT NULL,
  `last_name` VARCHAR(50) NOT NULL,
  `email` VARCHAR(100),
  `phone` VARCHAR(20),
  `position` VARCHAR(100),
  `department` VARCHAR(100),
  `joining_date` DATE,
  `salary` DECIMAL(10,2),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  INDEX `idx_first_name` (`first_name`),
  INDEX `idx_position` (`position`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- DEMO DATA INSERTION
-- =====================================================

-- =====================================================
-- 1. INSERT ROLES
-- =====================================================
INSERT INTO `roles` (`name`, `description`) VALUES
('Admin', 'Administrator with full system access'),
('Teacher', 'Teacher can manage attendance, marks, and classes'),
('Student', 'Student can view results, fees, and attendance'),
('Parent', 'Parent can monitor child progress');

-- =====================================================
-- 2. INSERT USER ACCOUNTS - ADMIN
-- =====================================================
INSERT INTO `users` (`role_id`, `username`, `email`, `password_hash`, `full_name`, `is_active`) VALUES
(1, 'admin', 'admin@school.local', MD5('admin123'), 'System Administrator', 1);

-- =====================================================
-- 3. INSERT USER ACCOUNTS - TEACHERS (5 Teachers)
-- =====================================================
INSERT INTO `users` (`role_id`, `username`, `email`, `password_hash`, `full_name`, `is_active`) VALUES
(2, 'rajesh_kumar', 'rajesh@school.local', MD5('teacher123'), 'Rajesh Kumar', 1),
(2, 'priya_sharma', 'priya@school.local', MD5('teacher123'), 'Priya Sharma', 1),
(2, 'amitabh_singh', 'amitabh@school.local', MD5('teacher123'), 'Amitabh Singh', 1),
(2, 'deepika_malhotra', 'deepika@school.local', MD5('teacher123'), 'Deepika Malhotra', 1),
(2, 'vikram_patel', 'vikram@school.local', MD5('teacher123'), 'Vikram Patel', 1);

-- =====================================================
-- 4. INSERT CLASSES (Class 1 to 10)
-- =====================================================
INSERT INTO `classes` (`class_name`, `description`, `capacity`) VALUES
('Class 1', 'Primary Section - Grade 1', 50),
('Class 2', 'Primary Section - Grade 2', 50),
('Class 3', 'Primary Section - Grade 3', 50),
('Class 4', 'Primary Section - Grade 4', 50),
('Class 5', 'Primary Section - Grade 5', 50),
('Class 6', 'Secondary Section - Grade 6', 50),
('Class 7', 'Secondary Section - Grade 7', 50),
('Class 8', 'Secondary Section - Grade 8', 50),
('Class 9', 'Secondary Section - Grade 9', 50),
('Class 10', 'Secondary Section - Grade 10', 50);

-- =====================================================
-- 5. INSERT SECTIONS (A & B for each class)
-- =====================================================
INSERT INTO `sections` (`class_id`, `section_name`, `description`, `strength`) VALUES
(1, 'A', 'Section A - Class 1', 25),
(1, 'B', 'Section B - Class 1', 25),
(2, 'A', 'Section A - Class 2', 25),
(2, 'B', 'Section B - Class 2', 25),
(3, 'A', 'Section A - Class 3', 25),
(3, 'B', 'Section B - Class 3', 25),
(4, 'A', 'Section A - Class 4', 25),
(4, 'B', 'Section B - Class 4', 25),
(5, 'A', 'Section A - Class 5', 25),
(5, 'B', 'Section B - Class 5', 25),
(6, 'A', 'Section A - Class 6', 25),
(6, 'B', 'Section B - Class 6', 25),
(7, 'A', 'Section A - Class 7', 25),
(7, 'B', 'Section B - Class 7', 25),
(8, 'A', 'Section A - Class 8', 25),
(8, 'B', 'Section B - Class 8', 25),
(9, 'A', 'Section A - Class 9', 25),
(9, 'B', 'Section B - Class 9', 25),
(10, 'A', 'Section A - Class 10', 25),
(10, 'B', 'Section B - Class 10', 25);

-- =====================================================
-- 6. INSERT SUBJECTS
-- =====================================================
INSERT INTO `subjects` (`name`, `description`, `code`) VALUES
('English', 'English Language and Literature', 'ENG'),
('Mathematics', 'Mathematics and Numeracy', 'MATH'),
('Science', 'General Science', 'SCI'),
('Social Studies', 'History, Geography, Civics', 'SST'),
('Hindi', 'Hindi Language', 'HIN'),
('Physical Education', 'PE and Sports', 'PE'),
('Art & Craft', 'Visual Arts and Creativity', 'ART'),
('Computer Science', 'Information Technology', 'CS'),
('Chemistry', 'Chemistry (Secondary)', 'CHEM'),
('Physics', 'Physics (Secondary)', 'PHY'),
('Biology', 'Biology (Secondary)', 'BIO'),
('Economics', 'Economics (Secondary)', 'ECO');

-- =====================================================
-- 7. ASSIGN SUBJECTS TO CLASSES (5-6 subjects each)
-- =====================================================
INSERT INTO `class_subjects` (`class_id`, `subject_id`) VALUES
-- Class 1
(1, 1), (1, 2), (1, 3), (1, 5), (1, 6), (1, 7),
-- Class 2
(2, 1), (2, 2), (2, 3), (2, 4), (2, 5), (2, 6),
-- Class 3
(3, 1), (3, 2), (3, 3), (3, 4), (3, 5), (3, 7),
-- Class 4
(4, 1), (4, 2), (4, 3), (4, 4), (4, 5), (4, 8),
-- Class 5
(5, 1), (5, 2), (5, 3), (5, 4), (5, 8), (5, 7),
-- Class 6
(6, 1), (6, 2), (6, 3), (6, 4), (6, 9), (6, 10),
-- Class 7
(7, 1), (7, 2), (7, 9), (7, 10), (7, 11), (7, 8),
-- Class 8
(8, 1), (8, 2), (8, 9), (8, 10), (8, 11), (8, 4),
-- Class 9
(9, 1), (9, 2), (9, 9), (9, 10), (9, 11), (9, 12),
-- Class 10
(10, 1), (10, 2), (10, 9), (10, 10), (10, 11), (10, 12);

-- =====================================================
-- 8. INSERT TEACHERS WITH DETAILS
-- =====================================================
INSERT INTO `teachers` (`user_id`, `first_name`, `last_name`, `gender`, `date_of_birth`, `phone`, `qualification`, `specialization`, `experience_years`, `joining_date`) VALUES
(2, 'Rajesh', 'Kumar', 'Male', '1985-03-15', '9876543210', 'B.Ed', 'English & Mathematics', 12, '2012-06-15'),
(3, 'Priya', 'Sharma', 'Female', '1990-07-22', '9876543211', 'B.Ed', 'Science & Social Studies', 8, '2016-07-01'),
(4, 'Amitabh', 'Singh', 'Male', '1988-11-10', '9876543212', 'B.Ed, M.Sc', 'Physics & Mathematics', 10, '2014-06-20'),
(5, 'Deepika', 'Malhotra', 'Female', '1992-02-28', '9876543213', 'B.Ed', 'Chemistry & Biology', 7, '2017-07-15'),
(6, 'Vikram', 'Patel', 'Male', '1987-09-05', '9876543214', 'B.Tech, B.Ed', 'Computer Science & IT', 9, '2015-08-10');

-- =====================================================
-- 9. ASSIGN TEACHERS TO SUBJECTS IN CLASSES
-- =====================================================
INSERT INTO `teacher_subjects` (`teacher_id`, `subject_id`, `class_id`, `section_id`) VALUES
-- Rajesh Kumar (Teacher 1) - English & Math
(1, 1, 1, 1), (1, 2, 1, 2), (1, 1, 2, 3), (1, 2, 2, 4),
-- Priya Sharma (Teacher 2) - Science & Social Studies
(2, 3, 3, 5), (2, 4, 3, 6), (2, 3, 4, 7), (2, 4, 4, 8),
-- Amitabh Singh (Teacher 3) - Physics & Mathematics
(3, 10, 6, 11), (3, 2, 6, 12), (3, 10, 7, 13), (3, 2, 7, 14),
-- Deepika Malhotra (Teacher 4) - Chemistry & Biology
(4, 9, 8, 15), (4, 11, 8, 16), (4, 9, 9, 17), (4, 11, 9, 18),
-- Vikram Patel (Teacher 5) - Computer Science
(5, 8, 5, 9), (5, 8, 5, 10), (5, 8, 10, 19), (5, 8, 10, 20);

-- =====================================================
-- 10. INSERT 50 STUDENTS WITH USER ACCOUNTS
-- =====================================================
-- Student User Accounts
INSERT INTO `users` (`role_id`, `username`, `email`, `password_hash`, `full_name`, `is_active`) VALUES
-- Class 1 & 2 Students (10 students)
(3, 'student_001', 'student001@school.local', MD5('student123'), 'Aarjun Desai', 1),
(3, 'student_002', 'student002@school.local', MD5('student123'), 'Bhavna Singh', 1),
(3, 'student_003', 'student003@school.local', MD5('student123'), 'Chirag Reddy', 1),
(3, 'student_004', 'student004@school.local', MD5('student123'), 'Disha Verma', 1),
(3, 'student_005', 'student005@school.local', MD5('student123'), 'Eshaan Nair', 1),
(3, 'student_006', 'student006@school.local', MD5('student123'), 'Falguni Patel', 1),
(3, 'student_007', 'student007@school.local', MD5('student123'), 'Gaurav Mehta', 1),
(3, 'student_008', 'student008@school.local', MD5('student123'), 'Hiya Gupta', 1),
(3, 'student_009', 'student009@school.local', MD5('student123'), 'Ishan Chopra', 1),
(3, 'student_010', 'student010@school.local', MD5('student123'), 'Jiya Saxena', 1),
-- Class 3 & 4 Students (10 students)
(3, 'student_011', 'student011@school.local', MD5('student123'), 'Karan Pandey', 1),
(3, 'student_012', 'student012@school.local', MD5('student123'), 'Leena Kapoor', 1),
(3, 'student_013', 'student013@school.local', MD5('student123'), 'Manish Yadav', 1),
(3, 'student_014', 'student014@school.local', MD5('student123'), 'Nidhi Bhat', 1),
(3, 'student_015', 'student015@school.local', MD5('student123'), 'Omkar Joshi', 1),
(3, 'student_016', 'student016@school.local', MD5('student123'), 'Pooja Goel', 1),
(3, 'student_017', 'student017@school.local', MD5('student123'), 'Quadri Ahmed', 1),
(3, 'student_018', 'student018@school.local', MD5('student123'), 'Riya Iyer', 1),
(3, 'student_019', 'student019@school.local', MD5('student123'), 'Sanjay Kumar', 1),
(3, 'student_020', 'student020@school.local', MD5('student123'), 'Tanya Modi', 1),
-- Class 5 & 6 Students (10 students)
(3, 'student_021', 'student021@school.local', MD5('student123'), 'Uday Singh', 1),
(3, 'student_022', 'student022@school.local', MD5('student123'), 'Vedangi Rao', 1),
(3, 'student_023', 'student023@school.local', MD5('student123'), 'Windy Desai', 1),
(3, 'student_024', 'student024@school.local', MD5('student123'), 'Xavier Fernandes', 1),
(3, 'student_025', 'student025@school.local', MD5('student123'), 'Yara Khan', 1),
(3, 'student_026', 'student026@school.local', MD5('student123'), 'Zainab Malik', 1),
(3, 'student_027', 'student027@school.local', MD5('student123'), 'Ashok Menon', 1),
(3, 'student_028', 'student028@school.local', MD5('student123'), 'Bhumika Das', 1),
(3, 'student_029', 'student029@school.local', MD5('student123'), 'Chintan Sinha', 1),
(3, 'student_030', 'student030@school.local', MD5('student123'), 'Devika Roy', 1),
-- Class 7 & 8 Students (10 students)
(3, 'student_031', 'student031@school.local', MD5('student123'), 'Esha Bose', 1),
(3, 'student_032', 'student032@school.local', MD5('student123'), 'Farhan Siddiqui', 1),
(3, 'student_033', 'student033@school.local', MD5('student123'), 'Gunjan Arora', 1),
(3, 'student_034', 'student034@school.local', MD5('student123'), 'Harsh Verma', 1),
(3, 'student_035', 'student035@school.local', MD5('student123'), 'Ishita Bhang', 1),
(3, 'student_036', 'student036@school.local', MD5('student123'), 'Jatin Puri', 1),
(3, 'student_037', 'student037@school.local', MD5('student123'), 'Kashvi Menon', 1),
(3, 'student_038', 'student038@school.local', MD5('student123'), 'Laxmi Thakur', 1),
(3, 'student_039', 'student039@school.local', MD5('student123'), 'Madhav Kulkarni', 1),
(3, 'student_040', 'student040@school.local', MD5('student123'), 'Neha Sharma', 1),
-- Class 9 & 10 Students (10 students)
(3, 'student_041', 'student041@school.local', MD5('student123'), 'Ojas Nambiar', 1),
(3, 'student_042', 'student042@school.local', MD5('student123'), 'Prateek Singh', 1),
(3, 'student_043', 'student043@school.local', MD5('student123'), 'Qasim Hussain', 1),
(3, 'student_044', 'student044@school.local', MD5('student123'), 'Riddhima Jain', 1),
(3, 'student_045', 'student045@school.local', MD5('student123'), 'Sameer Tandon', 1),
(3, 'student_046', 'student046@school.local', MD5('student123'), 'Tanvi Kapadia', 1),
(3, 'student_047', 'student047@school.local', MD5('student123'), 'Ujjwal Bhattacharya', 1),
(3, 'student_048', 'student048@school.local', MD5('student123'), 'Varun Mishra', 1),
(3, 'student_049', 'student049@school.local', MD5('student123'), 'Wajeeha Ansari', 1),
(3, 'student_050', 'student050@school.local', MD5('student123'), 'Yuvraj Reddy', 1);

-- =====================================================
-- 11. INSERT STUDENT RECORDS (Distributed across classes)
-- =====================================================
INSERT INTO `students` (`user_id`, `class_id`, `section_id`, `first_name`, `last_name`, `date_of_birth`, `gender`, `roll_number`, `admission_number`, `admission_date`, `parent_name`, `parent_email`, `parent_phone`, `address`, `city`, `state`, `postal_code`) VALUES
-- Class 1, Section A (5 students)
(7, 1, 1, 'Aarjun', 'Desai', '2018-05-12', 'Male', '001', 'ADM-001-001', '2023-06-01', 'Suresh Desai', 'suresh.desai@email.com', '9000000001', '123 Oak Street', 'Bangalore', 'Karnataka', '560001'),
(8, 1, 1, 'Bhavna', 'Singh', '2018-08-24', 'Female', '002', 'ADM-001-002', '2023-06-01', 'Rajendra Singh', 'rajendra.singh@email.com', '9000000002', '456 Maple Avenue', 'Bangalore', 'Karnataka', '560002'),
(9, 1, 1, 'Chirag', 'Reddy', '2018-03-07', 'Male', '003', 'ADM-001-003', '2023-06-01', 'Naresh Reddy', 'naresh.reddy@email.com', '9000000003', '789 Pine Road', 'Bangalore', 'Karnataka', '560003'),
(10, 1, 1, 'Disha', 'Verma', '2018-11-19', 'Female', '004', 'ADM-001-004', '2023-06-01', 'Amit Verma', 'amit.verma@email.com', '9000000004', '321 Birch Lane', 'Bangalore', 'Karnataka', '560004'),
(11, 1, 1, 'Eshaan', 'Nair', '2018-02-14', 'Male', '005', 'ADM-001-005', '2023-06-01', 'Vikram Nair', 'vikram.nair@email.com', '9000000005', '654 Cedar Court', 'Bangalore', 'Karnataka', '560005'),
-- Class 1, Section B (5 students)
(12, 1, 2, 'Falguni', 'Patel', '2018-07-28', 'Female', '006', 'ADM-001-006', '2023-06-01', 'Kalpesh Patel', 'kalpesh.patel@email.com', '9000000006', '987 Elm Street', 'Bangalore', 'Karnataka', '560006'),
(13, 1, 2, 'Gaurav', 'Mehta', '2018-09-03', 'Male', '007', 'ADM-001-007', '2023-06-01', 'Anil Mehta', 'anil.mehta@email.com', '9000000007', '147 Willow Drive', 'Bangalore', 'Karnataka', '560007'),
(14, 1, 2, 'Hiya', 'Gupta', '2018-04-15', 'Female', '008', 'ADM-001-008', '2023-06-01', 'Rohit Gupta', 'rohit.gupta@email.com', '9000000008', '258 Spruce Avenue', 'Bangalore', 'Karnataka', '560008'),
(15, 1, 2, 'Ishan', 'Chopra', '2018-10-22', 'Male', '009', 'ADM-001-009', '2023-06-01', 'Sanjay Chopra', 'sanjay.chopra@email.com', '9000000009', '369 Ash Road', 'Bangalore', 'Karnataka', '560009'),
(16, 1, 2, 'Jiya', 'Saxena', '2018-06-30', 'Female', '010', 'ADM-001-010', '2023-06-01', 'Nitin Saxena', 'nitin.saxena@email.com', '9000000010', '741 Poplar Lane', 'Bangalore', 'Karnataka', '560010'),
-- Class 2, Section A (5 students)
(17, 2, 3, 'Karan', 'Pandey', '2017-08-11', 'Male', '011', 'ADM-002-001', '2023-06-01', 'Ajay Pandey', 'ajay.pandey@email.com', '9000000011', '852 Alder Street', 'Bangalore', 'Karnataka', '560011'),
(18, 2, 3, 'Leena', 'Kapoor', '2017-12-05', 'Female', '012', 'ADM-002-002', '2023-06-01', 'Vikram Kapoor', 'vikram.kapoor@email.com', '9000000012', '963 Larch Avenue', 'Bangalore', 'Karnataka', '560012'),
(19, 2, 3, 'Manish', 'Yadav', '2017-01-20', 'Male', '013', 'ADM-002-003', '2023-06-01', 'Ravi Yadav', 'ravi.yadav@email.com', '9000000013', '159 Chestnut Road', 'Bangalore', 'Karnataka', '560013'),
(20, 2, 3, 'Nidhi', 'Bhat', '2017-09-17', 'Female', '014', 'ADM-002-004', '2023-06-01', 'Mohan Bhat', 'mohan.bhat@email.com', '9000000014', '357 Hickory Lane', 'Bangalore', 'Karnataka', '560014'),
(21, 2, 3, 'Omkar', 'Joshi', '2017-03-09', 'Male', '015', 'ADM-002-005', '2023-06-01', 'Deepak Joshi', 'deepak.joshi@email.com', '9000000015', '456 Juniper Court', 'Bangalore', 'Karnataka', '560015'),
-- Class 2, Section B (5 students)
(22, 2, 4, 'Pooja', 'Goel', '2017-10-14', 'Female', '016', 'ADM-002-006', '2023-06-01', 'Pavan Goel', 'pavan.goel@email.com', '9000000016', '258 Cottonwood Street', 'Bangalore', 'Karnataka', '560016'),
(23, 2, 4, 'Quadri', 'Ahmed', '2017-05-22', 'Male', '017', 'ADM-002-007', '2023-06-01', 'Anwar Ahmed', 'anwar.ahmed@email.com', '9000000017', '147 Sycamore Avenue', 'Bangalore', 'Karnataka', '560017'),
(24, 2, 4, 'Riya', 'Iyer', '2017-07-08', 'Female', '018', 'ADM-002-008', '2023-06-01', 'Ramesh Iyer', 'ramesh.iyer@email.com', '9000000018', '963 Dogwood Lane', 'Bangalore', 'Karnataka', '560018'),
(25, 2, 4, 'Sanjay', 'Kumar', '2017-02-26', 'Male', '019', 'ADM-002-009', '2023-06-01', 'Rajesh Kumar', 'rajesh.kumar@email.com', '9000000019', '741 Magnolia Road', 'Bangalore', 'Karnataka', '560019'),
(26, 2, 4, 'Tanya', 'Modi', '2017-11-13', 'Female', '020', 'ADM-002-010', '2023-06-01', 'Nirav Modi', 'nirav.modi@email.com', '9000000020', '159 Avocado Street', 'Bangalore', 'Karnataka', '560020'),
-- Class 3, Section A (5 students)
(27, 3, 5, 'Uday', 'Singh', '2016-06-30', 'Male', '021', 'ADM-003-001', '2023-06-01', 'Harjeet Singh', 'harjeet.singh@email.com', '9000000021', '357 Walnut Avenue', 'Bangalore', 'Karnataka', '560021'),
(28, 3, 5, 'Vedangi', 'Rao', '2016-09-12', 'Female', '022', 'ADM-003-002', '2023-06-01', 'Suhas Rao', 'suhas.rao@email.com', '9000000022', '654 Pear Lane', 'Bangalore', 'Karnataka', '560022'),
(29, 3, 5, 'Windy', 'Desai', '2016-04-21', 'Male', '023', 'ADM-003-003', '2023-06-01', 'Prakash Desai', 'prakash.desai@email.com', '9000000023', '123 Plum Road', 'Bangalore', 'Karnataka', '560023'),
(30, 3, 5, 'Xavier', 'Fernandes', '2016-08-07', 'Male', '024', 'ADM-003-004', '2023-06-01', 'Albert Fernandes', 'albert.fernandes@email.com', '9000000024', '789 Prune Street', 'Bangalore', 'Karnataka', '560024'),
(31, 3, 5, 'Yara', 'Khan', '2016-12-19', 'Female', '025', 'ADM-003-005', '2023-06-01', 'Arif Khan', 'arif.khan@email.com', '9000000025', '456 Quince Avenue', 'Bangalore', 'Karnataka', '560025'),
-- Class 3, Section B (5 students)
(32, 3, 6, 'Zainab', 'Malik', '2016-03-11', 'Female', '026', 'ADM-003-006', '2023-06-01', 'Farah Malik', 'farah.malik@email.com', '9000000026', '321 Raspberry Lane', 'Bangalore', 'Karnataka', '560026'),
(33, 3, 6, 'Ashok', 'Menon', '2016-07-25', 'Male', '027', 'ADM-003-007', '2023-06-01', 'Ravi Menon', 'ravi.menon@email.com', '9000000027', '654 Strawberry Road', 'Bangalore', 'Karnataka', '560027'),
(34, 3, 6, 'Bhumika', 'Das', '2016-05-02', 'Female', '028', 'ADM-003-008', '2023-06-01', 'Subhas Das', 'subhas.das@email.com', '9000000028', '987 Tangerine Street', 'Bangalore', 'Karnataka', '560028'),
(35, 3, 6, 'Chintan', 'Sinha', '2016-10-16', 'Male', '029', 'ADM-003-009', '2023-06-01', 'Pranab Sinha', 'pranab.sinha@email.com', '9000000029', '159 Watermelon Avenue', 'Bangalore', 'Karnataka', '560029'),
(36, 3, 6, 'Devika', 'Roy', '2016-01-28', 'Female', '030', 'ADM-003-010', '2023-06-01', 'Soumitra Roy', 'soumitra.roy@email.com', '9000000030', '753 Apricot Lane', 'Bangalore', 'Karnataka', '560030'),
-- Class 4, Section A (5 students)
(37, 4, 7, 'Esha', 'Bose', '2015-09-08', 'Female', '031', 'ADM-004-001', '2023-06-01', 'Samir Bose', 'samir.bose@email.com', '9000000031', '852 Banana Road', 'Bangalore', 'Karnataka', '560031'),
(38, 4, 7, 'Farhan', 'Siddiqui', '2015-11-14', 'Male', '032', 'ADM-004-002', '2023-06-01', 'Hassan Siddiqui', 'hassan.siddiqui@email.com', '9000000032', '741 Blueberry Street', 'Bangalore', 'Karnataka', '560032'),
(39, 4, 7, 'Gunjan', 'Arora', '2015-06-30', 'Female', '033', 'ADM-004-003', '2023-06-01', 'Arun Arora', 'arun.arora@email.com', '9000000033', '369 Cherry Avenue', 'Bangalore', 'Karnataka', '560033'),
(40, 4, 7, 'Harsh', 'Verma', '2015-04-17', 'Male', '034', 'ADM-004-004', '2023-06-01', 'Ramesh Verma', 'ramesh.verma@email.com', '9000000034', '258 Date Lane', 'Bangalore', 'Karnataka', '560034'),
(41, 4, 7, 'Ishita', 'Bhang', '2015-08-23', 'Female', '035', 'ADM-004-005', '2023-06-01', 'Arjun Bhang', 'arjun.bhang@email.com', '9000000035', '147 Elderberry Road', 'Bangalore', 'Karnataka', '560035'),
-- Class 4, Section B (5 students)
(42, 4, 8, 'Jatin', 'Puri', '2015-02-10', 'Male', '036', 'ADM-004-006', '2023-06-01', 'Ashwani Puri', 'ashwani.puri@email.com', '9000000036', '963 Fig Street', 'Bangalore', 'Karnataka', '560036'),
(43, 4, 8, 'Kashvi', 'Menon', '2015-10-05', 'Female', '037', 'ADM-004-007', '2023-06-01', 'Girish Menon', 'girish.menon@email.com', '9000000037', '753 Grape Avenue', 'Bangalore', 'Karnataka', '560037'),
(44, 4, 8, 'Laxmi', 'Thakur', '2015-07-12', 'Female', '038', 'ADM-004-008', '2023-06-01', 'Bharat Thakur', 'bharat.thakur@email.com', '9000000038', '654 Honeydew Lane', 'Bangalore', 'Karnataka', '560038'),
(45, 4, 8, 'Madhav', 'Kulkarni', '2015-03-29', 'Male', '039', 'ADM-004-009', '2023-06-01', 'Vishal Kulkarni', 'vishal.kulkarni@email.com', '9000000039', '321 Kiwi Road', 'Bangalore', 'Karnataka', '560039'),
(46, 4, 8, 'Neha', 'Sharma', '2015-12-06', 'Female', '040', 'ADM-004-010', '2023-06-01', 'Siddhant Sharma', 'siddhant.sharma@email.com', '9000000040', '159 Lemon Street', 'Bangalore', 'Karnataka', '560040'),
-- Class 5, Section A (5 students)
(47, 5, 9, 'Ojas', 'Nambiar', '2015-01-15', 'Male', '041', 'ADM-005-001', '2023-06-01', 'Madhav Nambiar', 'madhav.nambiar@email.com', '9000000041', '753 Mango Avenue', 'Bangalore', 'Karnataka', '560041'),
(48, 5, 9, 'Prateek', 'Singh', '2014-09-22', 'Male', '042', 'ADM-005-002', '2023-06-01', 'Harendra Singh', 'harendra.singh@email.com', '9000000042', '369 Nectarine Lane', 'Bangalore', 'Karnataka', '560042'),
(49, 5, 9, 'Qasim', 'Hussain', '2014-05-08', 'Male', '043', 'ADM-005-003', '2023-06-01', 'Wasim Hussain', 'wasim.hussain@email.com', '9000000043', '741 Orange Road', 'Bangalore', 'Karnataka', '560043'),
(50, 5, 9, 'Riddhima', 'Jain', '2014-11-30', 'Female', '044', 'ADM-005-004', '2023-06-01', 'Sanjay Jain', 'sanjay.jain@email.com', '9000000044', '852 Papaya Street', 'Bangalore', 'Karnataka', '560044'),
(51, 5, 9, 'Sameer', 'Tandon', '2014-08-17', 'Male', '045', 'ADM-005-005', '2023-06-01', 'Rajat Tandon', 'rajat.tandon@email.com', '9000000045', '147 Peach Avenue', 'Bangalore', 'Karnataka', '560045'),
-- Class 5, Section B (5 students)
(52, 5, 10, 'Tanvi', 'Kapadia', '2014-04-25', 'Female', '046', 'ADM-005-006', '2023-06-01', 'Pradeep Kapadia', 'pradeep.kapadia@email.com', '9000000046', '258 Pineapple Lane', 'Bangalore', 'Karnataka', '560046'),
(53, 5, 10, 'Ujjwal', 'Bhattacharya', '2014-10-11', 'Male', '047', 'ADM-005-007', '2023-06-01', 'Saurav Bhattacharya', 'saurav.bhattacharya@email.com', '9000000047', '456 Plum Avenue', 'Bangalore', 'Karnataka', '560047'),
(54, 5, 10, 'Varun', 'Mishra', '2014-06-03', 'Male', '048', 'ADM-005-008', '2023-06-01', 'Aditya Mishra', 'aditya.mishra@email.com', '9000000048', '321 Pomegranate Road', 'Bangalore', 'Karnataka', '560048'),
(55, 5, 10, 'Wajeeha', 'Ansari', '2014-02-19', 'Female', '049', 'ADM-005-009', '2023-06-01', 'Mohammad Ansari', 'mohammad.ansari@email.com', '9000000049', '654 Raisin Street', 'Bangalore', 'Karnataka', '560049'),
(56, 5, 10, 'Yuvraj', 'Reddy', '2014-12-07', 'Male', '050', 'ADM-005-010', '2023-06-01', 'Pavan Reddy', 'pavan.reddy@email.com', '9000000050', '789 Tangerine Avenue', 'Bangalore', 'Karnataka', '560050');

-- =====================================================
-- 12. INSERT SAMPLE EXAMS
-- =====================================================
INSERT INTO `exams` (`name`, `description`, `start_date`, `end_date`, `status`) VALUES
('First Term Examination', 'First Term Exams - Q1', '2024-09-01', '2024-09-15', 'completed'),
('Mid Term Examination', 'Mid Term Exams - Q2', '2024-11-01', '2024-11-15', 'completed'),
('Final Term Examination', 'Final Term Exams - Q3', '2025-02-01', '2025-02-15', 'upcoming'),
('Summer Revision Test', 'Summer Revision Test', '2025-04-01', '2025-04-10', 'upcoming'),
('Pre-Board Examination', 'Pre-Board Exams for Class 10', '2025-01-10', '2025-01-25', 'upcoming');

-- =====================================================
-- 13. INSERT SAMPLE MARKS
-- =====================================================
-- Sample marks for one exam across multiple students (First Term)
INSERT INTO `marks` (`exam_id`, `student_id`, `subject_id`, `class_id`, `section_id`, `obtained_marks`, `total_marks`, `grade`) VALUES
(1, 1, 1, 1, 1, 85, 100, 'A'),
(1, 1, 2, 1, 1, 78, 100, 'B'),
(1, 2, 1, 1, 1, 92, 100, 'A+'),
(1, 2, 2, 1, 1, 88, 100, 'A'),
(1, 3, 1, 1, 1, 70, 100, 'B'),
(1, 3, 2, 1, 1, 75, 100, 'B'),
(1, 4, 1, 1, 1, 95, 100, 'A+'),
(1, 4, 2, 1, 1, 91, 100, 'A+'),
(1, 5, 1, 1, 1, 82, 100, 'A'),
(1, 5, 2, 1, 1, 79, 100, 'B');

-- =====================================================
-- 14. INSERT SAMPLE INVOICES (Fees)
-- =====================================================
INSERT INTO `invoices` (`student_id`, `class_id`, `section_id`, `invoice_number`, `amount`, `description`, `due_date`, `status`) VALUES
(1, 1, 1, 'INV-2025-001', 5000, 'February 2025 Fees', '2025-02-28', 'pending'),
(2, 1, 1, 'INV-2025-002', 5000, 'February 2025 Fees', '2025-02-28', 'paid'),
(3, 1, 1, 'INV-2025-003', 5000, 'February 2025 Fees', '2025-02-28', 'paid'),
(4, 1, 1, 'INV-2025-004', 5000, 'February 2025 Fees', '2025-02-28', 'pending'),
(5, 1, 1, 'INV-2025-005', 5000, 'February 2025 Fees', '2025-02-28', 'paid'),
(6, 1, 2, 'INV-2025-006', 5000, 'February 2025 Fees', '2025-02-28', 'pending'),
(7, 1, 2, 'INV-2025-007', 5000, 'February 2025 Fees', '2025-02-28', 'paid'),
(8, 1, 2, 'INV-2025-008', 5000, 'February 2025 Fees', '2025-02-28', 'paid'),
(9, 1, 2, 'INV-2025-009', 5000, 'February 2025 Fees', '2025-02-28', 'pending'),
(10, 1, 2, 'INV-2025-010', 5000, 'February 2025 Fees', '2025-02-28', 'paid');

-- =====================================================
-- 15. INSERT SAMPLE PAYMENTS
-- =====================================================
INSERT INTO `payments` (`invoice_id`, `student_id`, `amount`, `payment_method`, `transaction_id`, `paid_at`, `remarks`) VALUES
(2, 2, 5000, 'cash', 'TXN-2025-001', '2025-02-05 10:30:00', 'Paid in full'),
(3, 3, 5000, 'bank_transfer', 'TXN-2025-002', '2025-02-04 14:15:00', 'Bank transfer'),
(5, 5, 5000, 'check', 'TXN-2025-003', '2025-02-06 09:00:00', 'Check number CHQ-001'),
(7, 7, 5000, 'online', 'TXN-2025-004', '2025-02-03 16:45:00', 'Online payment via Paytm'),
(8, 8, 5000, 'cash', 'TXN-2025-005', '2025-02-02 11:30:00', 'Paid in full');

-- =====================================================
-- 16. INSERT SAMPLE ATTENDANCE
-- =====================================================
INSERT INTO `attendance` (`student_id`, `class_id`, `section_id`, `attendance_date`, `status`) VALUES
-- Today's attendance (assuming current date)
(1, 1, 1, CURDATE(), 'present'),
(2, 1, 1, CURDATE(), 'present'),
(3, 1, 1, CURDATE(), 'absent'),
(4, 1, 1, CURDATE(), 'present'),
(5, 1, 1, CURDATE(), 'late'),
(6, 1, 2, CURDATE(), 'present'),
(7, 1, 2, CURDATE(), 'present'),
(8, 1, 2, CURDATE(), 'present'),
(9, 1, 2, CURDATE(), 'absent'),
(10, 1, 2, CURDATE(), 'present'),
-- Yesterday's attendance
(1, 1, 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'present'),
(2, 1, 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'present'),
(3, 1, 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'present'),
(4, 1, 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'present'),
(5, 1, 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'present'),
(6, 1, 2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'present'),
(7, 1, 2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'present'),
(8, 1, 2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'absent'),
(9, 1, 2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'present'),
(10, 1, 2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'present');

-- =====================================================
-- 17. INSERT SAMPLE EMPLOYEES (Non-teaching staff)
-- =====================================================
INSERT INTO `employees` (`first_name`, `last_name`, `email`, `phone`, `position`, `department`, `joining_date`, `salary`) VALUES
('Surender', 'Kumar', 'surender@school.local', '9876543220', 'Office Manager', 'Administration', '2020-01-15', 25000),
('Meera', 'Singh', 'meera@school.local', '9876543221', 'Accountant', 'Finance', '2021-03-20', 28000),
('Afsal', 'Hussain', 'afsal@school.local', '9876543222', 'Librarian', 'Library', '2019-07-10', 22000),
('Priya', 'Deshmukh', 'priya.d@school.local', '9876543223', 'Administrative Assistant', 'Administration', '2022-05-01', 18000),
('Rajesh', 'Tripathi', 'rajesh.t@school.local', '9876543224', 'IT Technician', 'IT Department', '2022-11-15', 24000);

-- =====================================================
-- SET AUTO_INCREMENT COUNTERS (Optional)
-- =====================================================
-- Adjust these values if you plan to add more records manually
ALTER TABLE `roles` AUTO_INCREMENT = 5;
ALTER TABLE `users` AUTO_INCREMENT = 57;
ALTER TABLE `classes` AUTO_INCREMENT = 11;
ALTER TABLE `sections` AUTO_INCREMENT = 21;
ALTER TABLE `subjects` AUTO_INCREMENT = 13;
ALTER TABLE `teachers` AUTO_INCREMENT = 6;
ALTER TABLE `students` AUTO_INCREMENT = 51;
ALTER TABLE `exams` AUTO_INCREMENT = 6;

-- =====================================================
-- VERIFICATION QUERIES (For Testing)
-- =====================================================
-- Uncomment to verify inserted data:

-- SELECT COUNT(*) as total_roles FROM roles;
-- SELECT COUNT(*) as total_users FROM users;
-- SELECT COUNT(*) as total_students FROM students;
-- SELECT COUNT(*) as total_classes FROM classes;
-- SELECT COUNT(*) as total_teachers FROM teachers;
-- SELECT COUNT(*) as total_submissions FROM attendance WHERE attendance_date = CURDATE();
-- SELECT COUNT(*) as total_pending_invoices FROM invoices WHERE status = 'pending';

-- =====================================================
-- END OF SQL SCRIPT
-- =====================================================
