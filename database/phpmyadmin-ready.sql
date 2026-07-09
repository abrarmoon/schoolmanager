-- =====================================================
-- School Management System - phpMyAdmin Ready Script
-- Complete Schema + Demo Data (Ready to Copy-Paste)
-- =====================================================

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `attendance`, `payments`, `marks`, `exams`, `invoices`, `teacher_subjects`, `class_subjects`, `students`, `teachers`, `subjects`, `sections`, `classes`, `users`, `roles`, `employees`;
SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================
-- ROLES TABLE
-- =====================================================
CREATE TABLE `roles` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(50) NOT NULL UNIQUE,
  `description` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- USERS TABLE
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
-- CLASSES TABLE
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
-- SECTIONS TABLE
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
-- SUBJECTS TABLE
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
-- CLASS-SUBJECTS MAPPING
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
-- TEACHERS TABLE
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
-- TEACHER-SUBJECTS ASSIGNMENT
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
-- STUDENTS TABLE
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
-- ATTENDANCE TABLE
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
-- EXAMS TABLE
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
-- MARKS TABLE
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
-- INVOICES TABLE (FEES)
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
-- PAYMENTS TABLE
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
-- EMPLOYEES TABLE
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

-- INSERT ROLES
INSERT INTO `roles` (`name`, `description`) VALUES
('Admin', 'Administrator with full system access'),
('Teacher', 'Teacher can manage attendance, marks, and classes'),
('Student', 'Student can view results, fees, and attendance'),
('Parent', 'Parent can monitor child progress');

-- INSERT ADMIN USER
INSERT INTO `users` (`role_id`, `username`, `email`, `password_hash`, `full_name`) VALUES
(1, 'admin', 'admin@school.local', MD5('password123'), 'System Administrator');

-- INSERT 5 TEACHER USERS
INSERT INTO `users` (`role_id`, `username`, `email`, `password_hash`, `full_name`) VALUES
(2, 'rajesh_kumar', 'rajesh@school.local', MD5('password123'), 'Rajesh Kumar'),
(2, 'priya_sharma', 'priya@school.local', MD5('password123'), 'Priya Sharma'),
(2, 'amitabh_singh', 'amitabh@school.local', MD5('password123'), 'Amitabh Singh'),
(2, 'deepika_malhotra', 'deepika@school.local', MD5('password123'), 'Deepika Malhotra'),
(2, 'vikram_patel', 'vikram@school.local', MD5('password123'), 'Vikram Patel');

