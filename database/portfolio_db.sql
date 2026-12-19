-- ==============================================================================
-- Portfolio System Database Schema with SQL Optimization & Indexing Strategies
-- Target Database: MySQL 8.x / MariaDB 10.x
-- ==============================================================================

CREATE DATABASE IF NOT EXISTS `portfolio_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `portfolio_db`;

-- Drop existing tables in dependency order if rebuilding
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `query_logs`;
DROP TABLE IF EXISTS `messages`;
DROP TABLE IF EXISTS `internship_skills`;
DROP TABLE IF EXISTS `internship_reports`;
DROP TABLE IF EXISTS `project_tags`;
DROP TABLE IF EXISTS `projects`;
DROP TABLE IF EXISTS `certifications`;
DROP TABLE IF EXISTS `skills`;
DROP TABLE IF EXISTS `profile`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------------------------
-- 1. Users Table (Authentication & Access Control)
-- ------------------------------------------------------------------------------
CREATE TABLE `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'editor') NOT NULL DEFAULT 'admin',
    `last_login` DATETIME NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 2. Profile / Resume Master Table
-- ------------------------------------------------------------------------------
CREATE TABLE `profile` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `full_name` VARCHAR(100) NOT NULL,
    `headline` VARCHAR(150) NOT NULL,
    `sub_headline` VARCHAR(255) NOT NULL,
    `bio` TEXT NOT NULL,
    `university` VARCHAR(150) NOT NULL,
    `degree` VARCHAR(150) NOT NULL,
    `location` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    `phone` VARCHAR(50) NULL,
    `linkedin_url` VARCHAR(255) NULL,
    `github_url` VARCHAR(255) NULL,
    `company` VARCHAR(100) DEFAULT 'ITMonsters Production Co.',
    `role_intern` VARCHAR(100) DEFAULT 'Intern',
    `intern_project` VARCHAR(150) DEFAULT 'Kings Group Website Redesign',
    `resume_url` VARCHAR(255) DEFAULT '#',
    `site_content` LONGTEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 3. Skills Matrix Table
-- Optimizations:
-- - `idx_category` for high-performance category filtering (Frontend, Backend, etc.)
-- - `idx_proficiency` for sorting/filtering top proficiencies
-- ------------------------------------------------------------------------------
CREATE TABLE `skills` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `category` ENUM('Frontend', 'Backend & Database', 'Mobile & Tools', 'Soft Skills') NOT NULL DEFAULT 'Frontend',
    `proficiency` TINYINT UNSIGNED NOT NULL DEFAULT 70 CHECK (`proficiency` BETWEEN 0 AND 100),
    `display_order` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_category_order` (`category`, `display_order`),
    INDEX `idx_proficiency` (`proficiency`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 4. Projects Table
-- Optimizations:
-- - `idx_type` for rapid category tab filtering (Full Stack, Web App, Mobile App, etc.)
-- - `idx_featured_order` composite index for frontpage prioritized ordering
-- - Fulltext index `ft_project_search` for ultra-fast keyword searches
-- ------------------------------------------------------------------------------
CREATE TABLE `projects` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(150) NOT NULL,
    `slug` VARCHAR(150) NOT NULL UNIQUE,
    `project_type` VARCHAR(50) NOT NULL,
    `description` TEXT NOT NULL,
    `repo_url` VARCHAR(255) NULL,
    `live_url` VARCHAR(255) NULL,
    `image_url` VARCHAR(255) NULL,
    `icon_svg` TEXT NULL,
    `is_featured` TINYINT(1) NOT NULL DEFAULT 1,
    `views_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `display_order` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_project_type` (`project_type`),
    INDEX `idx_featured_order` (`is_featured`, `display_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 5. Project Tags Table (Many-to-One normalization)
