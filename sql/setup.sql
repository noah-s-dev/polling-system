-- PHP Polling System Database Setup
-- Run this script to create the required database and tables

-- Create database
CREATE DATABASE IF NOT EXISTS polling_system;
USE polling_system;

-- Create admin_users table
CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    email VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL
);

-- Create polls table
CREATE TABLE IF NOT EXISTS polls (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    allow_multiple_votes BOOLEAN DEFAULT FALSE,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES admin_users(id) ON DELETE SET NULL
);

-- Create poll_options table
CREATE TABLE IF NOT EXISTS poll_options (
    id INT AUTO_INCREMENT PRIMARY KEY,
    poll_id INT NOT NULL,
    option_text VARCHAR(255) NOT NULL,
    vote_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (poll_id) REFERENCES polls(id) ON DELETE CASCADE
);

-- Create votes table
CREATE TABLE IF NOT EXISTS votes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    poll_id INT NOT NULL,
    option_id INT NOT NULL,
    voter_ip VARCHAR(45) NOT NULL,
    user_agent TEXT,
    voted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (poll_id) REFERENCES polls(id) ON DELETE CASCADE,
    FOREIGN KEY (option_id) REFERENCES poll_options(id) ON DELETE CASCADE,
    UNIQUE KEY unique_vote (poll_id, voter_ip)
);

-- Create sessions table for admin login management
CREATE TABLE IF NOT EXISTS admin_sessions (
    id VARCHAR(128) PRIMARY KEY,
    admin_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP DEFAULT (CURRENT_TIMESTAMP + INTERVAL 24 HOUR),
    FOREIGN KEY (admin_id) REFERENCES admin_users(id) ON DELETE CASCADE
);

-- Insert default admin user (username: admin, password: admin123)
-- Password hash for 'admin123' using PHP password_hash()
INSERT INTO admin_users (username, password_hash, email) VALUES 
('admin', '$2y$10$uPQmsRJzJX2SKeD5BmYMLeyjLEGfhtT98hPIax/hmtc0JxJWntufu', 'admin@example.com');

-- Insert sample polls for testing
INSERT INTO polls (title, description, created_by) VALUES 
('Favorite Programming Language', 'What is your favorite programming language for web development?', 1),
('Best Time for Meetings', 'What time of day works best for team meetings?', 1),
('Office Lunch Preference', 'What type of food should we order for the office lunch?', 1);

-- Insert sample poll options
INSERT INTO poll_options (poll_id, option_text) VALUES 
(1, 'PHP'),
(1, 'JavaScript'),
(1, 'Python'),
(1, 'Java'),
(1, 'C#'),
(2, 'Morning (9-11 AM)'),
(2, 'Afternoon (1-3 PM)'),
(2, 'Late Afternoon (3-5 PM)'),
(3, 'Pizza'),
(3, 'Chinese Food'),
(3, 'Mexican Food'),
(3, 'Sandwiches'),
(3, 'Salads');

-- Create indexes for better performance
CREATE INDEX idx_polls_active ON polls(is_active);
CREATE INDEX idx_votes_poll_ip ON votes(poll_id, voter_ip);
CREATE INDEX idx_poll_options_poll ON poll_options(poll_id);
CREATE INDEX idx_admin_sessions_expires ON admin_sessions(expires_at);

-- Show created tables
SHOW TABLES;

