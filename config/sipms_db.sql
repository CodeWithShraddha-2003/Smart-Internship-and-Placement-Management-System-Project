-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 19, 2026 at 04:05 PM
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
-- Database: `sipms_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(100) NOT NULL,
  `role` enum('admin') DEFAULT 'admin',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `name`, `email`, `password`, `role`, `created_at`) VALUES
(1, 'Super Admin', 'admin@gmail.com', '827ccb0eea8a706c4c34a16891f84e7b', 'admin', '2026-05-11 13:55:40');

-- --------------------------------------------------------

--
-- Table structure for table `applications`
--

CREATE TABLE `applications` (
  `id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `internship_id` int(11) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Pending',
  `applied_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `applications`
--

INSERT INTO `applications` (`id`, `student_id`, `internship_id`, `status`, `applied_at`) VALUES
(1, 1, 2, 'Pending', '2026-05-11 14:24:07'),
(2, 1, 3, 'Pending', '2026-05-11 14:31:14'),
(3, 4, 5, 'Pending', '2026-05-13 06:46:51'),
(4, 5, 2, 'Pending', '2026-05-15 06:39:00'),
(5, 5, 3, 'Pending', '2026-05-15 06:42:53');

-- --------------------------------------------------------

--
-- Table structure for table `assessments`
--

CREATE TABLE `assessments` (
  `id` int(11) NOT NULL,
  `company_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `placement_id` int(11) DEFAULT NULL,
  `internship_id` int(11) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `total_marks` int(11) DEFAULT 100,
  `passing_marks` int(11) DEFAULT 70,
  `score` int(11) DEFAULT NULL,
  `percentage` int(11) DEFAULT NULL,
  `status` varchar(20) DEFAULT 'pending',
  `created_at` datetime DEFAULT current_timestamp(),
  `completed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `assessments`
--

INSERT INTO `assessments` (`id`, `company_id`, `student_id`, `placement_id`, `internship_id`, `title`, `description`, `total_marks`, `passing_marks`, `score`, `percentage`, `status`, `created_at`, `completed_at`) VALUES
(1, 5, 3, 5, NULL, 'Technical Assessment', 'Best of luck!!', 100, 70, 2, 100, 'completed', '2026-05-12 09:39:23', '2026-05-12 13:35:46'),
(3, 5, 3, 5, NULL, 'technical Assement', 'dd', 100, 70, NULL, NULL, 'pending', '2026-05-12 13:39:43', NULL),
(4, 7, 4, NULL, 5, 'Assessment', 'Best of luck!!', 100, 70, NULL, NULL, 'pending', '2026-05-13 12:26:50', NULL),
(5, 1, 5, 3, NULL, 'Technical Assessment', 'Submission of Placement Assessment', 100, 70, 3, 100, 'completed', '2026-05-14 12:08:47', '2026-05-14 12:20:09');

-- --------------------------------------------------------

--
-- Table structure for table `assessment_questions`
--

CREATE TABLE `assessment_questions` (
  `id` int(11) NOT NULL,
  `assessment_id` int(11) NOT NULL,
  `question` text NOT NULL,
  `option_a` varchar(500) NOT NULL,
  `option_b` varchar(500) NOT NULL,
  `option_c` varchar(500) NOT NULL,
  `option_d` varchar(500) NOT NULL,
  `correct_answer` char(1) NOT NULL,
  `marks` int(11) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `assessment_questions`
--

INSERT INTO `assessment_questions` (`id`, `assessment_id`, `question`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_answer`, `marks`) VALUES
(1, 1, 'Which language runs on the server side?', 'A) HTML ', 'B) CSS ', ' C) JavaScript ', 'D) PHP', 'D', 1),
(2, 1, 'Which method is used to send form data securely?', 'A) GET ', 'B) POST ', ' C) SEND ', ' D) PUSH', 'B', 1),
(3, 2, 'Which symbol is used for ID selector in CSS?', 'A) . ', 'B) #', 'C) *', 'D) @', 'B', 1),
(4, 4, 'What is the main purpose of sales operations?', 'A) Cooking food ', ' B) Managing sales process ', ' C) Driving vehicle ', ' D) Designing logo', 'B', 1),
(5, 4, 'Which software is commonly used in sales operations?', 'A) Photoshop', ' B) VLC Player ', ' C) CRM ', 'D) Paint', 'C', 1),
(6, 4, 'What does CRM stand for?', 'A) Customer Report Management  ', 'B) Customer Relationship Management ', 'C) Client Record Machine', 'D) Customer Resource Method', 'B', 1),
(7, 4, 'Which is an example of CRM software?\r\n\r\n\r\n\r\n', 'A) Notepad', 'B) Calculator', 'C) Salesforce', 'D) MS Paint', 'C', 1),
(8, 4, 'What is a sales target?\r\n\r\n\r\n\r\n', 'A) Employee salary', 'B) Expected sales goal', 'C) Office timing', 'D) Product design', 'B', 1),
(9, 5, '1. Which operating system is developed by Microsoft?\r\n\r\n\r\n\r\n', 'A) Linux', 'B) Ubuntu', 'C) Windows', 'D) macOS', 'C', 1),
(10, 5, '2. What does RAM stand for?\r\n\r\n\r\n\r\n\r\n', 'A) Random Access Memory', 'B) Read Access Memory', 'C) Rapid Access Module', 'D) Run Access Memory', 'A', 1),
(11, 5, '3. Which device is used to connect a computer to a network?\r\n\r\n\r\n\r\n\r\n', 'A) CPU', 'B) NIC', 'C) RAM', 'D) HDD', 'B', 1);

