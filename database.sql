-- =============================================
-- CampusCare - Campus Reporting System
-- Import in phpMyAdmin (Import tab)
-- Default admin login:  admin / Admin@123
-- =============================================
CREATE DATABASE IF NOT EXISTS campuscare CHARACTER SET utf8mb4;
USE campuscare;

DROP TABLE IF EXISTS reports;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    sex ENUM('Male','Female') NOT NULL,
    username VARCHAR(30) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,          -- stores a password_hash() value
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    profile_picture VARCHAR(255) DEFAULT '',
    user_type ENUM('student','admin') NOT NULL DEFAULT 'student',
    status ENUM('active','not active') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(60) NOT NULL UNIQUE
);

CREATE TABLE reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    category_id INT NOT NULL,
    title VARCHAR(120) NOT NULL,
    description TEXT,
    location VARCHAR(120) NOT NULL,
    photo VARCHAR(255) DEFAULT '',
    status ENUM('Pending','In Progress','Resolved') NOT NULL DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

INSERT INTO categories (name) VALUES
('Chairs and desks'), ('Projector'), ('Computers'),
('Electricity'), ('Water'), ('Restrooms');

INSERT INTO users (first_name, last_name, sex, username, password, phone, email, user_type, status)
VALUES ('System', 'Admin', 'Male', 'admin', '$2y$10$SjiAQgjpKRff9snAteyR6e5fX0rfH8rrKXfbk7OaevZRy/dMv0hUy', '0610000000', 'admin@campuscare.local', 'admin', 'active');