-- INSERT 50 STUDENT USERS
INSERT INTO `users` (`role_id`, `username`, `email`, `password_hash`, `full_name`) VALUES
(3, 'student_001', 'student001@school.local', MD5('password123'), 'Aarjun Desai'),
(3, 'student_002', 'student002@school.local', MD5('password123'), 'Bhavna Singh'),
(3, 'student_003', 'student003@school.local', MD5('password123'), 'Chirag Reddy'),
(3, 'student_004', 'student004@school.local', MD5('password123'), 'Disha Verma'),
(3, 'student_005', 'student005@school.local', MD5('password123'), 'Eshaan Nair'),
(3, 'student_006', 'student006@school.local', MD5('password123'), 'Falguni Patel'),
(3, 'student_007', 'student007@school.local', MD5('password123'), 'Gaurav Mehta'),
(3, 'student_008', 'student008@school.local', MD5('password123'), 'Hiya Gupta'),
(3, 'student_009', 'student009@school.local', MD5('password123'), 'Ishan Chopra'),
(3, 'student_010', 'student010@school.local', MD5('password123'), 'Jiya Saxena'),
(3, 'student_011', 'student011@school.local', MD5('password123'), 'Karan Pandey'),
(3, 'student_012', 'student012@school.local', MD5('password123'), 'Leena Kapoor'),
(3, 'student_013', 'student013@school.local', MD5('password123'), 'Manish Yadav'),
(3, 'student_014', 'student014@school.local', MD5('password123'), 'Nidhi Bhat'),
(3, 'student_015', 'student015@school.local', MD5('password123'), 'Omkar Joshi'),
(3, 'student_016', 'student016@school.local', MD5('password123'), 'Pooja Goel'),
(3, 'student_017', 'student017@school.local', MD5('password123'), 'Quadri Ahmed'),
(3, 'student_018', 'student018@school.local', MD5('password123'), 'Riya Iyer'),
(3, 'student_019', 'student019@school.local', MD5('password123'), 'Sanjay Kumar'),
(3, 'student_020', 'student020@school.local', MD5('password123'), 'Tanya Modi'),
(3, 'student_021', 'student021@school.local', MD5('password123'), 'Uday Singh'),
(3, 'student_022', 'student022@school.local', MD5('password123'), 'Vedangi Rao'),
(3, 'student_023', 'student023@school.local', MD5('password123'), 'Windy Desai'),
(3, 'student_024', 'student024@school.local', MD5('password123'), 'Xavier Fernandes'),
(3, 'student_025', 'student025@school.local', MD5('password123'), 'Yara Khan'),
(3, 'student_026', 'student026@school.local', MD5('password123'), 'Zainab Malik'),
(3, 'student_027', 'student027@school.local', MD5('password123'), 'Ashok Menon'),
(3, 'student_028', 'student028@school.local', MD5('password123'), 'Bhumika Das'),
(3, 'student_029', 'student029@school.local', MD5('password123'), 'Chintan Sinha'),
(3, 'student_030', 'student030@school.local', MD5('password123'), 'Devika Roy'),
(3, 'student_031', 'student031@school.local', MD5('password123'), 'Esha Bose'),
(3, 'student_032', 'student032@school.local', MD5('password123'), 'Farhan Siddiqui'),
(3, 'student_033', 'student033@school.local', MD5('password123'), 'Gunjan Arora'),
(3, 'student_034', 'student034@school.local', MD5('password123'), 'Harsh Verma'),
(3, 'student_035', 'student035@school.local', MD5('password123'), 'Ishita Bhang'),
(3, 'student_036', 'student036@school.local', MD5('password123'), 'Jatin Puri'),
(3, 'student_037', 'student037@school.local', MD5('password123'), 'Kashvi Menon'),
(3, 'student_038', 'student038@school.local', MD5('password123'), 'Laxmi Thakur'),
(3, 'student_039', 'student039@school.local', MD5('password123'), 'Madhav Kulkarni'),
(3, 'student_040', 'student040@school.local', MD5('password123'), 'Neha Sharma'),
(3, 'student_041', 'student041@school.local', MD5('password123'), 'Ojas Nambiar'),
(3, 'student_042', 'student042@school.local', MD5('password123'), 'Prateek Singh'),
(3, 'student_043', 'student043@school.local', MD5('password123'), 'Qasim Hussain'),
(3, 'student_044', 'student044@school.local', MD5('password123'), 'Riddhima Jain'),
(3, 'student_045', 'student045@school.local', MD5('password123'), 'Sameer Tandon'),
(3, 'student_046', 'student046@school.local', MD5('password123'), 'Tanvi Kapadia'),
(3, 'student_047', 'student047@school.local', MD5('password123'), 'Ujjwal Bhattacharya'),
(3, 'student_048', 'student048@school.local', MD5('password123'), 'Varun Mishra'),
(3, 'student_049', 'student049@school.local', MD5('password123'), 'Wajeeha Ansari'),
(3, 'student_050', 'student050@school.local', MD5('password123'), 'Yuvraj Reddy');

-- INSERT CLASSES (1-10)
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

-- INSERT SECTIONS (A & B for each class)
INSERT INTO `sections` (`class_id`, `section_name`, `strength`) VALUES
(1, 'A', 25), (1, 'B', 25),
(2, 'A', 25), (2, 'B', 25),
(3, 'A', 25), (3, 'B', 25),
(4, 'A', 25), (4, 'B', 25),
(5, 'A', 25), (5, 'B', 25),
(6, 'A', 25), (6, 'B', 25),
(7, 'A', 25), (7, 'B', 25),
(8, 'A', 25), (8, 'B', 25),
(9, 'A', 25), (9, 'B', 25),
(10, 'A', 25), (10, 'B', 25);

-- INSERT SUBJECTS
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

