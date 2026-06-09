DROP DATABASE IF EXISTS exam_planner;
CREATE DATABASE exam_planner CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE exam_planner;

CREATE TABLE users (
	id 	INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE modules (
	id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    module_name VARCHAR(150) NOT NULL,
    teacher VARCHAR(100),
    difficulty ENUM('Easy', 'Medium', 'Hard') NOT NULL,
    career_importance ENUM('Low', 'Medium', 'High') NOT NULL,
    progress INT NOT NULL CHECK (progress BETWEEN 0 AND 100),
    understanding_level ENUM('Low', 'Medium', 'High') NOT NULL,
    exam_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    CONSTRAINT fk_userid_modules
    FOREIGN KEY (user_id)
    REFERENCES users(id)
    ON UPDATE CASCADE
    ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE study_plans (
	id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    generated_plan TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    CONSTRAINT fk_userid_plans
    FOREIGN KEY (user_id)
    REFERENCES users(id)
    ON UPDATE CASCADE
    ON DELETE CASCADE
) ENGINE=InnoDB;