-- --------------------------------------------------------

--
-- Table structure for table `assessment_results`
--

CREATE TABLE `assessment_results` (
  `id` int(11) NOT NULL,
  `assessment_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `question_id` int(11) NOT NULL,
  `selected_answer` char(1) DEFAULT NULL,
  `is_correct` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `assessment_results`
--

INSERT INTO `assessment_results` (`id`, `assessment_id`, `student_id`, `question_id`, `selected_answer`, `is_correct`) VALUES
(1, 1, 3, 1, 'D', 1),
(2, 1, 3, 2, 'B', 1),
(3, 5, 5, 9, 'C', 1),
(4, 5, 5, 10, 'A', 1),
(5, 5, 5, 11, 'B', 1);

-- --------------------------------------------------------

--
-- Table structure for table `companies`
--

CREATE TABLE `companies` (
  `id` int(11) NOT NULL,
  `company_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(100) NOT NULL,
  `role` enum('company') DEFAULT 'company',
  `hr_name` varchar(100) DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `gst_number` varchar(100) DEFAULT NULL,
  `location` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `post_for` enum('internship','placement','both') DEFAULT 'both',
  `industry_type` varchar(100) DEFAULT NULL,
  `employee_count` varchar(50) DEFAULT NULL,
  `year_established` year(4) DEFAULT NULL,
  `status` varchar(20) DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `companies`
--

INSERT INTO `companies` (`id`, `company_name`, `email`, `password`, `role`, `hr_name`, `website`, `phone`, `gst_number`, `location`, `description`, `post_for`, `industry_type`, `employee_count`, `year_established`, `status`, `created_at`) VALUES
(1, 'TechNova Solutions', 'technova@gmail.com', '656c13ed25596aa37c0281f563051d23', 'company', 'Rahul Sharma', 'www.technova-demo.com', '9123456780', 'NG2026TECH09', 'Hinjewadi,Phase-2', 'TechNova Solutions is a leading software development company', 'both', NULL, NULL, NULL, 'approved', '2026-05-11 13:55:40'),
(2, 'Accenture', 'accenture@gmail.com', 'c8e8f2af04fd5514115f47324e5a92ce', 'company', 'Dipti Sharma', 'www.accenture-demo.com', '9875942643', 'IN2026REG56', 'Pune', 'We are looking for professional IT Engineer', 'both', NULL, NULL, NULL, 'approved', '2026-05-11 13:55:40'),
(5, 'TCS PVT  LTD', 'tcs@gmail.com', 'c99dde396cef0611f5264af1a2f04ebc', 'company', 'A.P.Chavan', 'https://www.tcs.com', '2638491639', 'GSTN5000H4', 'Mumbai', 'Tata Consultancy Services (TCS) is a leading global IT services, consulting, and digital transformation company headquartered in Mumbai, India, operating in over 55 countries with a workforce exceeding 500 employees.', 'placement', 'IT & Software', '201-500', '1980', 'approved', '2026-05-11 18:47:27'),
(6, 'Tech Mahindra Pvt Ltd', 'techmahindra@gmail.com', 'deee92a73a8a6a3cb9e210f6f7b12db4', 'company', 'S.S.John', 'https://techmahindra.www.com', '9034632821', 'GSTN59FD', 'Pune', 'A manufacturing company is an organization that transforms raw materials or components into finished goods through various production processes. These companies typically operate in sectors such as automotive, electronics, textiles, or food production.', 'internship', 'Manufacturing', '501-1000', '1970', 'pending', '2026-05-12 06:43:21'),
(7, 'Bajaj Finance', 'bajaj@gmail.com', '9c28d80e028724bc5237d2360d3dcf93', 'company', 'P.A.Lohar', 'https://bajaj.www.com', '1234567890', 'GSTN4000F2', 'Satara', 'A finance company is an organization of loans etc . These companies typically operate in sectors such as loan ,balance tranfer .', 'internship', 'Banking & Finance', '501-1000', '1970', 'approved', '2026-05-13 05:29:28');

-- --------------------------------------------------------

--
-- Table structure for table `internships`
--

CREATE TABLE `internships` (
  `id` int(11) NOT NULL,
  `title` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `designation` varchar(100) DEFAULT NULL,
  `period` varchar(50) DEFAULT NULL,
  `stipend` varchar(50) DEFAULT NULL,
  `skills` text DEFAULT NULL,
  `company_id` int(11) DEFAULT NULL,
  `company_name` varchar(100) DEFAULT NULL,
  `qualification` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `internships`
--

INSERT INTO `internships` (`id`, `title`, `description`, `designation`, `period`, `stipend`, `skills`, `company_id`, `company_name`, `qualification`, `created_at`) VALUES
(1, 'PE pharmacovigilance Intern', 'We are looking for professional Pharmacist.', 'Executive', '6-12 Months', '40000', 'Medical Coding', 2, 'Accenture', 'Postgraduate', '2026-05-11 13:55:40'),
(2, 'Data Manager', 'We are looking Management Skill Student.', 'Manager', '1-4 Months', '40000', 'Management Skill', 1, 'TechNova Solutions', 'Bachelor', '2026-05-11 13:55:40'),
(3, 'Sales Executive Intern', 'Accenture is looking for Business development and Sales Manager', 'Executive', '1-4 Months', '10000', 'Good Communication', 2, 'Accenture', 'Bachelor', '2026-05-11 13:55:40'),
(5, 'Sales Operation', 'Bajaj  is looking for Business development. ', 'Executive', '2-3 Months', '20,000/-', 'Banking Skill,Accounting Skill', 7, 'Bajaj Finance', 'Bachelor', '2026-05-13 05:56:28');

-- --------------------------------------------------------

--
-- Table structure for table `interview_schedules`
--

CREATE TABLE `interview_schedules` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `company_id` int(11) NOT NULL,
  `placement_id` int(11) DEFAULT NULL,
  `internship_id` int(11) DEFAULT NULL,
  `interview_date` date NOT NULL,
  `interview_time` time NOT NULL,
  `interview_mode` varchar(50) DEFAULT 'online',
  `interview_link` varchar(500) DEFAULT NULL,
  `venue` text DEFAULT NULL,
  `message` text DEFAULT NULL,
  `status` varchar(20) DEFAULT 'scheduled',
  `student_response` varchar(20) DEFAULT 'pending',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `interview_schedules`
--

INSERT INTO `interview_schedules` (`id`, `student_id`, `company_id`, `placement_id`, `internship_id`, `interview_date`, `interview_time`, `interview_mode`, `interview_link`, `venue`, `message`, `status`, `student_response`, `created_at`) VALUES
(1, 3, 1, 5, NULL, '2026-06-20', '11:30:00', 'online', 'https://meet.www.com', '', 'only one time attend.', 'scheduled', 'pending', '2026-05-12 08:55:57');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `company_id` int(11) DEFAULT NULL,
  `placement_id` int(11) DEFAULT NULL,
  `internship_id` int(11) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `message` text NOT NULL,
  `type` varchar(50) DEFAULT 'general',
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  `rejection_reason` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `student_id`, `company_id`, `placement_id`, `internship_id`, `title`, `message`, `type`, `is_read`, `created_at`, `rejection_reason`) VALUES
(1, 3, 1, 5, NULL, 'You are resume sorting', 'Here’s a professional and concise message you can use to inform someone that you’ve sorted or reordered a resume for clarity and impact:\r\n\r\nSubject: Resume Reordering Completed\r\n\r\nHello [Prajakta Patil],\r\n\r\nI have reviewed and reorganized your resume to ensure a clear, logical flow that highlights your most relevant skills and achievements. The sections are now arranged to maximize impact and align with standard professional formats.', 'placement', 0, '2026-05-12 01:52:44', NULL),
(6, 3, 5, NULL, NULL, 'New Assessment: Technical Assessment', '📝 New Assessment Assigned!\n\nCompany: TCS PVT  LTD\nAssessment: Technical Assessment\nTotal Marks: 100\nPassing Marks: 70 (70%)\n\nPlease login and complete the assessment.', 'assessment', 0, '2026-05-12 09:39:23', NULL),
(8, 3, 5, NULL, NULL, 'Assessment Completed: Technical Assessment', 'You have completed the assessment: Technical Assessment\nScore: 2/2 (100%)\nCongratulations! You have passed and an offer letter has been generated.', 'assessment', 0, '2026-05-12 13:35:46', NULL),
(10, 4, 1, NULL, 5, 'Sales Operation Internship', 'Resume shortlisted..', 'internship', 0, '2026-05-13 12:10:35', NULL),
(11, 4, 7, NULL, NULL, 'New Assessment: Assessment', '📝 New Assessment Assigned!\n\nCompany: Bajaj Finance\nAssessment: Assessment\nTotal Marks: 100\nPassing Marks: 70 (70%)\n\nPlease login and complete the assessment.', 'assessment', 0, '2026-05-13 12:26:50', NULL),
(12, 4, 1, NULL, 5, 'Application Approved', 'Congratulations! Internship', 'eligible', 0, '2026-05-13 16:32:03', NULL),
(13, 3, 1, NULL, 5, 'Application Rejected', 'You are not eligible for this opportunity. Reason: Required qualification Bachelor not matched, Required skills not matched', 'rejected', 0, '2026-05-13 16:32:03', NULL),
(14, 2, 1, NULL, 5, 'Application Rejected', 'You are not eligible for this opportunity. Reason: Required qualification Bachelor not matched, Required skills not matched', 'rejected', 0, '2026-05-13 16:32:03', NULL),
(15, 1, 1, NULL, 5, 'Application Rejected', 'You are not eligible for this opportunity. Reason: Required skills not matched', 'rejected', 0, '2026-05-13 16:32:03', NULL),
(28, 5, 1, NULL, 2, 'Data Manger', 'your resume is not shortlisted for the data Manager post ...your skill and qualification not matching...', 'internship', 0, '2026-05-14 11:55:22', NULL),
(29, 5, 1, 3, NULL, 'Placement Opportunity', 'Your resume shortlisted for Desktop Supporter ..', 'placement', 0, '2026-05-14 11:58:53', NULL),
(30, 5, 1, NULL, NULL, 'New Assessment: Technical Assessment', '📝 New Assessment Assigned!\n\nCompany: TechNova Solutions\nAssessment: Technical Assessment\nTotal Marks: 100\nPassing Marks: 70 (70%)\n\nPlease login and complete the assessment.', 'assessment', 0, '2026-05-14 12:08:47', NULL),
(31, 5, 1, NULL, NULL, 'Assessment Completed: Technical Assessment', 'You have completed the assessment: Technical Assessment\nScore: 3/3 (100%)\nCongratulations! You have passed and an offer letter has been generated.', 'assessment', 0, '2026-05-14 12:20:09', NULL),
(32, 5, 1, 6, NULL, 'Lab technical supporter', 'Your resume sllected of Lab technical supporter post...', 'placement', 0, '2026-05-15 11:41:02', NULL),
(33, 5, 1, NULL, 3, 'Sales Executive Intern', 'Your resume shortlisted of Sales Executive Intern', 'internship', 0, '2026-05-15 12:12:17', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `offer_letters`
--

CREATE TABLE `offer_letters` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `company_id` int(11) NOT NULL,
  `internship_id` int(11) DEFAULT NULL,
  `placement_id` int(11) DEFAULT NULL,
  `offer_type` varchar(20) NOT NULL,
  `message` text DEFAULT NULL,
  `status` varchar(20) DEFAULT 'Pending',
  `response` varchar(20) DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `offer_letters`
--

INSERT INTO `offer_letters` (`id`, `student_id`, `company_id`, `internship_id`, `placement_id`, `offer_type`, `message`, `status`, `response`, `created_at`) VALUES
(1, 1, 2, NULL, 2, 'Placement', 'Congrats! You are selected for Placement', 'Pending', 'Accepted', '2026-05-11 14:37:06'),
(3, 3, 5, NULL, 5, 'placement', 'Congratulations! You have successfully completed the assessment with 100% marks.\n\nBased on your performance, we are pleased to offer you the position.\n\nAssessment: Technical Assessment\nScore: 2/2 (100%)\n\nPlease contact HR for further proceedings.', 'Pending', 'Accepted', '2026-05-12 08:05:46'),
(4, 5, 1, NULL, 3, 'placement', 'Congratulations! You have successfully completed the assessment with 100% marks.\n\nBased on your performance, we are pleased to offer you the position.\n\nAssessment: Technical Assessment\nScore: 3/3 (100%)\n\nPlease contact HR for further proceedings.', 'Pending', 'Accepted', '2026-05-14 06:50:09'),
(5, 5, 2, NULL, 6, 'Placement', 'Congrats! You are selected for Placement', 'Pending', 'Rejected', '2026-05-15 06:12:12'),
(6, 5, 2, 3, NULL, 'Internship', 'Congrats! You are selected for Internship', 'Pending', 'Accepted', '2026-05-15 06:43:59');

-- --------------------------------------------------------

--
-- Table structure for table `placements`
--

CREATE TABLE `placements` (
  `id` int(11) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `company_id` int(11) DEFAULT NULL,
  `company_name` varchar(100) DEFAULT NULL,
  `qualification` varchar(100) DEFAULT NULL,
  `experience` varchar(100) DEFAULT NULL,
  `designation` varchar(100) DEFAULT NULL,
  `salary` varchar(100) DEFAULT NULL,
  `skills` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `location_type` varchar(50) DEFAULT NULL,
  `job_location` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `placements`
--

INSERT INTO `placements` (`id`, `title`, `company_id`, `company_name`, `qualification`, `experience`, `designation`, `salary`, `skills`, `description`, `created_at`, `location_type`, `job_location`) VALUES
(1, 'Medical Coding', 2, 'Accenture', 'Postgraduate', '1-2 Years', 'Manager', '50000', 'Coding Knowledge,Typing Skill', 'We are looking for professional coder.', '2026-05-11 13:55:40', NULL, NULL),
(2, 'Medical Writing', 2, 'Accenture', 'Bachelor', '0-1 Years', 'Executive', '10000', 'Good Communication,Medical knowledge', 'We are looking for professional Student.', '2026-05-11 13:55:40', NULL, NULL),
(3, 'Desktop Supporter', 1, 'TechNova Solutions', 'Bachelor', '1-2 Years', 'Supporter', '20000', 'Good Communication', 'we are looking for professional student.', '2026-05-11 13:55:40', NULL, NULL),
(5, 'Software Developer', 5, 'TCS PVT  LTD', 'Postgraduate', '1-2 Years', 'Developer', '4.5  LPA', 'Good Programming Skill,Web Developement Knowledge', 'Software Developers, also known as programmers, are the creative brains behind computer programs. They work in a variety of industries, including technology.\r\n\r\n', '2026-05-11 19:08:17', 'office', 'Mumbai,Maharastra'),
(6, 'Lab technical suppoter', 2, 'Accenture', 'Bachelor', '0-1 Years', 'Executive', '25,000/-', 'Good Communication', 'Good ', '2026-05-15 06:09:35', 'office', 'Mumbai,Maharastra');

-- --------------------------------------------------------

--
-- Table structure for table `placement_applications`
--

CREATE TABLE `placement_applications` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `placement_id` int(11) NOT NULL,
  `applied_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `placement_applications`
--

INSERT INTO `placement_applications` (`id`, `student_id`, `placement_id`, `applied_at`) VALUES
(1, 1, 2, '2026-05-11 14:35:16'),
(3, 3, 5, '2026-05-11 20:31:31'),
(4, 5, 3, '2026-05-14 06:34:34'),
(5, 5, 6, '2026-05-15 06:11:41');

-- --------------------------------------------------------

--
-- Table structure for table `placement_notifications`
--

CREATE TABLE `placement_notifications` (
  `id` int(11) NOT NULL,
  `placement_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `message` text DEFAULT NULL,
  `notified_at` datetime NOT NULL,
  `status` varchar(20) DEFAULT 'sent'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `placement_notifications`
--

INSERT INTO `placement_notifications` (`id`, `placement_id`, `student_id`, `message`, `notified_at`, `status`) VALUES
(1, 5, 3, 'You are Selected of Software Developer placements.', '2026-05-12 00:59:58', 'sent'),
(2, 5, 2, 'You are Selected of Software Developer placements.', '2026-05-12 00:59:58', 'sent'),
(5, 5, 3, 'you are selected of Software Developer ....', '2026-05-12 01:27:14', 'sent'),
(6, 5, 2, 'you are selected of Software Developer ....', '2026-05-12 01:27:14', 'sent'),
(7, 5, 3, '', '2026-05-12 01:53:26', 'sent'),
(8, 5, 2, '', '2026-05-12 01:53:26', 'sent');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(100) NOT NULL,
  `role` enum('student') DEFAULT 'student',
  `designation` varchar(100) DEFAULT NULL,
  `experience` varchar(20) DEFAULT NULL,
  `skills` text DEFAULT NULL,
  `qualification` varchar(100) DEFAULT NULL,
  `expected_salary` varchar(50) DEFAULT NULL,
  `location` varchar(100) DEFAULT NULL,
  `apply_for` enum('internship','placement','both') DEFAULT 'both',
  `passout_year` varchar(10) DEFAULT NULL,
  `university_name` varchar(200) DEFAULT NULL,
  `resume` varchar(255) DEFAULT NULL,
  `status` varchar(20) DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`id`, `name`, `email`, `password`, `role`, `designation`, `experience`, `skills`, `qualification`, `expected_salary`, `location`, `apply_for`, `passout_year`, `university_name`, `resume`, `status`, `created_at`) VALUES
(1, 'shreya sambhaji Thorat', 'shreya@gmail.com', '827ccb0eea8a706c4c34a16891f84e7b', 'student', 'HR', '1', 'java', 'Bachelor', '20000', 'pune', 'both', NULL, NULL, 'Sample CV.pdf', 'active', '2026-05-11 13:55:40'),
(2, 'Shraddha Haridas Autade', 'shraddha@gmail.com', '827ccb0eea8a706c4c34a16891f84e7b', 'student', 'Developer', '1', 'Programming Skill', 'Postgraduate', '25000', 'pune', 'both', NULL, NULL, 'Sample CV.pdf', 'active', '2026-05-11 13:55:40'),
(3, 'prajakta Patil', 'prajakta@gmail.com', '062727e82511b5b5fb9251f006b22360', 'student', 'Freshers', '0', 'PHP,Java', 'Postgraduate', '25,000/-', 'Pune', 'both', '2021', 'Shivaji University', 'Sample CV.docx', 'active', '2026-05-11 15:32:03'),
(4, 'sakshi Chavan', 'sakshi@gmail.com', '2b74f124d93d105484bd00f8556fb0ee', 'student', 'Freshers', '0', 'Banking Skill,Accounting Skill', 'Bachelor', '10,000/-', 'Satara', 'internship', '2023', 'Pune University', 'Sample CV.pdf', 'active', '2026-05-13 05:50:00'),
(5, 'Swarupa Lohar', 'swarupa@gmail.com', '3a99574a7a683e217d3efa0e095ff906', 'student', 'Junior Medical Writing', '1', 'Good Communication,Medical knowledge', 'Bachelor', '25,000/-', 'Satara', 'placement', '2024', 'Pune University', 'Sample CV.pdf', 'active', '2026-05-13 15:21:37');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `applications`
--
ALTER TABLE `applications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `internship_id` (`internship_id`);

--
-- Indexes for table `assessments`
--
ALTER TABLE `assessments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `assessment_questions`
--
ALTER TABLE `assessment_questions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `assessment_results`
--
ALTER TABLE `assessment_results`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `companies`
--
ALTER TABLE `companies`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `internships`
--
ALTER TABLE `internships`
  ADD PRIMARY KEY (`id`),
  ADD KEY `company_id` (`company_id`);

--
-- Indexes for table `interview_schedules`
--
ALTER TABLE `interview_schedules`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `company_id` (`company_id`);

--
-- Indexes for table `offer_letters`
--
ALTER TABLE `offer_letters`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `company_id` (`company_id`),
  ADD KEY `internship_id` (`internship_id`),
  ADD KEY `placement_id` (`placement_id`);

--
-- Indexes for table `placements`
--
ALTER TABLE `placements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `company_id` (`company_id`);

--
-- Indexes for table `placement_applications`
--
ALTER TABLE `placement_applications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `placement_id` (`placement_id`);

--
-- Indexes for table `placement_notifications`
--
ALTER TABLE `placement_notifications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `applications`
--
ALTER TABLE `applications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `assessments`
--
ALTER TABLE `assessments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `assessment_questions`
--
ALTER TABLE `assessment_questions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `assessment_results`
--
ALTER TABLE `assessment_results`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `companies`
--
ALTER TABLE `companies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `internships`
--
ALTER TABLE `internships`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `interview_schedules`
--
ALTER TABLE `interview_schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `offer_letters`
--
ALTER TABLE `offer_letters`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `placements`
--
ALTER TABLE `placements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `placement_applications`
--
ALTER TABLE `placement_applications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `placement_notifications`
--
ALTER TABLE `placement_notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `applications`
--
ALTER TABLE `applications`
  ADD CONSTRAINT `applications_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `applications_ibfk_2` FOREIGN KEY (`internship_id`) REFERENCES `internships` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `internships`
--
ALTER TABLE `internships`
  ADD CONSTRAINT `internships_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `offer_letters`
--
ALTER TABLE `offer_letters`
  ADD CONSTRAINT `offer_letters_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `offer_letters_ibfk_2` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `offer_letters_ibfk_3` FOREIGN KEY (`internship_id`) REFERENCES `internships` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `offer_letters_ibfk_4` FOREIGN KEY (`placement_id`) REFERENCES `placements` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `placements`
--
ALTER TABLE `placements`
  ADD CONSTRAINT `placements_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `placement_applications`
--
ALTER TABLE `placement_applications`
  ADD CONSTRAINT `placement_applications_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `placement_applications_ibfk_2` FOREIGN KEY (`placement_id`) REFERENCES `placements` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