-- ASSIGN SUBJECTS TO CLASSES
INSERT INTO `class_subjects` (`class_id`, `subject_id`) VALUES
(1,1), (1,2), (1,3), (1,5), (1,6), (1,7),
(2,1), (2,2), (2,3), (2,4), (2,5), (2,6),
(3,1), (3,2), (3,3), (3,4), (3,5), (3,7),
(4,1), (4,2), (4,3), (4,4), (4,5), (4,8),
(5,1), (5,2), (5,3), (5,4), (5,8), (5,7),
(6,1), (6,2), (6,3), (6,4), (6,9), (6,10),
(7,1), (7,2), (7,9), (7,10), (7,11), (7,8),
(8,1), (8,2), (8,9), (8,10), (8,11), (8,4),
(9,1), (9,2), (9,9), (9,10), (9,11), (9,12),
(10,1), (10,2), (10,9), (10,10), (10,11), (10,12);

-- INSERT 5 TEACHERS
INSERT INTO `teachers` (`user_id`, `first_name`, `last_name`, `gender`, `phone`, `qualification`, `specialization`, `experience_years`, `joining_date`) VALUES
(2, 'Rajesh', 'Kumar', 'Male', '9876543210', 'B.Ed', 'English & Mathematics', 12, '2012-06-15'),
(3, 'Priya', 'Sharma', 'Female', '9876543211', 'B.Ed', 'Science & Social Studies', 8, '2016-07-01'),
(4, 'Amitabh', 'Singh', 'Male', '9876543212', 'B.Ed, M.Sc', 'Physics & Mathematics', 10, '2014-06-20'),
(5, 'Deepika', 'Malhotra', 'Female', '9876543213', 'B.Ed', 'Chemistry & Biology', 7, '2017-07-15'),
(6, 'Vikram', 'Patel', 'Male', '9876543214', 'B.Tech, B.Ed', 'Computer Science & IT', 9, '2015-08-10');

-- ASSIGN TEACHERS TO SUBJECTS IN CLASSES
INSERT INTO `teacher_subjects` (`teacher_id`, `subject_id`, `class_id`, `section_id`) VALUES
(1, 1, 1, 1), (1, 2, 1, 2), (1, 1, 2, 3), (1, 2, 2, 4),
(2, 3, 3, 5), (2, 4, 3, 6), (2, 3, 4, 7), (2, 4, 4, 8),
(3, 10, 6, 11), (3, 2, 6, 12), (3, 10, 7, 13), (3, 2, 7, 14),
(4, 9, 8, 15), (4, 11, 8, 16), (4, 9, 9, 17), (4, 11, 9, 18),
(5, 8, 5, 9), (5, 8, 5, 10), (5, 8, 10, 19), (5, 8, 10, 20);

