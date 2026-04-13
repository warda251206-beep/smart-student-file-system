CREATE DATABASE IF NOT EXISTS student_file_system
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE student_file_system;

-- Table: users
CREATE TABLE IF NOT EXISTS users (
    id         INT          AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    email      VARCHAR(150) NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    role       ENUM('student','admin') NOT NULL DEFAULT 'student',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: files
CREATE TABLE IF NOT EXISTS files (
    id            INT          AUTO_INCREMENT PRIMARY KEY,
    user_id       INT          NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    stored_name   VARCHAR(255) NOT NULL,
    file_path     VARCHAR(255) NOT NULL,
    file_size     INT          NOT NULL,
    uploaded_at   DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default Admin Account
INSERT INTO users (name, email, password, role) VALUES
(
    'Admin',
    'admin@student.com',
    '$2y$10$aRTtxVab49jrUnYp77r7Z.4GPFT7cS7eOzfU8UnxNgiACnfRUkw96',
    'admin'
);