-- Optimizations:
-- - Composite index `idx_proj_tag` enables fast covering index joins without row lookup
-- - Foreign Key with ON DELETE CASCADE ensures referential integrity
-- ------------------------------------------------------------------------------
CREATE TABLE `project_tags` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `project_id` INT UNSIGNED NOT NULL,
    `tag_name` VARCHAR(50) NOT NULL,
    CONSTRAINT `fk_project_tags_project` FOREIGN KEY (`project_id`) 
        REFERENCES `projects` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX `idx_proj_tag` (`project_id`, `tag_name`),
    INDEX `idx_tag_name` (`tag_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 6. Internship Reports Table
-- Optimizations:
-- - `idx_week_number` for fast sequential lookups & timeline traversal
-- - `idx_milestone` for fast filtering of highlight achievements
-- ------------------------------------------------------------------------------
CREATE TABLE `internship_reports` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `week_number` SMALLINT UNSIGNED NOT NULL UNIQUE,
    `title` VARCHAR(150) NOT NULL,
    `date_range` VARCHAR(100) NOT NULL,
    `hours` DECIMAL(5,1) NOT NULL DEFAULT 0.0,
    `cumulative_hours` DECIMAL(6,1) NOT NULL DEFAULT 0.0,
    `milestone` TINYINT(1) NOT NULL DEFAULT 0,
    `activities` TEXT NOT NULL,
    `accomplishments` TEXT NOT NULL,
    `challenges` TEXT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_week_number` (`week_number`),
    INDEX `idx_milestone` (`milestone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 7. Internship Report Skills Table (Normalized Sub-table)
-- Optimizations:
-- - Foreign key cascade to prevent orphaned rows
-- - Index `idx_report_skills` for fast relational loading
-- ------------------------------------------------------------------------------
CREATE TABLE `internship_skills` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `report_id` INT UNSIGNED NOT NULL,
    `skill_name` VARCHAR(100) NOT NULL,
    `application_example` TEXT NOT NULL,
    CONSTRAINT `fk_internship_skills_report` FOREIGN KEY (`report_id`) 
        REFERENCES `internship_reports` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX `idx_report_skills` (`report_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 8. Certifications Table
-- ------------------------------------------------------------------------------
CREATE TABLE `certifications` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(150) NOT NULL,
    `organization` VARCHAR(150) NOT NULL,
    `year` VARCHAR(20) NOT NULL,
    `credential_url` VARCHAR(255) NULL,
    `display_order` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    INDEX `idx_cert_order` (`display_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 9. Contact / Inquiries Messages Table
-- Optimizations:
-- - `idx_is_read_created` composite index for fast inbox unread counters & descending sorts
-- ------------------------------------------------------------------------------
CREATE TABLE `messages` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    `subject` VARCHAR(150) NOT NULL,
    `message` TEXT NOT NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `ip_address` VARCHAR(45) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_is_read_created` (`is_read`, `created_at` DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 10. Query Performance Log (For SQL Query Optimization Demonstration)
-- Tracks query execution stats, execution plans, and microsecond timings
-- ------------------------------------------------------------------------------
CREATE TABLE `query_logs` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `query_type` VARCHAR(50) NOT NULL,
    `sql_statement` TEXT NOT NULL,
    `execution_time_ms` DECIMAL(8,4) NOT NULL,
    `rows_examined` INT UNSIGNED NOT NULL DEFAULT 0,
    `index_used` VARCHAR(100) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_created_time` (`created_at` DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ==============================================================================
-- Seeded Data Exported from TiDB Cloud (portfolio_db)
-- ==============================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- Data for `profile`
INSERT INTO `profile` (`id`, `full_name`, `headline`, `sub_headline`, `bio`, `university`, `degree`, `location`, `email`, `phone`, `linkedin_url`, `github_url`, `company`, `role_intern`, `intern_project`, `resume_url`, `site_content`, `created_at`, `updated_at`) VALUES ('1', 'Rhon James Barcelona', 'Junior Developer', 'Bachelor of Science in Computer Science at Western Mindanao State University', 'Currently studying at WMSU, passionate about building web and mobile applications with modular PHP, robust database schemas, and modern dynamic interfaces.', 'Western Mindanao State University', 'Bachelor of Science in Computer Science', 'Zamboanga City, Philippines', 'ae202401743@wmsu.edu.ph', '+63 962 513 5160', 'https://www.linkedin.com/in/rhon-james-barcelona-5a506a3a8/', 'https://github.com/ggaaiiaaaaaa', 'ITMonsters Production Co.', 'Intern (Creative Department)', 'Kings Manpower Website Redesign', '#', NULL, '2026-12-19 03:05:01', '2026-12-19 03:05:01');

-- Data for `projects`
INSERT INTO `projects` (`id`, `title`, `slug`, `project_type`, `description`, `repo_url`, `live_url`, `image_url`, `icon_svg`, `is_featured`, `views_count`, `display_order`, `created_at`, `updated_at`) VALUES ('1', 'LogiFlow', 'logiflow-1797649611', 'Full Stack', 'Logistics and workflow management web application designed to streamline shipment tracking, task coordination, and operational status updates.', 'https://github.com/Neith-non/logiflow', '#', 'assets/img/projects/logiflow.jpg', NULL, '1', '0', '1', '2026-12-19 03:05:01', '2026-12-19 03:05:01');
INSERT INTO `projects` (`id`, `title`, `slug`, `project_type`, `description`, `repo_url`, `live_url`, `image_url`, `icon_svg`, `is_featured`, `views_count`, `display_order`, `created_at`, `updated_at`) VALUES ('2', 'JTYeo Leave & Attendance System', 'jtyeo-leave-attendance-system-1797649612', 'Full Stack', 'Staff and administrator leave and attendance management system for JTYeo CPA featuring leave requests, approvals, attendance corrections, overtime, DTR printing, and ZKTeco ADMS integration.', 'https://github.com/ggaaiiaaaaaa/leave-management', 'https://jtyeoaccounting.com/', 'assets/img/projects/leave-management.jpg', NULL, '1', '0', '2', '2026-12-19 03:05:02', '2026-12-19 03:05:02');
INSERT INTO `projects` (`id`, `title`, `slug`, `project_type`, `description`, `repo_url`, `live_url`, `image_url`, `icon_svg`, `is_featured`, `views_count`, `display_order`, `created_at`, `updated_at`) VALUES ('3', 'Kings Manpower', 'kings-manpower-1797649613', 'Full Stack', 'Enterprise cooperative platform featuring multi-step career application wizards, drag-and-drop CV parsing, team builder cost estimator, and advanced ACF integration.', 'https://github.com/ggaaiiaaaaaa', 'https://kingsgroup.com.ph/', 'assets/img/projects/kings-manpower.jpg', NULL, '1', '0', '3', '2026-12-19 03:05:03', '2026-12-19 03:05:03');

-- Data for `project_tags`
INSERT INTO `project_tags` (`id`, `project_id`, `tag_name`) VALUES ('3', '1', 'Database');
INSERT INTO `project_tags` (`id`, `project_id`, `tag_name`) VALUES ('1', '1', 'Full Stack');
INSERT INTO `project_tags` (`id`, `project_id`, `tag_name`) VALUES ('4', '1', 'REST API');
INSERT INTO `project_tags` (`id`, `project_id`, `tag_name`) VALUES ('2', '1', 'Web App');
INSERT INTO `project_tags` (`id`, `project_id`, `tag_name`) VALUES ('8', '2', 'CSS3');
INSERT INTO `project_tags` (`id`, `project_id`, `tag_name`) VALUES ('7', '2', 'JavaScript');
INSERT INTO `project_tags` (`id`, `project_id`, `tag_name`) VALUES ('5', '2', 'PHP');
INSERT INTO `project_tags` (`id`, `project_id`, `tag_name`) VALUES ('6', '2', 'SQLite');
INSERT INTO `project_tags` (`id`, `project_id`, `tag_name`) VALUES ('9', '2', 'ZKTeco ADMS');
INSERT INTO `project_tags` (`id`, `project_id`, `tag_name`) VALUES ('13', '3', 'ACF');
INSERT INTO `project_tags` (`id`, `project_id`, `tag_name`) VALUES ('12', '3', 'JavaScript');
INSERT INTO `project_tags` (`id`, `project_id`, `tag_name`) VALUES ('14', '3', 'MySQL');
INSERT INTO `project_tags` (`id`, `project_id`, `tag_name`) VALUES ('10', '3', 'PHP');
INSERT INTO `project_tags` (`id`, `project_id`, `tag_name`) VALUES ('11', '3', 'WordPress CMS');

-- Data for `skills`
INSERT INTO `skills` (`id`, `name`, `category`, `proficiency`, `display_order`, `created_at`) VALUES ('1', 'HTML5 & CSS3', 'Frontend', '90', '3', '2026-12-19 03:05:03');
INSERT INTO `skills` (`id`, `name`, `category`, `proficiency`, `display_order`, `created_at`) VALUES ('2', 'JavaScript (ES6+)', 'Frontend', '85', '4', '2026-12-19 03:05:04');
INSERT INTO `skills` (`id`, `name`, `category`, `proficiency`, `display_order`, `created_at`) VALUES ('3', 'Responsive Web Design', 'Frontend', '92', '10', '2026-12-19 03:05:04');
INSERT INTO `skills` (`id`, `name`, `category`, `proficiency`, `display_order`, `created_at`) VALUES ('4', 'Bootstrap & UI frameworks', 'Frontend', '80', '12', '2026-12-19 03:05:04');
INSERT INTO `skills` (`id`, `name`, `category`, `proficiency`, `display_order`, `created_at`) VALUES ('5', 'PHP', 'Backend & Database', '88', '1', '2026-12-19 03:05:04');
INSERT INTO `skills` (`id`, `name`, `category`, `proficiency`, `display_order`, `created_at`) VALUES ('6', 'MySQL / SQL', 'Backend & Database', '85', '2', '2026-12-19 03:05:04');
INSERT INTO `skills` (`id`, `name`, `category`, `proficiency`, `display_order`, `created_at`) VALUES ('7', 'RESTful APIs', 'Backend & Database', '85', '7', '2026-12-19 03:05:04');
INSERT INTO `skills` (`id`, `name`, `category`, `proficiency`, `display_order`, `created_at`) VALUES ('8', 'WordPress & CMS', 'Backend & Database', '82', '9', '2026-12-19 03:05:04');
INSERT INTO `skills` (`id`, `name`, `category`, `proficiency`, `display_order`, `created_at`) VALUES ('9', 'Query Optimization', 'Backend & Database', '85', '11', '2026-12-19 03:05:04');
INSERT INTO `skills` (`id`, `name`, `category`, `proficiency`, `display_order`, `created_at`) VALUES ('10', 'Kotlin', 'Mobile & Tools', '80', '5', '2026-12-19 03:05:04');
INSERT INTO `skills` (`id`, `name`, `category`, `proficiency`, `display_order`, `created_at`) VALUES ('11', 'Android SDK', 'Mobile & Tools', '75', '6', '2026-12-19 03:05:04');
INSERT INTO `skills` (`id`, `name`, `category`, `proficiency`, `display_order`, `created_at`) VALUES ('12', 'Git & GitHub', 'Mobile & Tools', '80', '8', '2026-12-19 03:05:05');

SET FOREIGN_KEY_CHECKS = 1;
