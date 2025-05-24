-- Create database
CREATE DATABASE IF NOT EXISTS `note_management` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `note_management`;

-- Account Table
CREATE TABLE `account` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `email` VARCHAR(128) NOT NULL UNIQUE,
  `display_name` VARCHAR(128) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `is_verified` BOOLEAN DEFAULT FALSE,
  `verification_token` VARCHAR(64),
  `reset_token` VARCHAR(64),
  `reset_token_expires` DATETIME,
  `profile_picture` varchar(255)
);

-- Label Table (1 account : many labels)
CREATE TABLE `label` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `account_id` INT NOT NULL,
  `name` VARCHAR(64) NOT NULL,
  FOREIGN KEY (`account_id`) REFERENCES `account`(`id`) ON DELETE CASCADE
);

-- Note Table
CREATE TABLE `note` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `account_id` INT NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `content` TEXT NOT NULL,
  `date_modified` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `is_pinned` BOOLEAN DEFAULT FALSE,
  `pinned_at` DATETIME DEFAULT NULL,
  `is_locked` BOOLEAN DEFAULT FALSE,
  `lock_password_hash` VARCHAR(255) DEFAULT NULL,
  FOREIGN KEY (`account_id`) REFERENCES `account`(`id`) ON DELETE CASCADE
);

-- Attachment Table (1 note : many attachments)
CREATE TABLE `attachment` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `note_id` INT NOT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `uploaded_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`note_id`) REFERENCES `note`(`id`) ON DELETE CASCADE
);

-- Junction Table: Note - Label (many-to-many)
CREATE TABLE `note_label` (
  `note_id` INT NOT NULL,
  `label_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  PRIMARY KEY (`note_id`, `label_id`),
  FOREIGN KEY (`note_id`) REFERENCES `note`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`label_id`) REFERENCES `label`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `account`(`id`) ON DELETE CASCADE
);

-- Shared Notes Table (many-to-many with permissions)
CREATE TABLE `shared_note` (
  `note_id` INT NOT NULL,
  `shared_with_id` INT NOT NULL, -- recipient
  `owner_id` INT NOT NULL,
  `can_edit` BOOLEAN DEFAULT FALSE,
  `shared_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`note_id`, `shared_with_id`),
  FOREIGN KEY (`note_id`) REFERENCES `note`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`shared_with_id`) REFERENCES `account`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`owner_id`) REFERENCES `account`(`id`) ON DELETE CASCADE
);

-- Log Table (1 shared_note : many logs)
CREATE TABLE `log` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `note_id` INT NOT NULL,
  `shared_with_id` INT NOT NULL,
  `action` VARCHAR(255) NOT NULL,
  `timestamp` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`note_id`, `shared_with_id`) REFERENCES `shared_note`(`note_id`, `shared_with_id`) ON DELETE CASCADE
);

-- Preferences Table (optional)
CREATE TABLE `preference` (
  `account_id` INT PRIMARY KEY,
  `font_size` VARCHAR(16) DEFAULT 'medium',
  `theme` ENUM('light', 'dark') DEFAULT 'light',
  `note_color` VARCHAR(32) DEFAULT 'default',
  FOREIGN KEY (`account_id`) REFERENCES `account`(`id`) ON DELETE CASCADE
);

-- =====================
-- Insert mock data
-- =====================

-- Accounts (5 sample users)
INSERT INTO account (email, display_name, password_hash, is_verified) VALUES
('alice@example.com', 'Alice', 'hash1', TRUE),
('bob@example.com', 'Bob', 'hash2', TRUE),
('carol@example.com', 'Carol', 'hash3', TRUE),
('dave@example.com', 'Dave', 'hash4', FALSE),
('eve@example.com', 'Eve', 'hash5', TRUE);

-- Labels for Alice (id=1) and Bob (id=2)
INSERT INTO label (account_id, name) VALUES
(1, 'Work'),
(1, 'Personal'),
(1, 'Urgent'),
(2, 'Ideas'),
(2, 'ToDo');

-- Notes for Alice and Bob
INSERT INTO note (account_id, title, content, is_pinned, pinned_at) VALUES
(1, 'Meeting notes', 'Discuss project milestones', TRUE, NOW()),
(1, 'Grocery list', 'Milk, Eggs, Bread', FALSE, NULL),
(1, 'Vacation plan', 'Book flights and hotels', TRUE, NOW() - INTERVAL 1 DAY),
(2, 'App idea', 'A note-taking app with sharing', FALSE, NULL),
(2, 'Shopping list', 'Laptop, Mouse, Keyboard', FALSE, NULL);

-- note_label mapping
INSERT INTO note_label (note_id, label_id, user_id) VALUES
(1, 1, 1), -- Meeting notes - Work
(2, 2, 1), -- Grocery list - Personal
(3, 3, 1), -- Vacation plan - Urgent
(4, 4,2), -- App idea - Ideas
(5, 5,2); -- Shopping list - ToDo

-- Attachments for note 1 and 3
INSERT INTO attachment (note_id, file_path) VALUES
(1, 'uploads/meeting_notes_img1.png'),
(1, 'uploads/meeting_notes_img2.png'),
(3, 'uploads/vacation_plan_img1.jpg');

-- Shares
-- Alice shares note 1 with Bob as 'edit'
INSERT INTO shared_note (note_id, owner_id, shared_with_id, can_edit) VALUES
(1, 1, 2, TRUE),  -- 'edit' = can_edit = TRUE
(3, 1, 3, FALSE); -- 'read' = can_edit = FALSE

-- Share logs for share id 1 and 2
INSERT INTO log (note_id, shared_with_id, action) VALUES
(1, 2, 'Shared note with edit permission'),
(1, 2, 'Bob edited the note'),
(3, 3, 'Shared note with read-only permission');

INSERT INTO preference (account_id, font_size, theme, note_color) VALUES
(1, 'medium', 'dark', 'default'),
(2, 'large', 'dark', 'blue'),
(3, 'small', 'light', 'green'),
(4, 'medium', 'dark', 'default'),
(5, 'medium', 'light', 'yellow');