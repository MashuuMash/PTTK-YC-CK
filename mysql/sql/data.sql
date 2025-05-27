CREATE DATABASE IF NOT EXISTS pttkyc DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pttkyc;

-- =======================
-- User and Role Tables
-- =======================

CREATE TABLE User (
  userId INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  email VARCHAR(255) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  is_verified BOOLEAN DEFAULT FALSE,
  verification_token VARCHAR(64),
  reset_token VARCHAR(64),
  reset_token_expires DATETIME,
  profile_picture VARCHAR(255) DEFAULT 'www/images/default_pic.png',
  role VARCHAR(50) DEFAULT 'User'
);

-- Inheritance-like role tables
CREATE TABLE Moderator (
  userId INT PRIMARY KEY,
  FOREIGN KEY (userId) REFERENCES User(userId) ON DELETE CASCADE
);

CREATE TABLE WebOwner (
  userId INT PRIMARY KEY,
  FOREIGN KEY (userId) REFERENCES Moderator(userId) ON DELETE CASCADE
);

CREATE TABLE WorkspaceManager (
  userId INT PRIMARY KEY,
  FOREIGN KEY (userId) REFERENCES User(userId) ON DELETE CASCADE
);

-- =======================
-- Core Data Tables
-- =======================

CREATE TABLE CloudProvider (
  providerId INT AUTO_INCREMENT PRIMARY KEY,
  providerName VARCHAR(255) NOT NULL
);

CREATE TABLE Video (
  videoId INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  description TEXT,
  ownerId INT NOT NULL,
  video_link VARCHAR(255) DEFAULT 'www/videos/default_video.mp4',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (ownerId) REFERENCES User(userId) ON DELETE CASCADE
);

CREATE TABLE Feedback (
  feedbackId INT AUTO_INCREMENT PRIMARY KEY,
  content TEXT NOT NULL,
  timestampInVideo INT NOT NULL,
  authorId INT NOT NULL,
  videoId INT NOT NULL,
  parentFeedbackId INT,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (authorId) REFERENCES User(userId) ON DELETE CASCADE,
  FOREIGN KEY (videoId) REFERENCES Video(videoId) ON DELETE CASCADE,
  FOREIGN KEY (parentFeedbackId) REFERENCES Feedback(feedbackId) ON DELETE CASCADE
);

CREATE TABLE ReportedFeedback (
  reportId INT AUTO_INCREMENT PRIMARY KEY,
  feedbackId INT NOT NULL,
  reporterId INT NOT NULL,
  reason TEXT NOT NULL,
  reportTime DATETIME DEFAULT CURRENT_TIMESTAMP,
  status VARCHAR(50) DEFAULT 'pending',
  FOREIGN KEY (feedbackId) REFERENCES Feedback(feedbackId) ON DELETE CASCADE,
  FOREIGN KEY (reporterId) REFERENCES User(userId) ON DELETE CASCADE
);

-- =======================
-- Groups & Resources
-- =======================

CREATE TABLE `Group` (
  groupId INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  createdById INT NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (createdById) REFERENCES WorkspaceManager(userId) ON DELETE CASCADE
);

CREATE TABLE GroupMember (
  groupId INT NOT NULL,
  userId INT NOT NULL,
  permission VARCHAR(50) DEFAULT 'read',
  PRIMARY KEY (groupId, userId),
  FOREIGN KEY (groupId) REFERENCES `Group`(groupId) ON DELETE CASCADE,
  FOREIGN KEY (userId) REFERENCES User(userId) ON DELETE CASCADE
);

CREATE TABLE GroupResource (
  resourceId INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  type VARCHAR(50) NOT NULL,
  uploadedById INT NOT NULL,
  groupId INT NOT NULL,
  uploaded_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (uploadedById) REFERENCES User(userId) ON DELETE CASCADE,
  FOREIGN KEY (groupId) REFERENCES `Group`(groupId) ON DELETE CASCADE
);

-- =======================
-- Sample Data (for test)
-- =======================

INSERT INTO User (email, name, password_hash, is_verified, profile_picture)
VALUES
('alice@example.com', 'Alice', '$2y$12$9a2Jf.FsCkL9/.MW7u47tubz9xo46uHMShNuTTYFyQzwJC4x0LDvG', TRUE, 'www/images/default_pic.png'),
('bob@example.com', 'Bob', '$2y$12$IM.xn9cOzX.7prZH7Fh9.e3b.tHzqFOVabLZ3R6/QMnclH5OqKCFa', TRUE, 'www/images/default_pic.png');


INSERT INTO Video (title, description, ownerId, video_link)
VALUES 
  ('First Video', 'This is the first test video.', 1, 'videos/vid1.mp4'),
  ('Second Video', 'Second video description.', 1, 'videos/vid2.mp4'),
  ('Third Video', 'Third video in the list.', 1, 'videos/vid3.mp4');


INSERT INTO Feedback (content, timestampInVideo, authorId, videoId)
VALUES ('Great intro!', 3, 1, 1),
('The explanation is very clear here.', 10, 2, 1),
('Nice ending transition!', 17, 2, 1);
