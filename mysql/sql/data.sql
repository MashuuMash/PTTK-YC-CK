create database pttkyc
go
use pttkyc
go

-- Table for User entity
CREATE TABLE [User] (
  userId VARCHAR(255) PRIMARY KEY,
  name VARCHAR(255),
  email VARCHAR(255) UNIQUE,
  password VARCHAR(255),
  is_verified BOOLEAN DEFAULT FALSE,
  verification_token VARCHAR(64),
  reset_token VARCHAR(64),
  reset_token_expires DATETIME,
  profile_picture VARCHAR(255) DEFAULT,
  role VARCHAR(50)  -- Role column to distinguish between different roles
);

-- Table for Moderator (inherits User)
CREATE TABLE Moderator (
  userId VARCHAR(255) PRIMARY KEY,
  FOREIGN KEY (userId) REFERENCES [User](userId)
);

-- Table for WebOwner (inherits Moderator)
CREATE TABLE WebOwner (
  userId VARCHAR(255) PRIMARY KEY,
  FOREIGN KEY (userId) REFERENCES Moderator(userId)
);

-- Table for WorkspaceManager (inherits User)
CREATE TABLE WorkspaceManager (
  userId VARCHAR(255) PRIMARY KEY,
  FOREIGN KEY (userId) REFERENCES [User](userId)
);

-- Table for CloudProvider
CREATE TABLE CloudProvider (
  providerId VARCHAR(255) PRIMARY KEY,
  providerName VARCHAR(255)
);

-- Table for Video
CREATE TABLE Video (
  videoId VARCHAR(255) PRIMARY KEY,
  title VARCHAR(255),
  description TEXT,
  ownerId VARCHAR(255),
  FOREIGN KEY (ownerId) REFERENCES [User](userId)
);

-- Table for Feedback
CREATE TABLE Feedback (
  feedbackId VARCHAR(255) PRIMARY KEY,
  content TEXT,
  timestampInVideo INT, -- Time in video where the comment applies
  authorId VARCHAR(255),
  videoId VARCHAR(255),
  parentFeedbackId VARCHAR(255) NULL,
  FOREIGN KEY (authorId) REFERENCES [User](userId),
  FOREIGN KEY (videoId) REFERENCES Video(videoId),
  FOREIGN KEY (parentFeedbackId) REFERENCES Feedback(feedbackId)
);

CREATE TABLE ReportedFeedback (
  reportId VARCHAR(255) PRIMARY KEY,
  feedbackId VARCHAR(255),
  reporterId VARCHAR(255),
  reason TEXT,
  reportTime DATETIME DEFAULT GETDATE(),
  status VARCHAR(50) DEFAULT 'pending', -- pending, reviewed, rejected, etc.
  
  FOREIGN KEY (feedbackId) REFERENCES Feedback(feedbackId),
  FOREIGN KEY (reporterId) REFERENCES [User](userId)
);


-- Table for Survey
CREATE TABLE Survey (
  surveyId VARCHAR(255) PRIMARY KEY,
  title VARCHAR(255),
  createdById VARCHAR(255),
  FOREIGN KEY (createdById) REFERENCES WebOwner(userId)
);

-- Table for Group
CREATE TABLE [Group] (
  groupId VARCHAR(255) PRIMARY KEY,
  name VARCHAR(255),
  createdById VARCHAR(255),
  FOREIGN KEY (createdById) REFERENCES WorkspaceManager(userId)
);

-- Table for GroupMember
CREATE TABLE GroupMember (
  groupId VARCHAR(255),
  userId VARCHAR(255),
  permission VARCHAR(255),
  PRIMARY KEY (groupId, userId),
  FOREIGN KEY (groupId) REFERENCES [Group](groupId),
  FOREIGN KEY (userId) REFERENCES [User](userId)
);

-- Table for GroupResource
CREATE TABLE GroupResource (
  resourceId VARCHAR(255) PRIMARY KEY,
  name VARCHAR(255),
  type VARCHAR(255),
  uploadedById VARCHAR(255),
  groupId VARCHAR(255),
  FOREIGN KEY (uploadedById) REFERENCES [User](userId),
  FOREIGN KEY (groupId) REFERENCES [Group](groupId)
);
