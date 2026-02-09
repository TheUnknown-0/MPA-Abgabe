-- ============================================
-- MPA-Abgabe Migration Script
-- Transforms Berufsmesse system to MPA submission system
-- ============================================

-- Add teacher role to users
ALTER TABLE `users` 
MODIFY COLUMN `role` enum('student','teacher','admin') DEFAULT 'student';

-- Create subjects table (replaces exhibitors for MPA context)
CREATE TABLE IF NOT EXISTS `subjects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL COMMENT 'Subject name (e.g., Mathematik, Deutsch, Biologie)',
  `description` text DEFAULT NULL COMMENT 'Detailed subject description',
  `short_description` varchar(500) DEFAULT NULL COMMENT 'Brief subject description',
  `active` tinyint(1) DEFAULT 1 COMMENT 'Whether the subject is available for selection',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Create MPA topic submissions table
CREATE TABLE IF NOT EXISTS `mpa_topics` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL COMMENT 'Student who submitted the topic',
  `subject_id` int(11) NOT NULL COMMENT 'Selected subject for this topic',
  `teacher_id` int(11) DEFAULT NULL COMMENT 'Optional teacher selection (if enabled)',
  `topic_number` int(11) NOT NULL COMMENT 'Topic number (1, 2, or 3)',
  `topic_title` varchar(500) NOT NULL COMMENT 'Title of the MPA topic',
  `topic_description` text DEFAULT NULL COMMENT 'Detailed description of the topic',
  `status` enum('pending','approved','rejected') DEFAULT 'pending' COMMENT 'Approval status by teacher',
  `rejection_reason` text DEFAULT NULL COMMENT 'Reason for rejection if status is rejected',
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_topic_number` (`user_id`, `topic_number`),
  KEY `user_id` (`user_id`),
  KEY `subject_id` (`subject_id`),
  KEY `teacher_id` (`teacher_id`),
  CONSTRAINT `mpa_topics_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `mpa_topics_subject_fk` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `mpa_topics_teacher_fk` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Add new settings for MPA system
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('enable_teacher_selection', '0') -- 0 = disabled, 1 = enabled
ON DUPLICATE KEY UPDATE `setting_value` = `setting_value`;

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('submission_start', '2025-11-01T00:00') -- When students can start submitting topics
ON DUPLICATE KEY UPDATE `setting_value` = `setting_value`;

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('submission_end', '2025-12-31T23:59') -- When topic submission closes
ON DUPLICATE KEY UPDATE `setting_value` = `setting_value`;

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('max_topics_per_student', '3') -- Number of topics each student must submit
ON DUPLICATE KEY UPDATE `setting_value` = `setting_value`;

-- Insert some example subjects
INSERT INTO `subjects` (`name`, `description`, `short_description`, `active`) VALUES
('Mathematik', 'Mathematische Themen und Problemstellungen für die multiperspektivische Arbeit', 'Zahlen, Formeln und logisches Denken', 1),
('Deutsch', 'Literatur, Sprache und kulturelle Themen für die MPA', 'Literatur und Sprache analysieren', 1),
('Biologie', 'Naturwissenschaftliche Themen aus dem Bereich der Biologie', 'Leben und Organismen erforschen', 1),
('Physik', 'Physikalische Phänomene und Experimente', 'Naturgesetze verstehen', 1),
('Chemie', 'Chemische Prozesse und Experimente', 'Stoffe und Reaktionen untersuchen', 1),
('Geschichte', 'Historische Ereignisse und gesellschaftliche Entwicklungen', 'Geschichte verstehen und interpretieren', 1),
('Geographie', 'Räumliche Strukturen und globale Zusammenhänge', 'Die Welt erforschen', 1),
('Informatik', 'Programmierung, Algorithmen und digitale Systeme', 'Digitale Welten gestalten', 1);

-- Create a sample teacher user (password: teacher123)
INSERT INTO `users` (`username`, `password`, `firstname`, `lastname`, `class`, `role`) VALUES
('teacher.demo', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Demo', 'Teacher', NULL, 'teacher')
ON DUPLICATE KEY UPDATE `role` = 'teacher';

-- ============================================
-- IMPORTANT NOTES:
-- 1. The old 'exhibitors', 'registrations', 'timeslots', and 'rooms' tables are kept for backwards compatibility
--    but are no longer used in the MPA system context
-- 2. To completely remove the old system, you can run:
--    DROP TABLE IF EXISTS `registrations`;
--    DROP TABLE IF EXISTS `exhibitor_documents`;
--    DROP TABLE IF EXISTS `exhibitors`;
--    DROP TABLE IF EXISTS `timeslots`;
--    DROP TABLE IF EXISTS `rooms`;
--    DROP TABLE IF EXISTS `room_slot_capacities`;
-- 3. The new MPA system uses 'subjects' instead of 'exhibitors'
-- 4. Topics are submitted via 'mpa_topics' instead of 'registrations'
-- ============================================
