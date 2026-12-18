-- Database Schema for TaskFlow Full-Stack Web Application
CREATE DATABASE IF NOT EXISTS taskflow_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE taskflow_db;

CREATE TABLE IF NOT EXISTS tasks (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  description TEXT NULL,
  category ENUM('Development', 'Design', 'Testing', 'Deployment') NOT NULL DEFAULT 'Development',
  priority ENUM('Low', 'Medium', 'High') NOT NULL DEFAULT 'Medium',
  status ENUM('Pending', 'In Progress', 'Completed') NOT NULL DEFAULT 'Pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO tasks (title, description, category, priority, status) VALUES
('Design Semantic HTML5 Layout', 'Build accessible header, main, section, and footer elements.', 'Design', 'High', 'Completed'),
('Implement PHP REST API Endpoints', 'Create CRUD handlers using PDO prepared statements and JSON responses.', 'Development', 'High', 'In Progress'),
('Configure Git Branching & CI', 'Set up feature branches, .gitignore, and GitHub Actions lint workflow.', 'Deployment', 'Medium', 'Pending');