-- INSERT 50 STUDENTS (Distributed across all classes)
INSERT INTO `students` (`user_id`, `class_id`, `section_id`, `first_name`, `last_name`, `date_of_birth`, `gender`, `roll_number`, `admission_number`, `admission_date`, `parent_name`, `parent_phone`, `address`, `city`, `state`) VALUES
(7, 1, 1, 'Aarjun', 'Desai', '2018-05-12', 'Male', '001', 'ADM-001-001', '2023-06-01', 'Suresh Desai', '9000000001', '123 Oak Street', 'Bangalore', 'Karnataka'),
(8, 1, 1, 'Bhavna', 'Singh', '2018-08-24', 'Female', '002', 'ADM-001-002', '2023-06-01', 'Rajendra Singh', '9000000002', '456 Maple Avenue', 'Bangalore', 'Karnataka'),
(9, 1, 1, 'Chirag', 'Reddy', '2018-03-07', 'Male', '003', 'ADM-001-003', '2023-06-01', 'Naresh Reddy', '9000000003', '789 Pine Road', 'Bangalore', 'Karnataka'),
(10, 1, 1, 'Disha', 'Verma', '2018-11-19', 'Female', '004', 'ADM-001-004', '2023-06-01', 'Amit Verma', '9000000004', '321 Birch Lane', 'Bangalore', 'Karnataka'),
(11, 1, 1, 'Eshaan', 'Nair', '2018-02-14', 'Male', '005', 'ADM-001-005', '2023-06-01', 'Vikram Nair', '9000000005', '654 Cedar Court', 'Bangalore', 'Karnataka'),
(12, 1, 2, 'Falguni', 'Patel', '2018-07-28', 'Female', '006', 'ADM-001-006', '2023-06-01', 'Kalpesh Patel', '9000000006', '987 Elm Street', 'Bangalore', 'Karnataka'),
(13, 1, 2, 'Gaurav', 'Mehta', '2018-09-03', 'Male', '007', 'ADM-001-007', '2023-06-01', 'Anil Mehta', '9000000007', '147 Willow Drive', 'Bangalore', 'Karnataka'),
(14, 1, 2, 'Hiya', 'Gupta', '2018-04-15', 'Female', '008', 'ADM-001-008', '2023-06-01', 'Rohit Gupta', '9000000008', '258 Spruce Avenue', 'Bangalore', 'Karnataka'),
(15, 1, 2, 'Ishan', 'Chopra', '2018-10-22', 'Male', '009', 'ADM-001-009', '2023-06-01', 'Sanjay Chopra', '9000000009', '369 Ash Road', 'Bangalore', 'Karnataka'),
(16, 1, 2, 'Jiya', 'Saxena', '2018-06-30', 'Female', '010', 'ADM-001-010', '2023-06-01', 'Nitin Saxena', '9000000010', '741 Poplar Lane', 'Bangalore', 'Karnataka'),
(17, 2, 3, 'Karan', 'Pandey', '2017-08-11', 'Male', '011', 'ADM-002-001', '2023-06-01', 'Ajay Pandey', '9000000011', '852 Alder Street', 'Bangalore', 'Karnataka'),
(18, 2, 3, 'Leena', 'Kapoor', '2017-12-05', 'Female', '012', 'ADM-002-002', '2023-06-01', 'Vikram Kapoor', '9000000012', '963 Larch Avenue', 'Bangalore', 'Karnataka'),
(19, 2, 3, 'Manish', 'Yadav', '2017-01-20', 'Male', '013', 'ADM-002-003', '2023-06-01', 'Ravi Yadav', '9000000013', '159 Chestnut Road', 'Bangalore', 'Karnataka'),
(20, 2, 3, 'Nidhi', 'Bhat', '2017-09-17', 'Female', '014', 'ADM-002-004', '2023-06-01', 'Mohan Bhat', '9000000014', '357 Hickory Lane', 'Bangalore', 'Karnataka'),
(21, 2, 3, 'Omkar', 'Joshi', '2017-03-09', 'Male', '015', 'ADM-002-005', '2023-06-01', 'Deepak Joshi', '9000000015', '456 Juniper Court', 'Bangalore', 'Karnataka'),
(22, 2, 4, 'Pooja', 'Goel', '2017-10-14', 'Female', '016', 'ADM-002-006', '2023-06-01', 'Pavan Goel', '9000000016', '258 Cottonwood Street', 'Bangalore', 'Karnataka'),
(23, 2, 4, 'Quadri', 'Ahmed', '2017-05-22', 'Male', '017', 'ADM-002-007', '2023-06-01', 'Anwar Ahmed', '9000000017', '147 Sycamore Avenue', 'Bangalore', 'Karnataka'),
(24, 2, 4, 'Riya', 'Iyer', '2017-07-08', 'Female', '018', 'ADM-002-008', '2023-06-01', 'Ramesh Iyer', '9000000018', '963 Dogwood Lane', 'Bangalore', 'Karnataka'),
(25, 2, 4, 'Sanjay', 'Kumar', '2017-02-26', 'Male', '019', 'ADM-002-009', '2023-06-01', 'Rajesh Kumar', '9000000019', '741 Magnolia Road', 'Bangalore', 'Karnataka'),
(26, 2, 4, 'Tanya', 'Modi', '2017-11-13', 'Female', '020', 'ADM-002-010', '2023-06-01', 'Nirav Modi', '9000000020', '159 Avocado Street', 'Bangalore', 'Karnataka'),
(27, 3, 5, 'Uday', 'Singh', '2016-06-30', 'Male', '021', 'ADM-003-001', '2023-06-01', 'Harjeet Singh', '9000000021', '357 Walnut Avenue', 'Bangalore', 'Karnataka'),
(28, 3, 5, 'Vedangi', 'Rao', '2016-09-12', 'Female', '022', 'ADM-003-002', '2023-06-01', 'Suhas Rao', '9000000022', '654 Pear Lane', 'Bangalore', 'Karnataka'),
(29, 3, 5, 'Windy', 'Desai', '2016-04-21', 'Male', '023', 'ADM-003-003', '2023-06-01', 'Prakash Desai', '9000000023', '123 Plum Road', 'Bangalore', 'Karnataka'),
(30, 3, 5, 'Xavier', 'Fernandes', '2016-08-07', 'Male', '024', 'ADM-003-004', '2023-06-01', 'Albert Fernandes', '9000000024', '789 Prune Street', 'Bangalore', 'Karnataka'),
(31, 3, 5, 'Yara', 'Khan', '2016-12-19', 'Female', '025', 'ADM-003-005', '2023-06-01', 'Arif Khan', '9000000025', '456 Quince Avenue', 'Bangalore', 'Karnataka'),
(32, 3, 6, 'Zainab', 'Malik', '2016-03-11', 'Female', '026', 'ADM-003-006', '2023-06-01', 'Farah Malik', '9000000026', '321 Raspberry Lane', 'Bangalore', 'Karnataka'),
(33, 3, 6, 'Ashok', 'Menon', '2016-07-25', 'Male', '027', 'ADM-003-007', '2023-06-01', 'Ravi Menon', '9000000027', '654 Strawberry Road', 'Bangalore', 'Karnataka'),
(34, 3, 6, 'Bhumika', 'Das', '2016-05-02', 'Female', '028', 'ADM-003-008', '2023-06-01', 'Subhas Das', '9000000028', '987 Tangerine Street', 'Bangalore', 'Karnataka'),
(35, 3, 6, 'Chintan', 'Sinha', '2016-10-16', 'Male', '029', 'ADM-003-009', '2023-06-01', 'Pranab Sinha', '9000000029', '159 Watermelon Avenue', 'Bangalore', 'Karnataka'),
(36, 3, 6, 'Devika', 'Roy', '2016-01-28', 'Female', '030', 'ADM-003-010', '2023-06-01', 'Soumitra Roy', '9000000030', '753 Apricot Lane', 'Bangalore', 'Karnataka'),
(37, 4, 7, 'Esha', 'Bose', '2015-09-08', 'Female', '031', 'ADM-004-001', '2023-06-01', 'Samir Bose', '9000000031', '852 Banana Road', 'Bangalore', 'Karnataka'),
(38, 4, 7, 'Farhan', 'Siddiqui', '2015-11-14', 'Male', '032', 'ADM-004-002', '2023-06-01', 'Hassan Siddiqui', '9000000032', '741 Blueberry Street', 'Bangalore', 'Karnataka'),
(39, 4, 7, 'Gunjan', 'Arora', '2015-06-30', 'Female', '033', 'ADM-004-003', '2023-06-01', 'Arun Arora', '9000000033', '369 Cherry Avenue', 'Bangalore', 'Karnataka'),
(40, 4, 7, 'Harsh', 'Verma', '2015-04-17', 'Male', '034', 'ADM-004-004', '2023-06-01', 'Ramesh Verma', '9000000034', '258 Date Lane', 'Bangalore', 'Karnataka'),
(41, 4, 7, 'Ishita', 'Bhang', '2015-08-23', 'Female', '035', 'ADM-004-005', '2023-06-01', 'Arjun Bhang', '9000000035', '147 Elderberry Road', 'Bangalore', 'Karnataka'),
(42, 4, 8, 'Jatin', 'Puri', '2015-02-10', 'Male', '036', 'ADM-004-006', '2023-06-01', 'Ashwani Puri', '9000000036', '963 Fig Street', 'Bangalore', 'Karnataka'),
(43, 4, 8, 'Kashvi', 'Menon', '2015-10-05', 'Female', '037', 'ADM-004-007', '2023-06-01', 'Girish Menon', '9000000037', '753 Grape Avenue', 'Bangalore', 'Karnataka'),
(44, 4, 8, 'Laxmi', 'Thakur', '2015-07-12', 'Female', '038', 'ADM-004-008', '2023-06-01', 'Bharat Thakur', '9000000038', '654 Honeydew Lane', 'Bangalore', 'Karnataka'),
(45, 4, 8, 'Madhav', 'Kulkarni', '2015-03-29', 'Male', '039', 'ADM-004-009', '2023-06-01', 'Vishal Kulkarni', '9000000039', '321 Kiwi Road', 'Bangalore', 'Karnataka'),
(46, 4, 8, 'Neha', 'Sharma', '2015-12-06', 'Female', '040', 'ADM-004-010', '2023-06-01', 'Siddhant Sharma', '9000000040', '159 Lemon Street', 'Bangalore', 'Karnataka'),
(47, 5, 9, 'Ojas', 'Nambiar', '2015-01-15', 'Male', '041', 'ADM-005-001', '2023-06-01', 'Madhav Nambiar', '9000000041', '753 Mango Avenue', 'Bangalore', 'Karnataka'),
(48, 5, 9, 'Prateek', 'Singh', '2014-09-22', 'Male', '042', 'ADM-005-002', '2023-06-01', 'Harendra Singh', '9000000042', '369 Nectarine Lane', 'Bangalore', 'Karnataka'),
(49, 5, 9, 'Qasim', 'Hussain', '2014-05-08', 'Male', '043', 'ADM-005-003', '2023-06-01', 'Wasim Hussain', '9000000043', '741 Orange Road', 'Bangalore', 'Karnataka'),
(50, 5, 9, 'Riddhima', 'Jain', '2014-11-30', 'Female', '044', 'ADM-005-004', '2023-06-01', 'Sanjay Jain', '9000000044', '852 Papaya Street', 'Bangalore', 'Karnataka'),
(51, 5, 9, 'Sameer', 'Tandon', '2014-08-17', 'Male', '045', 'ADM-005-005', '2023-06-01', 'Rajat Tandon', '9000000045', '147 Peach Avenue', 'Bangalore', 'Karnataka'),
(52, 5, 10, 'Tanvi', 'Kapadia', '2014-04-25', 'Female', '046', 'ADM-005-006', '2023-06-01', 'Pradeep Kapadia', '9000000046', '258 Pineapple Lane', 'Bangalore', 'Karnataka'),
(53, 5, 10, 'Ujjwal', 'Bhattacharya', '2014-10-11', 'Male', '047', 'ADM-005-007', '2023-06-01', 'Saurav Bhattacharya', '9000000047', '456 Plum Avenue', 'Bangalore', 'Karnataka'),
(54, 5, 10, 'Varun', 'Mishra', '2014-06-03', 'Male', '048', 'ADM-005-008', '2023-06-01', 'Aditya Mishra', '9000000048', '321 Pomegranate Road', 'Bangalore', 'Karnataka'),
(55, 5, 10, 'Wajeeha', 'Ansari', '2014-02-19', 'Female', '049', 'ADM-005-009', '2023-06-01', 'Mohammad Ansari', '9000000049', '654 Raisin Street', 'Bangalore', 'Karnataka'),
(56, 5, 10, 'Yuvraj', 'Reddy', '2014-12-07', 'Male', '050', 'ADM-005-010', '2023-06-01', 'Pavan Reddy', '9000000050', '789 Tangerine Avenue', 'Bangalore', 'Karnataka');

-- INSERT SAMPLE EXAMS
INSERT INTO `exams` (`name`, `description`, `start_date`, `end_date`, `status`) VALUES
('First Term Examination', 'First Term Exams - Q1', '2024-09-01', '2024-09-15', 'completed'),
('Mid Term Examination', 'Mid Term Exams - Q2', '2024-11-01', '2024-11-15', 'completed'),
('Final Term Examination', 'Final Term Exams - Q3', '2025-02-01', '2025-02-15', 'upcoming');

-- =====================================================
-- DONE! Ready for phpMyAdmin Import
-- =====================================================
