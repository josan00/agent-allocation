-- Agent Allocation System Database Setup
-- Run this SQL in your MySQL database (phpMyAdmin or command line)

CREATE DATABASE IF NOT EXISTS agent_allocation;
USE agent_allocation;

-- Users table (managers and main manager)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('main_manager', 'manager') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Agents table
CREATE TABLE agents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    schedule ENUM('morning', 'mid', 'night') NOT NULL,
    subgroup VARCHAR(100) NOT NULL,
    status ENUM('available', 'assigned', 'unavailable') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Requests table
CREATE TABLE requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_number VARCHAR(20) UNIQUE NOT NULL,
    manager_id INT NOT NULL,
    manager_name VARCHAR(100) NOT NULL,
    request_type ENUM('regular', 'emergency') NOT NULL,
    agents_needed INT NOT NULL,
    goal VARCHAR(100) NOT NULL,
    schedule VARCHAR(50) NOT NULL,
    coverage_type VARCHAR(50) NOT NULL,
    additional_details TEXT,
    status ENUM('pending', 'fulfilled', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fulfilled_at TIMESTAMP NULL,
    FOREIGN KEY (manager_id) REFERENCES users(id)
);

-- Request allocations (which agents were assigned to which request)
CREATE TABLE allocations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NOT NULL,
    agent_id INT NOT NULL,
    allocated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES requests(id),
    FOREIGN KEY (agent_id) REFERENCES agents(id)
);

-- Insert default main manager (username: admin, password: admin123)
-- IMPORTANT: Change this password after first login!
INSERT INTO users (username, password, full_name, role) VALUES 
('admin', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcg7b3XeKeUxWdeS86E36P4/KFm', 'Main Manager', 'main_manager');

-- Insert sample agents
INSERT INTO agents (name, schedule, subgroup, status) VALUES
('Alex Martinez', 'morning', 'Support Team A', 'available'),
('Emily Chen', 'morning', 'Support Team A', 'available'),
('James Wilson', 'morning', 'Projects Team', 'available'),
('Maria Rodriguez', 'mid', 'Support Team B', 'available'),
('David Kim', 'mid', 'Support Team B', 'available'),
('Sophie Taylor', 'mid', 'Projects Team', 'available'),
('Ryan Patel', 'night', 'Support Team C', 'available'),
('Lisa Anderson', 'night', 'Support Team C', 'available');

-- Insert sample managers (password for all: manager123)
INSERT INTO users (username, password, full_name, role) VALUES 
('sarah.johnson', '$2y$10$vIC0s7Uq8KqRb2XVDQLh2OPST9/PgBkqquzi.Ss7KIUgO2t0jWMUm', 'Sarah Johnson', 'manager'),
('mike.chen', '$2y$10$vIC0s7Uq8KqRb2XVDQLh2OPST9/PgBkqquzi.Ss7KIUgO2t0jWMUm', 'Mike Chen', 'manager');
