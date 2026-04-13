-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 11, 2026 at 06:37 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `rejohn_sql_learning`
--

-- --------------------------------------------------------

--
-- Table structure for table `challenges`
--

CREATE TABLE `challenges` (
  `challenge_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `description` text NOT NULL,
  `difficulty` enum('easy','medium','hard') NOT NULL,
  `expected_rows` int(11) DEFAULT NULL,
  `expected_query` text DEFAULT NULL,
  `expected_result_hash` char(64) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `challenges`
--

INSERT INTO `challenges` (`challenge_id`, `title`, `description`, `difficulty`, `expected_rows`, `expected_query`, `expected_result_hash`, `is_active`, `created_by`, `created_at`) VALUES
(1, 'All Students', 'Show every column from the students table.', 'easy', 5, 'SELECT * FROM students;', NULL, 1, NULL, '2026-03-07 17:54:17'),
(2, 'All Subjects', 'Show every column from the subjects table.', 'easy', 3, 'SELECT * FROM subjects;', NULL, 1, NULL, '2026-03-07 17:54:17'),
(3, 'First and Last Names', 'Show only the first name and last name of all students.', 'easy', 5, 'SELECT first_name, last_name FROM students;', NULL, 1, NULL, '2026-03-07 17:54:17'),
(4, 'How Many Students?', 'Count how many students are in the school.', 'easy', 1, 'SELECT COUNT(*) FROM students;', NULL, 1, NULL, '2026-03-07 17:54:17'),
(5, 'How Many Subjects?', 'Count how many subjects are offered.', 'easy', 1, 'SELECT COUNT(*) FROM subjects;', NULL, 1, NULL, '2026-03-07 17:54:17'),
(6, 'Computer Science Students', 'Find all students who are taking Computer Science.', 'easy', 2, 'SELECT * FROM students WHERE course = \"Computer Science\";', NULL, 1, NULL, '2026-03-07 17:54:17'),
(7, 'Second Year Students', 'Find all students in year level 2.', 'easy', 2, 'SELECT * FROM students WHERE year_level = 2;', NULL, 1, NULL, '2026-03-07 17:54:17'),
(8, 'Good Grades', 'Show all grades that are 2.0 or lower (lower is better).', 'easy', 5, 'SELECT * FROM grades WHERE grade <= 2.0;', NULL, 1, NULL, '2026-03-07 17:54:17'),
(9, 'Subject Names Only', 'List just the names of all subjects.', 'easy', 3, 'SELECT subject_name FROM subjects;', NULL, 1, NULL, '2026-03-07 17:54:17'),
(10, 'Enrollment Count', 'Count how many enrollments there are.', 'easy', 1, 'SELECT COUNT(*) FROM enrollments;', NULL, 1, NULL, '2026-03-07 17:54:17'),
(11, 'Insert a New Student', 'Add a new student: first name \"Alex\", last name \"Tan\", course \"Computer Science\", year level 1.', 'medium', 1, 'INSERT INTO students (first_name, last_name, course, year_level) VALUES (\"Alex\", \"Tan\", \"Computer Science\", 1);', NULL, 1, NULL, '2026-03-07 17:54:17'),
(12, 'Insert a New Subject', 'Add a new subject: name \"Machine Learning\", units 3.', 'medium', 1, 'INSERT INTO subjects (subject_name, units) VALUES (\"Machine Learning\", 3);', NULL, 1, NULL, '2026-03-07 17:54:17'),
(13, 'Insert an Enrollment', 'Enroll student with student_id = 1 in subject_id = 3.', 'medium', 1, 'INSERT INTO enrollments (student_id, subject_id) VALUES (1, 3);', NULL, 1, NULL, '2026-03-07 17:54:17'),
(14, 'Insert a Grade', 'Give student_id = 1 a grade of 1.5 in subject_id = 3.', 'medium', 1, 'INSERT INTO grades (student_id, subject_id, grade) VALUES (1, 3, 1.5);', NULL, 1, NULL, '2026-03-07 17:54:17'),
(15, 'Update a Student\'s Year', 'Change the year of student_id = 2 to 4.', 'medium', 1, 'UPDATE students SET year_level = 4 WHERE student_id = 2;', NULL, 1, NULL, '2026-03-07 17:54:17'),
(16, 'Update a Subject\'s Units', 'Change the units of subject_id = 2 to 4.', 'medium', 1, 'UPDATE subjects SET units = 4 WHERE subject_id = 2;', NULL, 1, NULL, '2026-03-07 17:54:17'),
(17, 'Update a Grade', 'Change the grade of grade_id = 5 to 2.0.', 'medium', 1, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5;', NULL, 1, NULL, '2026-03-07 17:54:17'),
(18, 'Delete a Student', 'Remove the student with student_id = 5. (Because of foreign keys, their grades and enrollments will also be deleted.)', 'medium', 1, 'DELETE FROM students WHERE student_id = 5;', NULL, 1, NULL, '2026-03-07 17:54:17'),
(19, 'Delete a Subject', 'Remove the subject with subject_id = 3. Related grades and enrollments will also vanish.', 'medium', 1, 'DELETE FROM subjects WHERE subject_id = 3;', NULL, 1, NULL, '2026-03-07 17:54:17'),
(20, 'Delete a Grade', 'Remove the grade with grade_id = 2.', 'medium', 1, 'DELETE FROM grades WHERE grade_id = 2;', NULL, 1, NULL, '2026-03-07 17:54:17'),
(21, 'Students with Their Grades', 'Show each student\'s first name, last name, and their grade. (Join students and grades.)', 'hard', 8, 'SELECT students.first_name, students.last_name, grades.grade FROM students JOIN grades ON students.student_id = grades.student_id;', NULL, 1, NULL, '2026-03-07 17:54:17'),
(22, 'Subjects and Their Grades', 'Show each subject name and the grade given. (Join subjects with grades.)', 'hard', 8, 'SELECT subjects.subject_name, grades.grade FROM subjects JOIN grades ON subjects.subject_id = grades.subject_id;', NULL, 1, NULL, '2026-03-07 17:54:17'),
(23, 'Average Grade per Student', 'For each student, show their first name, last name, and average grade.', 'hard', 5, 'SELECT students.first_name, students.last_name, AVG(grades.grade) AS avg_grade FROM students JOIN grades ON students.student_id = grades.student_id GROUP BY students.student_id;', NULL, 1, NULL, '2026-03-07 17:54:17'),
(24, 'Highest Grade Overall', 'What is the best (lowest number) grade in the whole school?', 'hard', 1, 'SELECT MIN(grade) FROM grades;', NULL, 1, NULL, '2026-03-07 17:54:17'),
(25, 'Students with No Grades', 'Find students who have not received any grade yet. (Use LEFT JOIN and check for NULL.)', 'hard', 0, 'SELECT students.* FROM students LEFT JOIN grades ON students.student_id = grades.student_id WHERE grades.grade_id IS NULL;', NULL, 1, NULL, '2026-03-07 17:54:17'),
(26, 'Students in Multiple Subjects', 'Find students who are enrolled in more than one subject. Show student_id and count.', 'hard', 4, 'SELECT student_id, COUNT(*) FROM enrollments GROUP BY student_id HAVING COUNT(*) > 1;', NULL, 1, NULL, '2026-03-07 17:54:17'),
(27, 'Total Units per Student', 'Calculate the total number of units each student is enrolled in (based on subjects they have grades for).', 'hard', 5, 'SELECT students.first_name, students.last_name, SUM(subjects.units) AS total_units FROM students JOIN grades ON students.student_id = grades.student_id JOIN subjects ON grades.subject_id = subjects.subject_id GROUP BY students.student_id;', NULL, 1, NULL, '2026-03-07 17:54:17'),
(28, 'Students with a Low Grade', 'Find students who have at least one grade below 2.0 (i.e., grade > 2.0).', 'hard', 3, 'SELECT DISTINCT students.* FROM students JOIN grades ON students.student_id = grades.student_id WHERE grades.grade > 2.0;', NULL, 1, NULL, '2026-03-07 17:54:17'),
(29, 'Top Student by Average', 'Find the student (first and last name) with the highest average grade (lowest number). Show the average.', 'hard', 1, 'SELECT students.first_name, students.last_name, AVG(grades.grade) AS avg_grade FROM students JOIN grades ON students.student_id = grades.student_id GROUP BY students.student_id ORDER BY avg_grade ASC LIMIT 1;', NULL, 1, NULL, '2026-03-07 17:54:17'),
(30, 'Subject with Highest Average Grade', 'Which subject has the best average grade? Show the subject name and average.', 'hard', 1, 'SELECT subjects.subject_name, AVG(grades.grade) AS avg_grade FROM subjects JOIN grades ON subjects.subject_id = grades.subject_id GROUP BY subjects.subject_id ORDER BY avg_grade ASC LIMIT 1;', NULL, 1, NULL, '2026-03-07 17:54:17'),
(32, 'Students', 'Find the student name john', 'easy', 1, 'SELECT * FROM students WHERE name = \'John\'', NULL, 1, 5, '2026-04-09 15:49:40');

-- --------------------------------------------------------

--
-- Table structure for table `challenge_progress`
--

CREATE TABLE `challenge_progress` (
  `progress_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `challenge_id` int(11) NOT NULL,
  `completed` tinyint(1) DEFAULT 0,
  `completed_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `challenge_progress`
--

INSERT INTO `challenge_progress` (`progress_id`, `user_id`, `challenge_id`, `completed`, `completed_at`) VALUES
(3, 1, 1, 1, '2026-03-07 17:59:24'),
(4, 1, 11, 1, '2026-03-08 08:26:55'),
(5, 1, 17, 1, '2026-03-08 08:28:09'),
(6, 1, 15, 1, '2026-03-08 08:48:56'),
(7, 1, 2, 1, '2026-03-08 08:50:01'),
(8, 1, 16, 1, '2026-03-08 09:04:51'),
(9, 1, 13, 1, '2026-03-08 09:38:06'),
(10, 2, 17, 1, '2026-03-08 13:08:46'),
(11, 2, 15, 1, '2026-03-08 13:09:31'),
(12, 1, 19, 1, '2026-03-19 15:58:01'),
(13, 3, 11, 1, '2026-03-19 16:03:58'),
(14, 3, 16, 1, '2026-03-19 16:05:05'),
(15, 3, 1, 1, '2026-03-19 16:44:09'),
(16, 3, 2, 1, '2026-03-19 16:44:53'),
(17, 3, 17, 1, '2026-03-19 16:45:17'),
(18, 1, 5, 1, '2026-03-20 07:40:40'),
(19, 1, 14, 1, '2026-03-20 07:42:41'),
(20, 1, 12, 1, '2026-03-20 07:43:24'),
(21, 1, 3, 1, '2026-03-21 08:41:34'),
(22, 1, 9, 1, '2026-04-02 11:41:52'),
(23, 1, 20, 1, '2026-04-02 12:44:02'),
(24, 1, 23, 1, '2026-04-02 12:44:23'),
(25, 1, 26, 1, '2026-04-02 12:45:07'),
(27, 7, 1, 1, '2026-04-09 14:10:28'),
(28, 7, 2, 1, '2026-04-09 14:32:42'),
(29, 10, 1, 1, '2026-04-09 15:33:44');

-- --------------------------------------------------------

--
-- Table structure for table `enrollments`
--

CREATE TABLE `enrollments` (
  `enrollment_id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `subject_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `enrollments`
--

INSERT INTO `enrollments` (`enrollment_id`, `student_id`, `subject_id`) VALUES
(1, 1, 1),
(2, 1, 2),
(3, 2, 2),
(4, 2, 3),
(5, 3, 1),
(6, 3, 3),
(7, 4, 1),
(8, 4, 2),
(9, 5, 3);

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

CREATE TABLE `feedback` (
  `feedback_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `category` enum('bug','feature','improvement','other') DEFAULT 'other',
  `rating` tinyint(1) DEFAULT NULL COMMENT '1-5 stars, optional',
  `message` text NOT NULL,
  `status` enum('pending','reviewed','resolved','dismissed') DEFAULT 'pending',
  `admin_notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `resolved_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `grades`
--

CREATE TABLE `grades` (
  `grade_id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `subject_id` int(11) DEFAULT NULL,
  `grade` decimal(5,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `grades`
--

INSERT INTO `grades` (`grade_id`, `student_id`, `subject_id`, `grade`) VALUES
(1, 1, 1, 1.50),
(2, 1, 2, 2.00),
(3, 2, 2, 1.80),
(4, 2, 3, 2.20),
(5, 3, 1, 2.50),
(6, 3, 3, 1.90),
(7, 4, 1, 1.20),
(8, 4, 2, 1.40),
(9, 5, 3, 2.00);

-- --------------------------------------------------------

--
-- Table structure for table `query_logs`
--

CREATE TABLE `query_logs` (
  `log_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `query_text` text NOT NULL,
  `query_type` varchar(20) DEFAULT NULL,
  `execution_time_ms` int(11) DEFAULT NULL,
  `rows_affected` int(11) DEFAULT NULL,
  `executed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `query_logs`
--

INSERT INTO `query_logs` (`log_id`, `user_id`, `query_text`, `query_type`, `execution_time_ms`, `rows_affected`, `executed_at`) VALUES
(1, 1, 'SELECT * FROM students', 'SELECT', 1, 15, '2026-03-07 09:42:05'),
(2, 1, 'SELECT * FROM students', 'SELECT', 0, 15, '2026-03-07 09:42:07'),
(3, 1, 'SELECT * FROM students', 'SELECT', 0, 15, '2026-03-07 09:42:12'),
(4, 1, 'SELECT * FROM students', 'SELECT', 3, 15, '2026-03-07 10:01:25'),
(5, 1, 'SELECT * FROM students', 'SELECT', 1, 15, '2026-03-07 10:01:29'),
(6, 1, 'SELECT * FROM students', 'SELECT', 0, 15, '2026-03-07 10:01:43'),
(7, 1, 'SELECT * FROM students', 'SELECT', 2, 15, '2026-03-07 10:06:53'),
(8, 1, 'SELECT * FROM students', 'SELECT', 1, 15, '2026-03-07 10:06:53'),
(9, 1, 'SELECT * FROM students', 'SELECT', 1, 15, '2026-03-07 10:08:20'),
(10, 1, 'SELECT * FROM students', 'SELECT', 0, 15, '2026-03-07 10:08:21'),
(11, 1, 'SELECT * FROM students', 'SELECT', 1, 15, '2026-03-07 10:10:11'),
(12, 1, 'SELECT * FROM students', 'SELECT', 1, 15, '2026-03-07 10:10:11'),
(13, 1, 'SELECT * FROm students', 'SELECT', 2, 15, '2026-03-07 10:18:36'),
(14, 1, 'SELECT * FROm students', 'SELECT', 1, 15, '2026-03-07 10:18:38'),
(15, 1, 'SELECT * FROM students', 'SELECT', 2, 15, '2026-03-07 13:28:45'),
(16, 1, 'SELECT * FROM students', 'SELECT', 1, 15, '2026-03-07 13:28:46'),
(17, 1, 'SELECT * FROM students', 'SELECT', 2, 5, '2026-03-07 14:05:36'),
(18, 1, 'SELECT * FROM students', 'SELECT', 0, 5, '2026-03-07 14:05:46'),
(19, 1, 'SELECT * FROM students', 'SELECT', 1, 5, '2026-03-07 14:05:52'),
(20, 1, 'SELECT * FROM students', 'SELECT', 0, 5, '2026-03-07 14:06:00'),
(21, 1, 'SELECT * FROM subjects', 'SELECT', 0, 3, '2026-03-07 14:06:13'),
(22, 1, 'SELECT * FROM subjects', 'SELECT', 0, 3, '2026-03-07 14:06:16'),
(23, 1, 'UPDATE students SET year_level = 2', 'UPDATE', 2, 3, '2026-03-07 14:07:57'),
(24, 1, 'UPDATE students SET year_level = 3', 'UPDATE', 3, 5, '2026-03-07 14:08:04'),
(25, 1, 'UPDATE students SET year_level = 3', 'UPDATE', 0, 0, '2026-03-07 14:08:07'),
(26, 1, 'UPDATE students SET year_level = 1', 'UPDATE', 2, 5, '2026-03-07 14:08:09'),
(27, 1, 'UPDATE students SET year_level = 2', 'UPDATE', 3, 5, '2026-03-07 14:08:10'),
(28, 1, 'UPDATE students SET year_level = 3', 'UPDATE', 2, 5, '2026-03-07 14:08:11'),
(29, 1, 'UPDATE students SET year_level = 4', 'UPDATE', 2, 5, '2026-03-07 14:08:12'),
(30, 1, 'UPDATE students SET year_level = 5', 'UPDATE', 1, 5, '2026-03-07 14:08:14'),
(31, 1, 'SELECT * FROM students', 'SELECT', 1, 5, '2026-03-07 14:09:10'),
(32, 1, 'SELECT * FROM students', 'SELECT', 1, 5, '2026-03-07 14:09:11'),
(33, 1, 'UPDATE subjects SET subject_name = \'Rejohn\' WHERE subject_id = 1', 'UPDATE', 4, 1, '2026-03-07 14:18:22'),
(34, 1, 'SELECT * FROM students', 'SELECT', 3, 5, '2026-03-07 15:25:06'),
(35, 1, 'SELECT * FROM students', 'SELECT', 1, 5, '2026-03-07 15:25:08'),
(36, 1, 'UPDATE subjects SET subject_name = \'Rejohn\' WHERE id = 1', 'UPDATE', 18, 1, '2026-03-07 15:25:32'),
(37, 1, 'UPDATE subjects SET subject_name = \'Rejohn\' WHERE id = 1', 'UPDATE', 1, 0, '2026-03-07 15:25:42'),
(38, 1, 'UPDATE subjects SET subject_name = \'Rejohn\' WHERE id = 1', 'UPDATE', 1, 0, '2026-03-07 16:11:15'),
(39, 1, 'SELECT * FROM students', 'SELECT', 1, 5, '2026-03-07 17:54:29'),
(40, 1, 'SELECT * FROM students', 'SELECT', 1, 5, '2026-03-07 17:54:30'),
(41, 1, 'SELECT * FROM students', 'SELECT', 2, 5, '2026-03-07 17:54:45'),
(42, 1, 'SELECT * FROM students', 'SELECT', 1, 5, '2026-03-07 17:55:00'),
(43, 1, 'SELECT * FROM students', 'SELECT', 2, 5, '2026-03-07 17:55:09'),
(44, 1, 'SELECT * FROM students', 'SELECT', 4, 5, '2026-03-07 17:59:22'),
(45, 1, 'SELECT * FROM students', 'SELECT', 1, 5, '2026-03-07 17:59:24'),
(46, 1, 'UPDATE grades SET grade = 2', 'UPDATE', 4, 7, '2026-03-07 18:00:13'),
(47, 1, 'UPDATE grades SET grade = 2.0', 'UPDATE', 0, 0, '2026-03-07 18:00:14'),
(48, 1, 'UPDATE grades SET grade = 2.0 WHERE grade', 'UPDATE', 2, 0, '2026-03-07 18:00:23'),
(49, 1, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 1, 0, '2026-03-07 18:00:31'),
(50, 1, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 1, 0, '2026-03-07 18:00:42'),
(51, 1, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 3, 0, '2026-03-07 18:06:01'),
(52, 1, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 1, 0, '2026-03-07 18:06:03'),
(53, 1, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 1, 0, '2026-03-07 18:06:23'),
(54, 1, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 1, 0, '2026-03-07 18:06:27'),
(55, 1, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 1, 0, '2026-03-07 18:07:00'),
(56, 1, 'UPDATE grades SET grade = 2', 'UPDATE', 10, 0, '2026-03-08 07:27:44'),
(57, 1, 'UPDATE grades SET grade = 2.0', 'UPDATE', 1, 0, '2026-03-08 07:27:46'),
(58, 1, 'UPDATE grades SET grade = 2.0', 'UPDATE', 0, 0, '2026-03-08 07:27:47'),
(59, 1, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 0, 0, '2026-03-08 07:27:52'),
(60, 1, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 1, 0, '2026-03-08 07:27:55'),
(61, 1, 'SELECT * FROM grades', 'SELECT', 1, 9, '2026-03-08 07:28:22'),
(62, 1, 'SELECT * FROM grades', 'SELECT', 1, 9, '2026-03-08 07:28:24'),
(63, 1, 'SELECT * FROM grades', 'SELECT', 0, 9, '2026-03-08 07:28:57'),
(64, 1, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 7, 0, '2026-03-08 07:35:48'),
(65, 1, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 1, 0, '2026-03-08 07:35:52'),
(66, 1, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 0, 0, '2026-03-08 07:36:06'),
(67, 1, 'UPDATE grades SET grade = 2.0', 'UPDATE', 8, 0, '2026-03-08 07:52:19'),
(68, 1, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 0, 0, '2026-03-08 07:52:25'),
(69, 1, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 0, 0, '2026-03-08 07:52:27'),
(70, 1, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 1, 0, '2026-03-08 08:06:01'),
(71, 1, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 1, 0, '2026-03-08 08:06:01'),
(72, 1, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 2, 1, '2026-03-08 08:06:06'),
(73, 1, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 1, 0, '2026-03-08 08:06:07'),
(74, 1, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 3, 1, '2026-03-08 08:06:19'),
(75, 1, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 1, 0, '2026-03-08 08:06:23'),
(76, 1, 'INSERT INTO students (first_name, last_name, course, year_level) VALUES (\'Alex\', \'Tan\', \'Computer Science\', 1);', 'INSERT', 23, 1, '2026-03-08 08:26:54'),
(77, 1, 'INSERT INTO students (first_name, last_name, course, year_level) VALUES (\'Alex\', \'Tan\', \'Computer Science\', 1);', 'INSERT', 1, 1, '2026-03-08 08:26:55'),
(78, 1, 'INSERT INTO students (first_name, last_name, course, year_level) VALUES (\'Alex\', \'Tan\', \'Computer Science\', 1);', 'INSERT', 2, 1, '2026-03-08 08:27:03'),
(79, 1, 'UPDATE grades SET grade = 2.0', 'UPDATE', 3, 7, '2026-03-08 08:27:29'),
(80, 1, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 0, 0, '2026-03-08 08:27:33'),
(81, 1, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 0, 0, '2026-03-08 08:27:37'),
(82, 1, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5;', 'UPDATE', 1, 0, '2026-03-08 08:28:05'),
(83, 1, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5;', 'UPDATE', 1, 0, '2026-03-08 08:28:05'),
(84, 1, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5;', 'UPDATE', 2, 1, '2026-03-08 08:28:09'),
(85, 1, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5;', 'UPDATE', 1, 0, '2026-03-08 08:28:09'),
(86, 1, 'UPDATE students SET year_level = 4 WHERE student_id = 2', 'UPDATE', 3, 1, '2026-03-08 08:48:48'),
(87, 1, 'UPDATE students SET year_level = 4 WHERE student_id = 2', 'UPDATE', 0, 0, '2026-03-08 08:48:49'),
(88, 1, 'UPDATE students SET year_level = 4 WHERE student_id = 2', 'UPDATE', 2, 1, '2026-03-08 08:48:56'),
(89, 1, 'UPDATE students SET year_level = 4 WHERE student_id = 2', 'UPDATE', 0, 0, '2026-03-08 08:48:56'),
(90, 1, 'UPDATE students SET year_level = 4 WHERE student_id = 2', 'UPDATE', 0, 0, '2026-03-08 08:49:49'),
(91, 1, 'SELECT * FROM subjects', 'SELECT', 1, 3, '2026-03-08 08:50:01'),
(92, 1, 'SELECT * FROM subjects', 'SELECT', 0, 3, '2026-03-08 08:50:01'),
(93, 1, 'UPDATE subjects SET units = 4 WHERE subject_id = 4', 'UPDATE', 2, 0, '2026-03-08 09:04:33'),
(94, 1, 'UPDATE subjects SET units = 4 WHERE subject_id = 2', 'UPDATE', 2, 1, '2026-03-08 09:04:36'),
(95, 1, 'UPDATE subjects SET units = 4 WHERE subject_id = 2', 'UPDATE', 0, 0, '2026-03-08 09:04:37'),
(96, 1, 'UPDATE subjects SET units = 4 WHERE subject_id = 2', 'UPDATE', 0, 0, '2026-03-08 09:04:43'),
(97, 1, 'UPDATE subjects SET units = 4 WHERE subject_id = 2', 'UPDATE', 0, 0, '2026-03-08 09:04:45'),
(98, 1, 'UPDATE subjects SET units = 4 WHERE subject_id = 2', 'UPDATE', 1, 1, '2026-03-08 09:04:51'),
(99, 1, 'UPDATE subjects SET units = 4 WHERE subject_id = 2', 'UPDATE', 0, 0, '2026-03-08 09:04:51'),
(100, 1, 'UPDATE subjects SET units = 4 WHERE subject_id = 2', 'UPDATE', 2, 1, '2026-03-08 09:04:56'),
(101, 1, 'UPDATE subjects SET units = 4 WHERE subject_id = 2', 'UPDATE', 1, 0, '2026-03-08 09:04:57'),
(102, 1, 'INSERT enrollments(student_id,subject_id)VALUES(1,3)', 'INSERT', 3, 1, '2026-03-08 09:38:05'),
(103, 1, 'INSERT enrollments(student_id,subject_id)VALUES(1,3)', 'INSERT', 1, 1, '2026-03-08 09:38:06'),
(104, 2, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 2, 1, '2026-03-08 09:40:31'),
(105, 2, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 0, 0, '2026-03-08 09:40:33'),
(106, 2, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 2, 0, '2026-03-08 09:53:57'),
(107, 2, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 1, 0, '2026-03-08 09:54:01'),
(108, 2, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 1, 0, '2026-03-08 09:54:26'),
(109, 2, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 2, 1, '2026-03-08 09:54:31'),
(110, 2, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 0, 0, '2026-03-08 09:54:41'),
(111, 2, 'UPDATE grades SET grade = 2.0', 'UPDATE', 13, 6, '2026-03-08 12:27:30'),
(112, 2, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 1, 0, '2026-03-08 12:27:37'),
(113, 2, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 1, 0, '2026-03-08 12:27:49'),
(114, 2, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 0, 0, '2026-03-08 12:27:59'),
(115, 2, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 2, 1, '2026-03-08 12:28:34'),
(116, 2, 'UPDATE grades SET grade = 2.0', 'UPDATE', 4, 7, '2026-03-08 13:08:38'),
(117, 2, 'UPDATE grades SET grade = 2.0 WHERE grade', 'UPDATE', 4, 7, '2026-03-08 13:08:41'),
(118, 2, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 2, 1, '2026-03-08 13:08:45'),
(119, 2, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 1, 1, '2026-03-08 13:08:46'),
(120, 2, 'UPDATE students SET year_level = 4', 'UPDATE', 2, 5, '2026-03-08 13:09:25'),
(121, 2, 'UPDATE students SET year_level = 4 WHERE student_id = 2', 'UPDATE', 1, 1, '2026-03-08 13:09:30'),
(122, 2, 'UPDATE students SET year_level = 4 WHERE student_id = 2', 'UPDATE', 2, 1, '2026-03-08 13:09:31'),
(123, 2, 'SELECT * FROM students', 'SELECT', 4, 5, '2026-03-08 15:11:15'),
(124, 2, 'SELECT * FROM students', 'SELECT', 2, 5, '2026-03-08 15:11:22'),
(125, 2, 'SELECT * FROM grades', 'SELECT', 3, 9, '2026-03-08 15:11:31'),
(126, 2, 'SELECT * FROM user_grades', 'SELECT', 2, 18, '2026-03-08 15:11:41'),
(127, 1, 'DELETE FROM subjects\r\nWHERE subject_id = 3;', 'DELETE', 1, 1, '2026-03-19 15:57:59'),
(128, 1, 'DELETE FROM subjects\r\nWHERE subject_id = 3;', 'DELETE', 2, 1, '2026-03-19 15:58:01'),
(129, 3, 'INSERT students(first_name,last_name,course,year_level)VALUES(\'Alex\',\'Tan\',\'Computer Science\',1)', 'INSERT', 1, 1, '2026-03-19 16:03:57'),
(130, 3, 'INSERT students(first_name,last_name,course,year_level)VALUES(\'Alex\',\'Tan\',\'Computer Science\',1)', 'INSERT', 1, 1, '2026-03-19 16:03:58'),
(131, 3, 'UPDATE subjects SET subject_id = 4', 'UPDATE', 3, 3, '2026-03-19 16:04:46'),
(132, 3, 'UPDATE subjects SET subject_id = 4 WHERE subject_id = 1', 'UPDATE', 2, 1, '2026-03-19 16:05:01'),
(133, 3, 'UPDATE subjects SET subject_id = 4 WHERE subject_id = 2', 'UPDATE', 2, 1, '2026-03-19 16:05:04'),
(134, 3, 'UPDATE subjects SET subject_id = 4 WHERE subject_id = 2', 'UPDATE', 1, 1, '2026-03-19 16:05:05'),
(135, 3, 'SELECT * FROM students', 'SELECT', 1, 5, '2026-03-19 16:07:36'),
(136, 3, 'SELECT * FROM students WHERE student_id = 1', 'SELECT', 1, 1, '2026-03-19 16:07:43'),
(137, 3, 'SELECT * FROM students WHERE student_id = 2', 'SELECT', 1, 1, '2026-03-19 16:07:46'),
(138, 3, 'SELECT * FROM students WHERE student_id = 3', 'SELECT', 0, 1, '2026-03-19 16:07:47'),
(139, 3, 'SELECT * FROM students WHERE student_id = 4', 'SELECT', 0, 1, '2026-03-19 16:07:49'),
(140, 3, 'SELECT * FROM students WHERE student_id = 5', 'SELECT', 0, 1, '2026-03-19 16:07:51'),
(141, 3, 'SELECT s.first_name, s.last_name, g.grade\r\nFROM user_students s\r\nJOIN (SELECT * FROM user_grades WHERE user_id = 3) AS g\r\nON s.student_id = g.student_id;', 'SELECT', 9, 27, '2026-03-19 16:17:49'),
(142, 3, 'SELECT s.first_name, s.last_name, g.grade\r\nFROM user_students s\r\nJOIN (SELECT * FROM user_grades WHERE user_id = 3) AS g\r\nON s.student_id = g.student_id;', 'SELECT', 2, 27, '2026-03-19 16:17:49'),
(143, 3, 'SELECT s.first_name, s.last_name, g.grade\r\nFROM user_students s\r\nJOIN (SELECT * FROM user_grades WHERE user_id = 3) AS g\r\nON s.student_id = g.student_id;', 'SELECT', 1, 27, '2026-03-19 16:17:53'),
(144, 3, 'SELECT s.first_name, s.last_name, g.grade\r\nFROM user_students s\r\nJOIN (SELECT * FROM user_grades WHERE user_id = 3) AS g\r\nON s.student_id = g.student_id;', 'SELECT', 1, 27, '2026-03-19 16:17:58'),
(145, 3, 'SELECT s.first_name, s.last_name, g.grade\r\nFROM user_students s\r\nJOIN (SELECT * FROM user_grades WHERE user_id = 3) AS g\r\nON s.student_id = g.student_id;', 'SELECT', 1, 27, '2026-03-19 16:18:02'),
(146, 3, 'SELECT s.first_name, s.last_name, g.grade\r\nFROM user_students s\r\nJOIN (SELECT * FROM user_grades WHERE user_id = 3) AS g\r\nON s.student_id = g.student_id;', 'SELECT', 1, 27, '2026-03-19 16:18:07'),
(147, 3, 'SELECT s.first_name, s.last_name, g.grade\r\nFROM user_students s\r\nJOIN (SELECT * FROM user_grades WHERE user_id = 3) AS g\r\nON s.student_id = g.student_id;', 'SELECT', 1, 27, '2026-03-19 16:18:13'),
(148, 3, 'SELECT s.first_name, s.last_name, g.grade\r\nFROM user_students s\r\nJOIN (SELECT * FROM user_grades WHERE user_id = 3) AS g\r\nON s.student_id = g.student_id;', 'SELECT', 1, 27, '2026-03-19 16:18:13'),
(149, 3, 'SELECT s.first_name, s.last_name, g.grade\r\nFROM user_students s\r\nJOIN user_grades g \r\n    ON s.student_id = g.student_id\r\nWHERE s.user_id = 3\r\nAND g.user_id = 3;', 'SELECT', 1, 9, '2026-03-19 16:18:33'),
(150, 3, 'SELECT s.first_name, s.last_name, g.grade\r\nFROM user_students s\r\nJOIN user_grades g \r\n    ON s.student_id = g.student_id\r\nWHERE s.user_id = 3\r\nAND g.user_id = 3;', 'SELECT', 1, 9, '2026-03-19 16:18:35'),
(151, 3, 'SELECT s.first_name, s.last_name, g.grade\r\nFROM (SELECT * FROM user_students WHERE user_id = 3) AS s\r\nJOIN (SELECT * FROM user_grades WHERE user_id = 3) AS g\r\nON s.student_id = g.student_id;', 'SELECT', 1, 9, '2026-03-19 16:18:41'),
(152, 3, 'SELECT s.first_name, s.last_name, g.grade\r\nFROM (SELECT * FROM user_students WHERE user_id = 3) AS s\r\nJOIN (SELECT * FROM user_grades WHERE user_id = 3) AS g\r\nON s.student_id = g.student_id;', 'SELECT', 1, 9, '2026-03-19 16:18:42'),
(153, 3, 'SELECT s.first_name, s.last_name, g.grade\r\nFROM user_students s\r\nJOIN user_grades g \r\n    ON s.student_id = g.student_id\r\nWHERE s.user_id = 3\r\nAND g.user_id = 3;', 'SELECT', 1, 9, '2026-03-19 16:19:10'),
(154, 3, 'SELECT s.first_name, s.last_name, g.grade\r\nFROM user_students s\r\nJOIN user_grades g \r\n    ON s.student_id = g.student_id\r\nWHERE s.user_id = 3\r\nAND g.user_id = 3;', 'SELECT', 1, 9, '2026-03-19 16:19:10'),
(155, 3, 'SELECT s.first_name, s.last_name, g.grade\r\nFROM user_students s\r\nJOIN user_grades g \r\n    ON s.student_id = g.student_id\r\nWHERE s.user_id = 3\r\nAND g.user_id = 3;', 'SELECT', 1, 9, '2026-03-19 16:19:59'),
(156, 3, 'SELECT s.first_name, s.last_name, g.grade\r\nFROM user_students s\r\nJOIN user_grades g \r\n    ON s.student_id = g.student_id\r\nWHERE s.user_id = 3\r\nAND g.user_id = 3;', 'SELECT', 1, 9, '2026-03-19 16:19:59'),
(157, 3, 'SELECT s.first_name, s.last_name, g.grade\r\nFROM user_students s\r\nJOIN user_grades g \r\n    ON s.student_id = g.student_id\r\nWHERE s.user_id = 3\r\nAND g.user_id = 3;', 'SELECT', 1, 9, '2026-03-19 16:20:25'),
(158, 3, 'SELECT * FROM students', 'SELECT', 1, 5, '2026-03-19 16:44:08'),
(159, 3, 'SELECT * FROM students', 'SELECT', 1, 5, '2026-03-19 16:44:09'),
(160, 3, 'SELECT * FROM subjects', 'SELECT', 1, 3, '2026-03-19 16:44:53'),
(161, 3, 'SELECT * FROM subjects', 'SELECT', 1, 3, '2026-03-19 16:44:53'),
(162, 3, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 3, 1, '2026-03-19 16:45:16'),
(163, 3, 'UPDATE grades SET grade = 2.0 WHERE grade_id = 5', 'UPDATE', 2, 1, '2026-03-19 16:45:17'),
(164, 3, 'SELECT s.first_name, s.last_name, AVG(g.grade) AS avg_grade\r\nFROM user_students s\r\nJOIN (SELECT * FROM user_grades WHERE user_id = 3) AS g\r\n    ON s.student_id = g.student_id\r\nWHERE s.user_id = 3\r\nGROUP BY s.student_id, s.first_name, s.last_name\r\nORDER BY avg_grade ASC\r\nLIMIT 1;', 'SELECT', 7, 1, '2026-03-20 06:51:58'),
(165, 3, 'SELECT s.first_name, s.last_name, AVG(g.grade) AS avg_grade\r\nFROM user_students s\r\nJOIN (SELECT * FROM user_grades WHERE user_id = 3) AS g\r\n    ON s.student_id = g.student_id\r\nWHERE s.user_id = 3\r\nGROUP BY s.student_id, s.first_name, s.last_name\r\nORDER BY avg_grade ASC\r\nLIMIT 1;', 'SELECT', 1, 1, '2026-03-20 06:51:59'),
(166, 3, 'SELECT s.first_name, s.last_name, AVG(g.grade) AS avg_grade\r\nFROM user_students s\r\nJOIN (SELECT * FROM user_grades WHERE user_id = 3) AS g\r\n    ON s.student_id = g.student_id\r\nWHERE s.user_id = 3\r\nGROUP BY s.student_id, s.first_name, s.last_name\r\nORDER BY avg_grade ASC\r\nLIMIT 1;', 'SELECT', 1, 1, '2026-03-20 06:52:03'),
(167, 3, 'SELECT s.first_name, s.last_name, AVG(g.grade) AS avg_grade\r\nFROM user_students s\r\nJOIN (SELECT * FROM user_grades WHERE user_id = 3) AS g\r\n    ON s.student_id = g.student_id\r\nWHERE s.user_id = 3\r\nGROUP BY s.student_id, s.first_name, s.last_name\r\nORDER BY avg_grade ASC\r\nLIMIT 1;', 'SELECT', 1, 1, '2026-03-20 06:52:15'),
(168, 3, 'SELECT s.first_name, s.last_name, AVG(g.grade) AS avg_grade\r\nFROM user_students s\r\nJOIN (SELECT * FROM user_grades WHERE user_id = 3) AS g\r\n    ON s.student_id = g.student_id\r\nWHERE s.user_id = 3\r\nGROUP BY s.student_id, s.first_name, s.last_name\r\nORDER BY avg_grade ASC\r\nLIMIT 1;', 'SELECT', 1, 1, '2026-03-20 06:53:00'),
(169, 3, 'SELECT s.first_name, s.last_name, AVG(g.grade) AS avg_grade\r\nFROM user_students s\r\nJOIN (SELECT * FROM user_grades WHERE user_id = 3) AS g\r\n    ON s.student_id = g.student_id\r\nWHERE s.user_id = 3\r\nGROUP BY s.student_id, s.first_name, s.last_name\r\nORDER BY avg_grade ASC\r\nLIMIT 1;', 'SELECT', 1, 1, '2026-03-20 06:53:16'),
(170, 3, 'SELECT s.first_name, s.last_name, AVG(g.grade) AS avg_grade\r\nFROM user_students s\r\nJOIN user_grades g \r\n    ON s.student_id = g.student_id\r\nWHERE s.user_id = 3\r\nAND g.user_id = 3\r\nGROUP BY s.student_id, s.first_name, s.last_name\r\nORDER BY avg_grade ASC\r\nLIMIT 1;', 'SELECT', 1, 1, '2026-03-20 06:53:41'),
(171, 3, 'SELECT s.first_name, s.last_name, AVG(g.grade) AS avg_grade\r\nFROM user_students s\r\nJOIN user_grades g \r\n    ON s.student_id = g.student_id\r\nWHERE s.user_id = 3\r\nAND g.user_id = 3\r\nGROUP BY s.student_id, s.first_name, s.last_name\r\nORDER BY avg_grade ASC\r\nLIMIT 1;', 'SELECT', 1, 1, '2026-03-20 06:53:41'),
(172, 3, 'SELECT s.first_name, s.last_name, AVG(g.grade) AS avg_grade\r\nFROM user_students s\r\nJOIN user_grades g \r\n    ON s.student_id = g.student_id\r\nWHERE s.user_id = 3\r\nAND g.user_id = 3\r\nGROUP BY s.student_id, s.first_name, s.last_name\r\nORDER BY avg_grade ASC\r\nLIMIT 1;', 'SELECT', 1, 1, '2026-03-20 07:04:14'),
(173, 3, 'SELECT s.first_name, s.last_name, AVG(g.grade) AS avg_grade\r\nFROM user_students s\r\nJOIN user_grades g \r\n    ON s.student_id = g.student_id\r\nWHERE s.user_id = 3\r\nAND g.user_id = 3\r\nGROUP BY s.student_id, s.first_name, s.last_name\r\nORDER BY avg_grade ASC\r\nLIMIT 1;', 'SELECT', 1, 1, '2026-03-20 07:04:14'),
(174, 1, 'SELECT COUNT(*) FROM enrollments;', 'SELECT', 0, 1, '2026-03-20 07:40:03'),
(175, 1, 'SELECT COUNT(*) FROM enrollments;', 'SELECT', 0, 1, '2026-03-20 07:40:04'),
(176, 1, 'SELECT COUNT(*) FROM subjects;', 'SELECT', 1, 1, '2026-03-20 07:40:38'),
(177, 1, 'SELECT COUNT(*) FROM subjects;', 'SELECT', 0, 1, '2026-03-20 07:40:40'),
(178, 1, 'INSERT INTO grades (student_id, subject_id, grade) VALUES (1, 3, 1.5);', 'INSERT', 1, 1, '2026-03-20 07:42:40'),
(179, 1, 'INSERT INTO grades (student_id, subject_id, grade) VALUES (1, 3, 1.5);', 'INSERT', 2, 1, '2026-03-20 07:42:41'),
(180, 1, 'INSERT INTO subjects (subject_name, units) VALUES (\"Machine Learning\", 3);', 'INSERT', 1, 1, '2026-03-20 07:43:16'),
(181, 1, 'INSERT INTO subjects (subject_name, units) VALUES (\"Machine Learning\",  3);', 'INSERT', 1, 1, '2026-03-20 07:43:19'),
(182, 1, 'INSERT INTO subjects (subject_name,  units) VALUES (\"Machine Learning\",  3);', 'INSERT', 1, 1, '2026-03-20 07:43:22'),
(183, 1, 'INSERT INTO subjects (subject_name,   units) VALUES (\"Machine Learning\",  3);', 'INSERT', 2, 1, '2026-03-20 07:43:23'),
(184, 1, 'INSERT INTO subjects (subject_name,   units) VALUES (\"Machine Learning\",  3);', 'INSERT', 1, 1, '2026-03-20 07:43:24'),
(185, 1, 'SELECT first_name,last_name FROM students', 'SELECT', 2, 5, '2026-03-21 08:41:33'),
(186, 1, 'SELECT first_name,last_name FROM students', 'SELECT', 0, 5, '2026-03-21 08:41:34'),
(187, 1, 'SELECT first_name, last_name FROM students WHERE year_level = 2;', 'SELECT', 46, 0, '2026-03-21 13:43:55'),
(188, 1, 'SELECT * FROM students;', 'SELECT', 2, 5, '2026-03-21 13:44:20'),
(189, 1, 'UPDATE students SET course = \'CS\' WHERE student_id = 5;', 'UPDATE', 14, 1, '2026-03-21 13:53:53'),
(190, 1, 'UPDATE students SET course = \'Computer Science\' WHERE student_id = 5;', 'UPDATE', 2, 1, '2026-03-21 13:55:54'),
(191, 1, 'SELECT * FROM students', 'SELECT', 1, 5, '2026-03-21 16:31:47'),
(192, 1, 'SELECT * FROM students', 'SELECT', 1, 5, '2026-03-21 16:41:13'),
(193, 1, 'SELECT * FROM students', 'SELECT', 1, 5, '2026-03-21 16:48:59'),
(194, 1, 'SELECT * FROM students', 'SELECT', 1, 5, '2026-03-21 16:49:00'),
(195, 1, 'SELECT * FROM students', 'SELECT', 0, 5, '2026-03-21 16:53:32'),
(196, 1, 'SELECT * FROM students WHERE', 'SELECT', 0, 5, '2026-03-21 16:53:34'),
(197, 1, 'SELECT * FROM students', 'SELECT', 0, 5, '2026-03-21 17:10:31'),
(198, 1, 'SELECT * FROM students', 'SELECT', 0, 5, '2026-03-21 17:10:43'),
(199, 1, 'SELECT * FROM students', 'SELECT', 0, 5, '2026-03-21 17:16:44'),
(200, 1, 'SELECT * FROM students WHERE', 'SELECT', 1, 5, '2026-03-21 17:16:47'),
(201, 1, 'SELECT * FROM students', 'SELECT', 2, 5, '2026-04-02 11:04:09'),
(202, 1, 'SELECT * FROM students', 'SELECT', 1, 5, '2026-04-02 11:04:11'),
(203, 1, 'SELECT * FROM students', 'SELECT', 1, 5, '2026-04-02 11:04:13'),
(204, 1, 'SELECT * FROM students', 'SELECT', 1, 5, '2026-04-02 11:04:15'),
(205, 1, 'SELECT * FROM students', 'SELECT', 5, 5, '2026-04-02 11:32:52'),
(206, 1, 'SELECT * FROM students', 'SELECT', 4, 5, '2026-04-02 11:32:54'),
(207, 1, 'SELECT * FROM students', 'SELECT', 1, 5, '2026-04-02 11:32:57'),
(208, 1, 'SELECT * FROM students', 'SELECT', 1, 5, '2026-04-02 11:39:34'),
(209, 1, 'DELETE FROM grades\r\nWHERE grade_id = 2;', 'DELETE', 5, 1, '2026-04-02 11:40:44'),
(210, 1, 'DELETE FROM grades\r\nWHERE grade_id = 2;', 'DELETE', 1, 0, '2026-04-02 11:40:47'),
(211, 1, 'DELETE FROM grades\r\nWHERE grade_id = 2;', 'DELETE', 2, 1, '2026-04-02 11:40:55'),
(212, 1, 'DELETE FROM grades\r\nWHERE grade_id = 2;', 'DELETE', 1, 0, '2026-04-02 11:40:56'),
(213, 1, 'DELETE FROM grades\r\nWHERE grade_id = 2;', 'DELETE', 1, 0, '2026-04-02 11:41:06'),
(214, 1, 'DELETE FROM grades\r\nWHERE grade_id = 2;', 'DELETE', 2, 1, '2026-04-02 11:41:12'),
(215, 1, 'SELECT subject_name FROM subjects', 'SELECT', 1, 3, '2026-04-02 11:41:51'),
(216, 1, 'SELECT subject_name FROM subjects', 'SELECT', 1, 3, '2026-04-02 11:41:52'),
(217, 1, 'DELETE FROM grades\r\nWHERE grade_id = 2;', 'DELETE', 2, 1, '2026-04-02 11:43:38'),
(218, 1, 'DELETE FROM grades\r\nWHERE grade_id = 2;', 'DELETE', 1, 0, '2026-04-02 11:44:05'),
(219, 1, 'DELETE FROM grades\r\nWHERE grade_id = 2;', 'DELETE', 4, 1, '2026-04-02 12:44:00'),
(220, 1, 'DELETE FROM grades\r\nWHERE grade_id = 2;', 'DELETE', 1, 0, '2026-04-02 12:44:02'),
(221, 1, 'SELECT students.first_name, students.last_name, \r\n       AVG(grades.grade) AS avg_grade\r\nFROM students\r\nJOIN grades ON students.student_id = grades.student_id\r\nGROUP BY students.student_id;', 'SELECT', 14, 5, '2026-04-02 12:44:23'),
(222, 1, 'SELECT students.first_name, students.last_name, \r\n       AVG(grades.grade) AS avg_grade\r\nFROM students\r\nJOIN grades ON students.student_id = grades.student_id\r\nGROUP BY students.student_id;', 'SELECT', 3, 5, '2026-04-02 12:44:23'),
(223, 1, 'SELECT student_id, COUNT(*) AS subject_count\r\nFROM enrollments\r\nGROUP BY student_id\r\nHAVING COUNT(*) > 1;', 'SELECT', 3, 4, '2026-04-02 12:44:40'),
(224, 1, 'SELECT student_id, COUNT(*) AS subject_count\r\nFROM enrollments\r\nGROUP BY student_id\r\nHAVING COUNT(*) > 1;', 'SELECT', 1, 4, '2026-04-02 12:44:40'),
(225, 1, 'SELECT student_id, COUNT(*) AS subject_count\r\nFROM enrollments\r\nGROUP BY student_id\r\nHAVING COUNT(*) > 1;', 'SELECT', 1, 4, '2026-04-02 12:44:48'),
(226, 1, 'SELECT student_id, COUNT(*)\r\nFROM enrollments\r\nGROUP BY student_id\r\nHAVING COUNT(*) > 1;', 'SELECT', 1, 4, '2026-04-02 12:45:06'),
(227, 1, 'SELECT student_id, COUNT(*)\r\nFROM enrollments\r\nGROUP BY student_id\r\nHAVING COUNT(*) > 1;', 'SELECT', 1, 4, '2026-04-02 12:45:07'),
(228, 1, 'SELECT student_id, COUNT(*) AS subject_count\r\nFROM enrollments\r\nGROUP BY student_id\r\nHAVING COUNT(*) > 1;', 'SELECT', 1, 4, '2026-04-02 12:45:18'),
(229, 1, 'SELECT * FROM students', 'SELECT', 2, 5, '2026-04-07 09:30:09'),
(230, 1, 'SELECT * FROM students WHERE first_name = \'john\'', 'SELECT', 1, 1, '2026-04-07 09:30:21'),
(231, 1, 'SELECT * FROM students WHERE first_name = \"john\"', 'SELECT', 1, 1, '2026-04-07 09:30:31'),
(232, 1, 'SELECT * FROM students WHERE first_name = \"john\"', 'SELECT', 1, 1, '2026-04-07 09:30:32'),
(233, 1, 'SELECT * FROM students WHERE first_name = \"john\"', 'SELECT', 1, 1, '2026-04-07 09:30:39'),
(234, 1, 'SELECT * FROM students WHERE first_name = \"john\"', 'SELECT', 1, 1, '2026-04-07 09:30:40'),
(235, 1, 'SELECT * FROM students', 'SELECT', 2, 5, '2026-04-07 09:53:42'),
(236, 1, 'SELECT * FROM students', 'SELECT', 0, 5, '2026-04-07 09:53:42'),
(237, 1, 'SELECT * FROM students', 'SELECT', 1, 5, '2026-04-07 09:53:53'),
(238, 1, 'SELECT * FROM students', 'SELECT', 1, 5, '2026-04-07 09:54:03'),
(239, 1, 'SELECT * FROM students W', 'SELECT', 0, 5, '2026-04-07 09:54:04'),
(240, 1, 'SELECT * FROM students WHERE course = \'Data Science\'', 'SELECT', 0, 1, '2026-04-07 09:54:11'),
(241, 1, 'SELECT * FROM students WHERE course = \'Data Science\'', 'SELECT', 1, 1, '2026-04-07 09:54:12'),
(242, 1, 'SELECT * FROM students', 'SELECT', 2, 5, '2026-04-08 10:21:26'),
(243, 1, 'SELECT * FROM students', 'SELECT', 1, 5, '2026-04-08 10:21:31'),
(244, 1, 'SELECT * FROM students', 'SELECT', 3, 5, '2026-04-09 10:29:44'),
(245, 1, 'UPDATE subjects SET subject_name = \'Database Systemss\' WHERE subject_id = 1', 'UPDATE', 7, 1, '2026-04-09 10:30:50'),
(246, 1, 'SELECT s.first_name, s.last_name, g.grade\r\nFROM   students   AS s\r\nINNER JOIN grades AS g\r\n    ON s.student_id = g.student_id;', 'SELECT', 4, 9, '2026-04-09 11:06:18'),
(247, 1, 'SELECT COUNT(DISTINCT course) AS total_courses\r\nFROM   students;', 'SELECT', 5, 1, '2026-04-09 11:32:24'),
(248, 1, 'SELECT * FROM students\r\nWHERE  course = \'CS\';', 'SELECT', 1, 0, '2026-04-09 11:32:44'),
(249, 1, 'SELECT * FROM Students', 'SELECT', 1, 5, '2026-04-09 11:51:42'),
(250, 1, 'SELECT * FROM Students', 'SELECT', 1, 5, '2026-04-09 11:51:45'),
(251, 1, 'SELECT * FROM Students', 'SELECT', 1, 5, '2026-04-09 11:53:22'),
(252, 1, 'SELECT * FROM students', 'SELECT', 1, 5, '2026-04-09 12:54:58'),
(253, 1, 'SELECT * FROM students', 'SELECT', 1, 5, '2026-04-09 12:55:44'),
(254, 1, 'SELECT  * FROM students', 'SELECT', 1, 5, '2026-04-09 13:02:11'),
(255, 1, 'SELECT  * FROM students', 'SELECT', 1, 5, '2026-04-09 13:02:21'),
(256, 1, 'SELECT  * FROM students', 'SELECT', 1, 5, '2026-04-09 13:02:22'),
(257, 1, 'SELECT  * FROM students', 'SELECT', 1, 5, '2026-04-09 13:02:22'),
(258, 1, 'SELECT  * FROM students', 'SELECT', 1, 5, '2026-04-09 13:02:22'),
(259, 1, 'SELECT  * FROM students', 'SELECT', 1, 5, '2026-04-09 13:02:22'),
(260, 1, 'SELECT  * FROM students', 'SELECT', 1, 5, '2026-04-09 13:02:23'),
(261, 1, 'SELECT  * FROM students', 'SELECT', 1, 5, '2026-04-09 13:02:24'),
(262, 1, 'SELECT  * FROM students', 'SELECT', 1, 5, '2026-04-09 13:02:24'),
(263, 1, 'SELECT  * FROM students', 'SELECT', 1, 5, '2026-04-09 13:02:24'),
(264, 1, 'SELECT  * FROM students', 'SELECT', 1, 5, '2026-04-09 13:02:25'),
(265, 1, 'SELECT  * FROM students', 'SELECT', 1, 5, '2026-04-09 13:02:25'),
(266, 1, 'SELECT  * FROM students', 'SELECT', 1, 5, '2026-04-09 13:02:26'),
(267, 1, 'SELECT  * FROM students', 'SELECT', 3, 5, '2026-04-09 13:02:26'),
(268, 1, 'SELECT  * FROM students', 'SELECT', 1, 5, '2026-04-09 13:02:26'),
(269, 1, 'SELECT  * FROM students', 'SELECT', 1, 5, '2026-04-09 13:02:26'),
(270, 1, 'SELECT  * FROM students', 'SELECT', 3, 5, '2026-04-09 13:02:28'),
(271, 1, 'SELECT  * FROM students', 'SELECT', 1, 5, '2026-04-09 13:02:29'),
(272, 1, 'SELECT  * FROM students', 'SELECT', 1, 5, '2026-04-09 13:02:30'),
(273, 7, 'SELECT * FROM students', 'SELECT', 4, 5, '2026-04-09 14:10:24'),
(274, 7, 'SELECT * FROM students', 'SELECT', 1, 5, '2026-04-09 14:10:28'),
(275, 7, 'SELECT * FROM students', 'SELECT', 1, 5, '2026-04-09 14:11:18'),
(276, 7, 'SELECT * FROM subjects', 'SELECT', 1, 3, '2026-04-09 14:32:41'),
(277, 7, 'SELECT * FROM subjects', 'SELECT', 1, 3, '2026-04-09 14:32:42'),
(278, 8, 'SELECT s.first_name, s.last_name, g.grade\r\nFROM   students   AS s\r\nINNER JOIN grades AS g\r\n    ON s.student_id = g.student_id;', 'SELECT', 8, 0, '2026-04-09 15:03:57'),
(279, 8, 'SELECT s.first_name, s.last_name, g.grade\r\nFROM   students   AS s\r\nINNER JOIN grades AS g\r\n    ON s.student_id = g.student_id;', 'SELECT', 1, 0, '2026-04-09 15:03:57'),
(280, 8, 'SELECT s.first_name, s.last_name, g.grade\r\nFROM   students   AS s\r\nINNER JOIN grades AS g\r\n    ON s.student_id = g.student_id;', 'SELECT', 1, 0, '2026-04-09 15:03:59'),
(281, 10, 'SELECT * FROM students', 'SELECT', 3, 5, '2026-04-09 15:33:40'),
(282, 10, 'SELECT * FROM students', 'SELECT', 1, 5, '2026-04-09 15:33:44'),
(283, 10, 'SELECT * FROM students WHERE first_name', 'SELECT', 10, 0, '2026-04-09 15:34:31'),
(284, 10, 'SELECT * FROM students WHERE first_name = \'John\'', 'SELECT', 5, 1, '2026-04-09 15:34:36');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `student_id` int(11) NOT NULL,
  `first_name` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) DEFAULT NULL,
  `course` varchar(50) DEFAULT NULL,
  `year_level` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`student_id`, `first_name`, `last_name`, `course`, `year_level`) VALUES
(1, 'John', 'Doe', 'Computer Science', 5),
(2, 'Jane', 'Smith', 'Information Technology', 5),
(3, 'Mike', 'Johnson', 'Computer Science', 5),
(4, 'Emily', 'Davis', 'Data Science', 5),
(5, 'Chris', 'Brown', 'Computer Science', 5);

-- --------------------------------------------------------

--
-- Table structure for table `subjects`
--

CREATE TABLE `subjects` (
  `subject_id` int(11) NOT NULL,
  `subject_name` varchar(100) DEFAULT NULL,
  `units` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `subjects`
--

INSERT INTO `subjects` (`subject_id`, `subject_name`, `units`) VALUES
(1, 'Database Systems', 3),
(2, 'Web Development', 3),
(3, 'Data Structures', 3);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','student') DEFAULT 'student',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `username`, `email`, `password_hash`, `role`, `created_at`) VALUES
(1, 'rejohn', 'rejohn@gmail.com', 'rejohn@gmail.com', '$2y$10$etOp3lFsMNvVTNKwN66Ad.qOdy1xxWlDKEFgXLSm.nQ3WT6ZaH7kS', 'student', '2026-03-07 09:41:41'),
(2, 'aika', 'aika', 'aika@gmail.com', '$2y$10$qRUwvSqYgkbkJ87iRJUlZOAD.V6bJk3o.J8VUcVljR60kLP9cFuGG', 'student', '2026-03-08 09:38:31'),
(3, 'test', 'test', 'test1@gmail.com', '$2y$10$iiPTP0PGwmc2HQaHRIHZZuiEHrAIGJZMDlgeG5S7cThdy46V5p//W', 'student', '2026-03-19 16:02:34'),
(4, 'admin', 'admin', 'admin@gmail.com', '$2y$10$NkM5CvH5x5x5x5x5x5x5u5x5x5x5x5x5x5x5x5x5x5x5x5x5', 'admin', '2026-04-07 08:46:02'),
(5, 'admins', 'admins', 'admin1@gmail.com', '$2y$10$gcQC.xLIOI68qh.tojdh7ud.QOX6.grgEH0TGsV2j11sLjktMPPVS', 'admin', '2026-04-07 08:52:34'),
(6, 'Rejohn', 'jaranilla', 'rejohn2@gmail.com', '$2y$10$n40m7ghUyEGz1NgxqjbU8.GEUU.XKWS6P0jgSY2n0vUMFZ37bOrjK', 'student', '2026-04-09 14:04:56'),
(7, 'Rejohn Jaranilla', 'synapse', 'synapse@gmail.com', '$2y$10$vtPcsNIdvDIDRT7lIqkl..WsztQF6iHa6vgLClYWoHHDeQXqmZTZG', 'student', '2026-04-09 14:09:26'),
(8, 'Rejohn Jaranillas', 'res', 'res@gmail.com', '$2y$10$6k1yhDJCvKkW7CTw4LdqJe2NAxwB1Xl64rQFw/uKrI8wS/irXUAPm', 'student', '2026-04-09 15:02:47'),
(9, 'Rejohn Jaranills', 'sya', 'sya@gmail.com', '$2y$10$jKe5h9exOWtUQuhm5kol6OMjZRti1odnef0U6C5449ucmD7q9t3H2', 'student', '2026-04-09 15:08:39'),
(10, 'Resjohn Jaranilla', 'resa', 'resa@gmail.com', '$2y$10$m5TBgH8jIUzXVaRDRbQPv.TriN7lyYc/7w6gL3dfSy9WKhg8r/ZBy', 'student', '2026-04-09 15:32:02');

-- --------------------------------------------------------

--
-- Table structure for table `user_enrollments`
--

CREATE TABLE `user_enrollments` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `enrollment_id` int(11) DEFAULT NULL,
  `student_id` int(11) DEFAULT NULL,
  `subject_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_enrollments`
--

INSERT INTO `user_enrollments` (`id`, `user_id`, `enrollment_id`, `student_id`, `subject_id`) VALUES
(528, 2, 1, 1, 1),
(529, 2, 2, 1, 2),
(530, 2, 3, 2, 2),
(531, 2, 4, 2, 3),
(532, 2, 5, 3, 1),
(533, 2, 6, 3, 3),
(534, 2, 7, 4, 1),
(535, 2, 8, 4, 2),
(536, 2, 9, 5, 3),
(2517, 3, 1, 1, 1),
(2518, 3, 2, 1, 2),
(2519, 3, 3, 2, 2),
(2520, 3, 4, 2, 3),
(2521, 3, 5, 3, 1),
(2522, 3, 6, 3, 3),
(2523, 3, 7, 4, 1),
(2524, 3, 8, 4, 2),
(2525, 3, 9, 5, 3),
(4467, 1, 1, 1, 1),
(4468, 1, 2, 1, 2),
(4469, 1, 3, 2, 2),
(4470, 1, 4, 2, 3),
(4471, 1, 5, 3, 1),
(4472, 1, 6, 3, 3),
(4473, 1, 7, 4, 1),
(4474, 1, 8, 4, 2),
(4475, 1, 9, 5, 3),
(4482, 7, 1, 1, 1),
(4483, 7, 2, 1, 2),
(4484, 7, 3, 2, 2),
(4485, 7, 4, 2, 3),
(4486, 7, 5, 3, 1),
(4487, 7, 6, 3, 3),
(4488, 7, 7, 4, 1),
(4489, 7, 8, 4, 2),
(4490, 7, 9, 5, 3),
(4497, 8, 1, 1, 1),
(4498, 8, 2, 1, 2),
(4499, 8, 3, 2, 2),
(4500, 8, 4, 2, 3),
(4501, 8, 5, 3, 1),
(4502, 8, 6, 3, 3),
(4503, 8, 7, 4, 1),
(4504, 8, 8, 4, 2),
(4505, 8, 9, 5, 3),
(4527, 9, 1, 1, 1),
(4528, 9, 2, 1, 2),
(4529, 9, 3, 2, 2),
(4530, 9, 4, 2, 3),
(4531, 9, 5, 3, 1),
(4532, 9, 6, 3, 3),
(4533, 9, 7, 4, 1),
(4534, 9, 8, 4, 2),
(4535, 9, 9, 5, 3),
(4542, 10, 1, 1, 1),
(4543, 10, 2, 1, 2),
(4544, 10, 3, 2, 2),
(4545, 10, 4, 2, 3),
(4546, 10, 5, 3, 1),
(4547, 10, 6, 3, 3),
(4548, 10, 7, 4, 1),
(4549, 10, 8, 4, 2),
(4550, 10, 9, 5, 3);

-- --------------------------------------------------------

--
-- Table structure for table `user_grades`
--

CREATE TABLE `user_grades` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `grade_id` int(11) DEFAULT NULL,
  `student_id` int(11) DEFAULT NULL,
  `subject_id` int(11) DEFAULT NULL,
  `grade` decimal(5,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_grades`
--

INSERT INTO `user_grades` (`id`, `user_id`, `grade_id`, `student_id`, `subject_id`, `grade`) VALUES
(526, 2, 1, 1, 1, 1.50),
(527, 2, 2, 1, 2, 2.00),
(528, 2, 3, 2, 2, 1.80),
(529, 2, 4, 2, 3, 2.20),
(530, 2, 5, 3, 1, 2.50),
(531, 2, 6, 3, 3, 1.90),
(532, 2, 7, 4, 1, 1.20),
(533, 2, 8, 4, 2, 1.40),
(534, 2, 9, 5, 3, 2.00),
(2515, 3, 1, 1, 1, 1.50),
(2516, 3, 2, 1, 2, 2.00),
(2517, 3, 3, 2, 2, 1.80),
(2518, 3, 4, 2, 3, 2.20),
(2519, 3, 5, 3, 1, 2.50),
(2520, 3, 6, 3, 3, 1.90),
(2521, 3, 7, 4, 1, 1.20),
(2522, 3, 8, 4, 2, 1.40),
(2523, 3, 9, 5, 3, 2.00),
(4467, 1, 1, 1, 1, 1.50),
(4468, 1, 2, 1, 2, 2.00),
(4469, 1, 3, 2, 2, 1.80),
(4470, 1, 4, 2, 3, 2.20),
(4471, 1, 5, 3, 1, 2.50),
(4472, 1, 6, 3, 3, 1.90),
(4473, 1, 7, 4, 1, 1.20),
(4474, 1, 8, 4, 2, 1.40),
(4475, 1, 9, 5, 3, 2.00),
(4482, 7, 1, 1, 1, 1.50),
(4483, 7, 2, 1, 2, 2.00),
(4484, 7, 3, 2, 2, 1.80),
(4485, 7, 4, 2, 3, 2.20),
(4486, 7, 5, 3, 1, 2.50),
(4487, 7, 6, 3, 3, 1.90),
(4488, 7, 7, 4, 1, 1.20),
(4489, 7, 8, 4, 2, 1.40),
(4490, 7, 9, 5, 3, 2.00),
(4497, 8, 1, 1, 1, 1.50),
(4498, 8, 2, 1, 2, 2.00),
(4499, 8, 3, 2, 2, 1.80),
(4500, 8, 4, 2, 3, 2.20),
(4501, 8, 5, 3, 1, 2.50),
(4502, 8, 6, 3, 3, 1.90),
(4503, 8, 7, 4, 1, 1.20),
(4504, 8, 8, 4, 2, 1.40),
(4505, 8, 9, 5, 3, 2.00),
(4527, 9, 1, 1, 1, 1.50),
(4528, 9, 2, 1, 2, 2.00),
(4529, 9, 3, 2, 2, 1.80),
(4530, 9, 4, 2, 3, 2.20),
(4531, 9, 5, 3, 1, 2.50),
(4532, 9, 6, 3, 3, 1.90),
(4533, 9, 7, 4, 1, 1.20),
(4534, 9, 8, 4, 2, 1.40),
(4535, 9, 9, 5, 3, 2.00),
(4542, 10, 1, 1, 1, 1.50),
(4543, 10, 2, 1, 2, 2.00),
(4544, 10, 3, 2, 2, 1.80),
(4545, 10, 4, 2, 3, 2.20),
(4546, 10, 5, 3, 1, 2.50),
(4547, 10, 6, 3, 3, 1.90),
(4548, 10, 7, 4, 1, 1.20),
(4549, 10, 8, 4, 2, 1.40),
(4550, 10, 9, 5, 3, 2.00);

-- --------------------------------------------------------

--
-- Table structure for table `user_students`
--

CREATE TABLE `user_students` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `first_name` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) DEFAULT NULL,
  `course` varchar(50) DEFAULT NULL,
  `year_level` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_students`
--

INSERT INTO `user_students` (`id`, `user_id`, `student_id`, `first_name`, `last_name`, `course`, `year_level`) VALUES
(253, 2, 1, 'John', 'Doe', 'Computer Science', 5),
(254, 2, 2, 'Jane', 'Smith', 'Information Technology', 5),
(255, 2, 3, 'Mike', 'Johnson', 'Computer Science', 5),
(256, 2, 4, 'Emily', 'Davis', 'Data Science', 5),
(257, 2, 5, 'Chris', 'Brown', 'Information Technology', 5),
(1184, 3, 1, 'John', 'Doe', 'Computer Science', 5),
(1185, 3, 2, 'Jane', 'Smith', 'Information Technology', 5),
(1186, 3, 3, 'Mike', 'Johnson', 'Computer Science', 5),
(1187, 3, 4, 'Emily', 'Davis', 'Data Science', 5),
(1188, 3, 5, 'Chris', 'Brown', 'Information Technology', 5),
(2098, 1, 1, 'John', 'Doe', 'Computer Science', 5),
(2099, 1, 2, 'Jane', 'Smith', 'Information Technology', 5),
(2100, 1, 3, 'Mike', 'Johnson', 'Computer Science', 5),
(2101, 1, 4, 'Emily', 'Davis', 'Data Science', 5),
(2102, 1, 5, 'Chris', 'Brown', 'Computer Science', 5),
(2105, 7, 1, 'John', 'Doe', 'Computer Science', 5),
(2106, 7, 2, 'Jane', 'Smith', 'Information Technology', 5),
(2107, 7, 3, 'Mike', 'Johnson', 'Computer Science', 5),
(2108, 7, 4, 'Emily', 'Davis', 'Data Science', 5),
(2109, 7, 5, 'Chris', 'Brown', 'Computer Science', 5),
(2112, 8, 1, 'John', 'Doe', 'Computer Science', 5),
(2113, 8, 2, 'Jane', 'Smith', 'Information Technology', 5),
(2114, 8, 3, 'Mike', 'Johnson', 'Computer Science', 5),
(2115, 8, 4, 'Emily', 'Davis', 'Data Science', 5),
(2116, 8, 5, 'Chris', 'Brown', 'Computer Science', 5),
(2126, 9, 1, 'John', 'Doe', 'Computer Science', 5),
(2127, 9, 2, 'Jane', 'Smith', 'Information Technology', 5),
(2128, 9, 3, 'Mike', 'Johnson', 'Computer Science', 5),
(2129, 9, 4, 'Emily', 'Davis', 'Data Science', 5),
(2130, 9, 5, 'Chris', 'Brown', 'Computer Science', 5),
(2133, 10, 1, 'John', 'Doe', 'Computer Science', 5),
(2134, 10, 2, 'Jane', 'Smith', 'Information Technology', 5),
(2135, 10, 3, 'Mike', 'Johnson', 'Computer Science', 5),
(2136, 10, 4, 'Emily', 'Davis', 'Data Science', 5),
(2137, 10, 5, 'Chris', 'Brown', 'Computer Science', 5);

-- --------------------------------------------------------

--
-- Table structure for table `user_subjects`
--

CREATE TABLE `user_subjects` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `subject_id` int(11) DEFAULT NULL,
  `subject_name` varchar(100) DEFAULT NULL,
  `units` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_subjects`
--

INSERT INTO `user_subjects` (`id`, `user_id`, `subject_id`, `subject_name`, `units`) VALUES
(106, 2, 1, 'Database Systems', 3),
(107, 2, 2, 'Web Development', 3),
(108, 2, 3, 'Data Structures', 3),
(505, 3, 1, 'Database Systems', 3),
(506, 3, 2, 'Web Development', 3),
(507, 3, 3, 'Data Structures', 3),
(906, 1, 1, 'Database Systems', 3),
(907, 1, 2, 'Web Development', 3),
(908, 1, 3, 'Data Structures', 3),
(909, 7, 1, 'Database Systems', 3),
(910, 7, 2, 'Web Development', 3),
(911, 7, 3, 'Data Structures', 3),
(912, 8, 1, 'Database Systems', 3),
(913, 8, 2, 'Web Development', 3),
(914, 8, 3, 'Data Structures', 3),
(918, 9, 1, 'Database Systems', 3),
(919, 9, 2, 'Web Development', 3),
(920, 9, 3, 'Data Structures', 3),
(921, 10, 1, 'Database Systems', 3),
(922, 10, 2, 'Web Development', 3),
(923, 10, 3, 'Data Structures', 3);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `challenges`
--
ALTER TABLE `challenges`
  ADD PRIMARY KEY (`challenge_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `challenge_progress`
--
ALTER TABLE `challenge_progress`
  ADD PRIMARY KEY (`progress_id`),
  ADD UNIQUE KEY `user_id` (`user_id`,`challenge_id`),
  ADD KEY `challenge_id` (`challenge_id`);

--
-- Indexes for table `enrollments`
--
ALTER TABLE `enrollments`
  ADD PRIMARY KEY (`enrollment_id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `subject_id` (`subject_id`);

--
-- Indexes for table `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`feedback_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `grades`
--
ALTER TABLE `grades`
  ADD PRIMARY KEY (`grade_id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `subject_id` (`subject_id`);

--
-- Indexes for table `query_logs`
--
ALTER TABLE `query_logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`student_id`);

--
-- Indexes for table `subjects`
--
ALTER TABLE `subjects`
  ADD PRIMARY KEY (`subject_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `user_enrollments`
--
ALTER TABLE `user_enrollments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `user_grades`
--
ALTER TABLE `user_grades`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `user_students`
--
ALTER TABLE `user_students`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `user_subjects`
--
ALTER TABLE `user_subjects`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `challenges`
--
ALTER TABLE `challenges`
  MODIFY `challenge_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `challenge_progress`
--
ALTER TABLE `challenge_progress`
  MODIFY `progress_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `enrollments`
--
ALTER TABLE `enrollments`
  MODIFY `enrollment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `feedback`
--
ALTER TABLE `feedback`
  MODIFY `feedback_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `grades`
--
ALTER TABLE `grades`
  MODIFY `grade_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `query_logs`
--
ALTER TABLE `query_logs`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=285;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `student_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `subjects`
--
ALTER TABLE `subjects`
  MODIFY `subject_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `user_enrollments`
--
ALTER TABLE `user_enrollments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4551;

--
-- AUTO_INCREMENT for table `user_grades`
--
ALTER TABLE `user_grades`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4551;

--
-- AUTO_INCREMENT for table `user_students`
--
ALTER TABLE `user_students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2138;

--
-- AUTO_INCREMENT for table `user_subjects`
--
ALTER TABLE `user_subjects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=924;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `challenges`
--
ALTER TABLE `challenges`
  ADD CONSTRAINT `challenges_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `challenge_progress`
--
ALTER TABLE `challenge_progress`
  ADD CONSTRAINT `challenge_progress_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `challenge_progress_ibfk_2` FOREIGN KEY (`challenge_id`) REFERENCES `challenges` (`challenge_id`) ON DELETE CASCADE;

--
-- Constraints for table `enrollments`
--
ALTER TABLE `enrollments`
  ADD CONSTRAINT `enrollments_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `enrollments_ibfk_2` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`subject_id`) ON DELETE CASCADE;

--
-- Constraints for table `feedback`
--
ALTER TABLE `feedback`
  ADD CONSTRAINT `feedback_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `grades`
--
ALTER TABLE `grades`
  ADD CONSTRAINT `grades_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `grades_ibfk_2` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`subject_id`) ON DELETE CASCADE;

--
-- Constraints for table `query_logs`
--
ALTER TABLE `query_logs`
  ADD CONSTRAINT `query_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `user_enrollments`
--
ALTER TABLE `user_enrollments`
  ADD CONSTRAINT `user_enrollments_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `user_grades`
--
ALTER TABLE `user_grades`
  ADD CONSTRAINT `user_grades_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `user_students`
--
ALTER TABLE `user_students`
  ADD CONSTRAINT `user_students_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `user_subjects`
--
ALTER TABLE `user_subjects`
  ADD CONSTRAINT `user_subjects_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
