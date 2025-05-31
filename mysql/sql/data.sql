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
  profile_picture VARCHAR(255) DEFAULT 'images/default_pic.jpg',
  role enum('Mod','Webowner','WPmanager','user','banned') DEFAULT 'user'
);
-- =======================
-- Groups & Resources
-- =======================

CREATE TABLE `Group` (
  groupId INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  createdById INT NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (createdById) REFERENCES User(userId) ON DELETE CASCADE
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
  permission VARCHAR(50) DEFAULT 'read',
  uploaded_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (uploadedById) REFERENCES User(userId) ON DELETE CASCADE,
  FOREIGN KEY (groupId) REFERENCES `Group`(groupId) ON DELETE CASCADE
);

-- =======================
-- User Warning Table
-- =======================

CREATE TABLE IF NOT EXISTS UserWarning (
    warningId INT AUTO_INCREMENT PRIMARY KEY,
    userId INT NOT NULL,
    reason TEXT,
    warningTime DATETIME DEFAULT CURRENT_TIMESTAMP,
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
  groupId INT NULL,
  groupResourceId INT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  video_size BIGINT DEFAULT 0,
  FOREIGN KEY (ownerId) REFERENCES User(userId) ON DELETE CASCADE,
  FOREIGN KEY (groupResourceId) REFERENCES GroupResource(resourceId) ON DELETE SET NULL
);

CREATE TABLE Document (
  documentId INT PRIMARY KEY,
  groupId INT NOT NULL,
  content MEDIUMTEXT NOT NULL,
  FOREIGN KEY (documentId) REFERENCES Video(videoId) ON DELETE CASCADE,
  FOREIGN KEY (groupId) REFERENCES `Group`(groupId) ON DELETE CASCADE
);

