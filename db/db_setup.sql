CREATE DATABASE IF NOT EXISTS dtu_survey CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE dtu_survey;

CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS employees (
    emp_id VARCHAR(50) PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    department VARCHAR(255) DEFAULT '',
    is_temp_password TINYINT(1) NOT NULL DEFAULT 1,
    has_voted BOOLEAN DEFAULT 0
);

-- ALTER commands for existing installations:
-- ALTER TABLE employees MODIFY emp_id VARCHAR(50);
-- ALTER TABLE employees DROP COLUMN username;
-- ALTER TABLE employees MODIFY password VARCHAR(255) NOT NULL;

CREATE TABLE IF NOT EXISTS survey_responses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    demographics JSON NOT NULL,
    answers JSON NOT NULL,
    text_answers JSON NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Default admin: username=admin, password=admin123
INSERT INTO admins (username, password) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi')
ON DUPLICATE KEY UPDATE id=id;
