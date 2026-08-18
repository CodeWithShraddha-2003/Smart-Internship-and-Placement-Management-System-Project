-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 10, 2026 at 01:39 PM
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
-- Table structure for table `applications`
--

CREATE TABLE `applications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `internship_id` int(11) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Pending',
  `location` varchar(255) DEFAULT NULL,
  `student_id` int(11) DEFAULT NULL,
  `qualification` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `applications`
--

INSERT INTO `applications` (`id`, `user_id`, `internship_id`, `status`, `location`, `student_id`, `qualification`) VALUES
(1, NULL, 28, 'Pending', 'pune', 10, ''),
(3, NULL, 1, 'Pending', 'pune', 10, NULL),
(4, NULL, 26, 'Pending', 'pune', 10, NULL),
(5, NULL, 27, 'Pending', 'pune', 11, ''),
(6, NULL, 27, 'Pending', NULL, 10, NULL),
(7, NULL, 30, 'Pending', NULL, 10, NULL),
(8, NULL, 31, 'Pending', NULL, 10, NULL);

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
  `company` varchar(100) DEFAULT NULL,
  `qualification` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `internships`
--

INSERT INTO `internships` (`id`, `title`, `description`, `designation`, `period`, `stipend`, `skills`, `company`, `qualification`) VALUES
(29, 'PE pharmacovigilance Intern', 'We are looking for professional Pharmacist.', 'Excutive', '6-12 Months', '40,000/-', 'Medical Coding', 'Accenture', 'Postgraduate'),
(30, 'Data Manager', 'We are looking Management Skill Student.', 'Manager', '1-4 Months', '40,000/-', 'Management Skill', 'TechNova Solutions', 'Bachelor'),
(31, 'Sales Executive Intern', 'Accenture Pvt.ltd  is looking for Business development and Sales Manager to join our dynamic team .', 'Executive', '1-4 Months', '10,000/-', 'Good Communication', 'Accenture', 'Bachelor');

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
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `response` varchar(20) DEFAULT 'Pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `offer_letters`
--

INSERT INTO `offer_letters` (`id`, `student_id`, `company_id`, `internship_id`, `placement_id`, `offer_type`, `message`, `status`, `created_at`, `response`) VALUES
(3, 10, 17, 31, NULL, 'Internship', 'Congrats! You are selected for Internship', 'Pending', '2026-05-10 11:18:12', 'Rejected'),
(4, 10, 17, NULL, 3, 'Placement', 'Congrats! You are selected for Placement', 'Pending', '2026-05-10 11:18:34', 'Accepted'),
(5, 10, 12, NULL, 4, 'Placement', 'Congrats! You are selected for Placement', 'Pending', '2026-05-10 11:26:35', 'Pending');

-- --------------------------------------------------------

--
-- Table structure for table `placements`
--

CREATE TABLE `placements` (
  `id` int(11) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `company` varchar(255) DEFAULT NULL,
  `qualification` varchar(100) DEFAULT NULL,
  `experience` varchar(100) DEFAULT NULL,
  `designation` varchar(100) DEFAULT NULL,
  `salary` varchar(100) DEFAULT NULL,
  `skills` text DEFAULT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `placements`
--

INSERT INTO `placements` (`id`, `title`, `company`, `qualification`, `experience`, `designation`, `salary`, `skills`, `description`) VALUES
(2, 'Medical Coding', 'Accenture', 'Postgraduate', '1-2 Years', 'Manager', '50,000/-', 'Coding Knowledge,Typing  Skill', 'We are looking for professional coder.'),
(3, 'Medical Writting', 'Accenture', 'Bachelor', '0-1 Years', 'Excutive', '10,000/-', 'Good Communication,Medical knowledge', 'We are looking for professional Student.'),
(4, 'Desktop Supporter', 'TechNova Solutions', 'Bachelor', '1-2 Years', 'Supporter', '20,000/-', 'Good Communication', 'we are looking for professional student.');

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
(1, 10, 1, '2026-05-07 18:43:31'),
(2, 11, 1, '2026-05-07 19:30:17'),
(0, 10, 3, '2026-05-10 09:31:24'),
(0, 10, 4, '2026-05-10 09:47:33');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(100) DEFAULT NULL,
  `role` enum('student','admin','company') DEFAULT 'student',
  `designation` varchar(100) DEFAULT NULL,
  `experience` varchar(20) DEFAULT NULL,
  `skills` text DEFAULT NULL,
  `qualification` varchar(100) DEFAULT NULL,
  `expected_salary` varchar(50) DEFAULT NULL,
  `location` varchar(100) DEFAULT NULL,
  `resume` varchar(255) DEFAULT NULL,
  `gst_number` varchar(100) DEFAULT NULL,
  `status` varchar(20) DEFAULT 'pending',
  `company_name` varchar(100) DEFAULT NULL,
  `hr_name` varchar(100) DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `designation`, `experience`, `skills`, `qualification`, `expected_salary`, `location`, `resume`, `gst_number`, `status`, `company_name`, `hr_name`, `website`, `phone`, `description`) VALUES
(9, 'Admin', 'admin@gmail.com', '827ccb0eea8a706c4c34a16891f84e7b', 'admin', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'pending', NULL, NULL, NULL, NULL, NULL),
(10, 'shreya  sambhaji Thorat', 'shreya@gmail.com', '827ccb0eea8a706c4c34a16891f84e7b', 'student', 'HR', '1', 'java', 'Bachelor', '20000', 'pune', 'Sample CV.pdf', NULL, 'pending', NULL, NULL, NULL, NULL, NULL),
(11, 'Shraddha Haridas Autade', 'shraddha@gmail.com', '827ccb0eea8a706c4c34a16891f84e7b', 'student', 'Developer', '1', 'Programming Skill', 'Postgraduate', '25,000/-', 'pune', 'Sample CV.pdf', NULL, 'pending', NULL, NULL, NULL, NULL, NULL),
(12, 'TechNova Solutions', 'technova@gmail.com', '656c13ed25596aa37c0281f563051d23', 'company', NULL, NULL, NULL, NULL, NULL, 'Hinjewadi,Phase-2', NULL, 'NG2026TECH09', 'approved', 'TechNova Solutions', 'Rahul Sharma', 'www.technova-demo.com', '9123456780', 'TechNova Solutions is a leading software development and cloud technology company specializing in web applications, cloud infrastructure, and enterprise solutions. The company provides innovative IT services to startups, educational institutions, and business organizations. TechNova focuses on delivering scalable, secure, and user-friendly digital solutions using modern technologies such as PHP, AWS, DevOps, and AI-based systems. The company also offers internship opportunities for students in web development, cloud computing, and software engineering to help them gain real-world industry experience.'),
(14, 'Symboisis Pvt.Ltd', 'symboisis@gmail.com', '71c1f3cb8aee33e95881b17d308410fe', 'company', NULL, NULL, NULL, NULL, NULL, 'Kharadi', NULL, 'IN2026REG88', 'approved', 'Symboisis Pvt.Ltd', 'Kirti Sharma', 'www.symboisis-demo.com', '9105942643', 'focus on industries such as BFSI (Banking, Financial Services, and Insurance), FMCG (Fast-Moving Consumer Goods), Healthcare, Logistics, and Manufacturing.'),
(17, 'Accenture', 'accenture@gmail.com', 'c8e8f2af04fd5514115f47324e5a92ce', 'company', NULL, NULL, NULL, NULL, NULL, 'Pune', NULL, 'IN2026REG56', 'approved', 'Accenture', 'Dipti Sharma', 'www.accenture-demo.com', '9875942643', 'We are looking for professional IT Engineer'),
(22, 'TCS PVT  LTD', 'tcs@gmail.com', '49fe331d90e01134b4add7ce18a5a607', 'company', NULL, NULL, NULL, NULL, NULL, 'Pune', NULL, 'GSI3RJHN4', 'pending', 'TCS PVT  LTD', 'H.A.Patil', 'www.tcs.demo.com', '1234567890', 'We are looking for professional IT Engineer');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `applications`
--
ALTER TABLE `applications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `internships`
--
ALTER TABLE `internships`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `offer_letters`
--
ALTER TABLE `offer_letters`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `placements`
--
ALTER TABLE `placements`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `applications`
--
ALTER TABLE `applications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `internships`
--
ALTER TABLE `internships`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `offer_letters`
--
ALTER TABLE `offer_letters`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `placements`
--
ALTER TABLE `placements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