CREATE TABLE Miscellaneous (
  miscellaneousId INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  description TEXT,
  ownerId INT NOT NULL,
  miscellaneous_link VARCHAR(255) DEFAULT 'miscellaneous/default_sound.mp3',
  groupId INT NULL,
  groupResourceId INT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  miscellaneous_size BIGINT DEFAULT 0,
  FOREIGN KEY (ownerId) REFERENCES User(userId) ON DELETE CASCADE,
  FOREIGN KEY (groupResourceId) REFERENCES GroupResource(resourceId) ON DELETE SET NULL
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

-- =======================
-- Report handle
-- =======================

-- Table for reported videos
CREATE TABLE IF NOT EXISTS ReportedVideo (
    reportId INT AUTO_INCREMENT PRIMARY KEY,
    videoId INT NOT NULL,
    reporterId INT NOT NULL,
    reason TEXT NOT NULL,
    reportTime DATETIME DEFAULT CURRENT_TIMESTAMP,
    status VARCHAR(50) DEFAULT 'pending',
    FOREIGN KEY (videoId) REFERENCES Video(videoId) ON DELETE CASCADE,
    FOREIGN KEY (reporterId) REFERENCES User(userId) ON DELETE CASCADE
);

-- Table for reported feedback
CREATE TABLE IF NOT EXISTS ReportedFeedback (
    reportId INT AUTO_INCREMENT PRIMARY KEY,
    feedbackId INT NOT NULL,
    reporterId INT NOT NULL,
    reason TEXT NOT NULL,
    reportTime DATETIME DEFAULT CURRENT_TIMESTAMP,
    status VARCHAR(50) DEFAULT 'pending',
    FOREIGN KEY (feedbackId) REFERENCES Feedback(feedbackId) ON DELETE CASCADE,
    FOREIGN KEY (reporterId) REFERENCES User(userId) ON DELETE CASCADE
);

CREATE TABLE ReportedUser (
    reportId INT AUTO_INCREMENT PRIMARY KEY,
    userId INT NOT NULL,
    content TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (userId) REFERENCES User(userId) ON DELETE CASCADE
);
-- =======================
-- Manage version
-- =======================

CREATE TABLE FrontendVersion (
  id INT AUTO_INCREMENT PRIMARY KEY,
  version_label VARCHAR(100) NOT NULL,
  description TEXT,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- =======================
-- Survey and Poll Tables
-- =======================

CREATE TABLE Survey (
    surveyId INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE SurveyQuestion (
    questionId INT AUTO_INCREMENT PRIMARY KEY,
    surveyId INT NOT NULL,
    question_text TEXT NOT NULL,
    FOREIGN KEY (surveyId) REFERENCES Survey(surveyId) ON DELETE CASCADE
);

CREATE TABLE SurveyAnswer (
    answerId INT AUTO_INCREMENT PRIMARY KEY,
    questionId INT NOT NULL,
    userId INT NOT NULL,
    answer_text TEXT NOT NULL,
    answered_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (questionId) REFERENCES SurveyQuestion(questionId) ON DELETE CASCADE,
    FOREIGN KEY (userId) REFERENCES User(userId) ON DELETE CASCADE
);


-- =======================
-- Sample Data (for test)
-- =======================

INSERT INTO User (email, name, password_hash, profile_picture, role)
VALUES
('alice@example.com', 'Alice', '$2y$12$9a2Jf.FsCkL9/.MW7u47tubz9xo46uHMShNuTTYFyQzwJC4x0LDvG', 'images/default_pic.jpg','user'),
('bob@example.com', 'Bob', '$2y$12$IM.xn9cOzX.7prZH7Fh9.e3b.tHzqFOVabLZ3R6/QMnclH5OqKCFa', 'images/default_pic.jpg','user'),
('admin@example.com', 'Admin', '$2y$12$IM.xn9cOzX.7prZH7Fh9.e3b.tHzqFOVabLZ3R6/QMnclH5OqKCFa', 'images/default_pic.jpg','Webowner'),
('mod@example.com', 'Moderator', '$2y$12$IM.xn9cOzX.7prZH7Fh9.e3b.tHzqFOVabLZ3R6/QMnclH5OqKCFa', 'images/default_pic.jpg','Mod');


INSERT INTO Video (title, description, ownerId, video_link, video_size)
VALUES 
  ('First Video', 'This is the first test video.', 1, 'videos/vid1.mp4',15000),
  ('Second Video', 'Second video description.', 1, 'videos/vid2.mp4',15000),
  ('Thiết kế', 'Third video in the list.', 1, 'videos/vid3.mp4',15000);

INSERT INTO `Group` (name, createdById) VALUES
('Group 1', 1),
('Group 2', 2);

INSERT INTO GroupMember (groupId, userId, permission) VALUES
(1, 1, 'owner'),
(1, 2, 'edit'),
(2, 2, 'owner'),
(2, 3, 'read');

INSERT INTO GroupResource (name, type, uploadedById, groupId, permission) VALUES
('Video 1', 'video', 1, 1, 'edit'),
('Misc 1', 'miscellaneous', 1, 1, 'read'),
('Misc 2', 'miscellaneous', 2, 2, 'read');

INSERT INTO UserWarning (userId, reason) VALUES
(2, 'Spamming'),
(3, 'Inappropriate content');

INSERT INTO CloudProvider (providerName) VALUES
('AWS'), ('Azure'), ('GCP');

INSERT INTO Video (title, description, ownerId, video_link, groupId, groupResourceId,video_size) VALUES
('Group Video 1', 'Video for Alpha group', 1, 'videos/vid4.mp4', 1, 1, 15000),
('Group Video 2', 'Video for Beta group', 2, 'videos/vid5.mp4', 2, 2, 15000);

INSERT INTO Document (documentId, groupId, content) VALUES
(4, 1, 'Group 1 video document content.'),
(5, 2, 'Group 2 video document content.');

INSERT INTO Miscellaneous (title, description, ownerId, miscellaneous_link, groupId, groupResourceId, miscellaneous_size) VALUES
('Misc', 'Group 1 misc file', 1, 'miscellaneous/text1.txt', 1, 1, 12345),
('Misc', 'Group 2 misc file', 2, 'miscellaneous/text2.txt', 2, 2, 23456);


INSERT INTO Feedback (content, timestampInVideo, authorId, videoId) VALUES
('Great intro!', 3, 1, 1),
('The explanation is very clear here.', 10, 2, 1),
('Nice ending transition!', 17, 2, 1);


INSERT INTO ReportedVideo (videoId, reporterId, reason) VALUES
(1, 2, 'Inappropriate content'),
(2, 1, 'Spam');


INSERT INTO ReportedFeedback (feedbackId, reporterId, reason) VALUES
(1, 2, 'Offensive language'),
(2, 1, 'Spam');

INSERT INTO ReportedUser (userId, content) VALUES
(3, 'Illegal access tracked: user Admin (ID: 3) tried to access group.php (Group ID: 1)'),
(2, 'Illegal access tracked: user Bob (ID: 2) tried to access admin.php');

INSERT INTO FrontendVersion (version_label, description) VALUES
('web_versions/style.css', 'Initial release'),
('web_versions/style1.css', 'Bug fixes and improvements');

INSERT INTO Survey (title, description, start_date, end_date) VALUES
('User Experience Survey', 'Tell us about your experience.', '2024-01-01', '2024-12-31');

INSERT INTO SurveyQuestion (surveyId, question_text) VALUES
(1, 'How satisfied are you with the platform?'),
(1, 'What features would you like to see?');

INSERT INTO SurveyAnswer (questionId, userId, answer_text) VALUES
(1, 1, 'Very satisfied'),
(2, 2, 'More collaboration tools');