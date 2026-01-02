-- Teacher Evaluation System Database Schema
SET FOREIGN_KEY_CHECKS = 0;

-- Create Database if not exists
CREATE DATABASE IF NOT EXISTS web_project;
USE web_project;

-- 1. Departments table (Basic hierarchy)
CREATE TABLE IF NOT EXISTS departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    head_id INT DEFAULT NULL, -- ID of the department head (teacher/admin)
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 2. Academic years table
CREATE TABLE IF NOT EXISTS academic_years (
    id INT AUTO_INCREMENT PRIMARY KEY,
    year_name VARCHAR(20) NOT NULL, -- e.g., "2024/25", "2017 E.C."
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    status ENUM('active', 'inactive', 'upcoming', 'completed') DEFAULT 'upcoming',
    current_semester ENUM('Semester 1', 'Semester 2', 'Semester 3') DEFAULT 'Semester 1',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. Sections table
CREATE TABLE IF NOT EXISTS sections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    year_level INT, -- 1, 2, 3, 4
    department_id INT,
    academic_year_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id),
    FOREIGN KEY (academic_year_id) REFERENCES academic_years(id)
);

-- 4. Users table (Hierarchy: role, department, section)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(50) UNIQUE NOT NULL, -- Student ID, Teacher ID, or Admin ID
    username VARCHAR(50) UNIQUE NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('student', 'teacher', 'admin') NOT NULL DEFAULT 'student',
    department_id INT,
    section_id INT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    profile_pic VARCHAR(1500) DEFAULT 'https://plus.unsplash.com/premium_photo-1677252438411-9a930d7a5168?q=80&w=880&auto=format&fit=crop&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id),
    FOREIGN KEY (section_id) REFERENCES sections(id)
);

-- Now that users exists, add the head_id foreign key constraint to departments
ALTER TABLE departments ADD CONSTRAINT fk_department_head FOREIGN KEY (head_id) REFERENCES users(id);

-- 5. Courses table
CREATE TABLE IF NOT EXISTS courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_code VARCHAR(20) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    credits INT DEFAULT 3,
    department_id INT,
    academic_year_id INT,
    semester ENUM('Semester 1', 'Semester 2', 'Semester 3') DEFAULT 'Semester 1',
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id),
    FOREIGN KEY (academic_year_id) REFERENCES academic_years(id)
);

-- 6. Teacher assignments
CREATE TABLE IF NOT EXISTS teacher_assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT NOT NULL,
    course_id INT NOT NULL,
    section_id INT NOT NULL,
    academic_year_id INT NOT NULL,
    semester ENUM('Semester 1', 'Semester 2', 'Semester 3') DEFAULT 'Semester 1',
    status ENUM('active', 'inactive') DEFAULT 'active',
    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES users(id),
    FOREIGN KEY (course_id) REFERENCES courses(id),
    FOREIGN KEY (section_id) REFERENCES sections(id),
    FOREIGN KEY (academic_year_id) REFERENCES academic_years(id),
    UNIQUE KEY unique_assignment (teacher_id, course_id, section_id, academic_year_id, semester)
);

-- 7. Student enrollments
CREATE TABLE IF NOT EXISTS student_enrollments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    course_id INT NOT NULL,
    section_id INT NOT NULL,
    academic_year_id INT NOT NULL,
    semester ENUM('Semester 1', 'Semester 2', 'Semester 3') DEFAULT 'Semester 1',
    enrollment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('enrolled', 'completed', 'dropped') DEFAULT 'enrolled',
    FOREIGN KEY (student_id) REFERENCES users(id),
    FOREIGN KEY (course_id) REFERENCES courses(id),
    FOREIGN KEY (section_id) REFERENCES sections(id),
    FOREIGN KEY (academic_year_id) REFERENCES academic_years(id),
    UNIQUE KEY unique_enrollment (student_id, course_id, section_id, academic_year_id, semester)
);

-- 8. Evaluation periods table
CREATE TABLE IF NOT EXISTS evaluation_periods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    academic_year_id INT NOT NULL,
    semester ENUM('Semester 1', 'Semester 2', 'Semester 3') DEFAULT 'Semester 1',
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    status ENUM('upcoming', 'active', 'closed') DEFAULT 'upcoming',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (academic_year_id) REFERENCES academic_years(id)
);

-- 9. Evaluation criteria
CREATE TABLE IF NOT EXISTS evaluation_criteria (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category VARCHAR(50) NOT NULL, -- e.g., "Teaching Quality"
    title VARCHAR(200) NOT NULL,
    description TEXT,
    question_type ENUM('rating', 'text', 'multiple_choice') DEFAULT 'rating',
    rating_scale_min TINYINT DEFAULT 1,
    rating_scale_max TINYINT DEFAULT 5,
    is_required BOOLEAN DEFAULT TRUE,
    order_number INT DEFAULT 1,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 10. Evaluations
CREATE TABLE IF NOT EXISTS evaluations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    teacher_id INT NOT NULL,
    course_id INT NOT NULL,
    section_id INT NOT NULL,
    academic_year_id INT NOT NULL,
    evaluation_period_id INT NOT NULL,
    semester ENUM('Semester 1', 'Semester 2', 'Semester 3') DEFAULT 'Semester 1',
    status ENUM('incomplete', 'submitted') DEFAULT 'incomplete',
    submitted_at TIMESTAMP NULL,
    anonymous BOOLEAN DEFAULT TRUE,
    additional_comments TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id),
    FOREIGN KEY (teacher_id) REFERENCES users(id),
    FOREIGN KEY (course_id) REFERENCES courses(id),
    FOREIGN KEY (section_id) REFERENCES sections(id),
    FOREIGN KEY (academic_year_id) REFERENCES academic_years(id),
    FOREIGN KEY (evaluation_period_id) REFERENCES evaluation_periods(id),
    UNIQUE KEY unique_evaluation (student_id, teacher_id, course_id, evaluation_period_id)
);

-- 11. Evaluation answers
CREATE TABLE IF NOT EXISTS evaluation_answers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    evaluation_id INT NOT NULL,
    criterion_id INT NOT NULL,
    rating_value TINYINT NULL,
    text_answer TEXT NULL,
    choice_answer VARCHAR(200) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (evaluation_id) REFERENCES evaluations(id) ON DELETE CASCADE,
    FOREIGN KEY (criterion_id) REFERENCES evaluation_criteria(id),
    UNIQUE KEY unique_answer (evaluation_id, criterion_id)
);

-- Seed data: Departments
INSERT INTO departments (name, description) VALUES
('Computer Science', 'Department of Computer Science'),
('Software Engineering', 'Department of Software Engineering'),
('Electrical Engineering', 'Department of Electrical Engineering'),
('Information Systems', 'Department of Information Systems'),
('Civil Engineering', 'Department of Civil Engineering'),
('Mechanical Engineering', 'Department of Mechanical Engineering');

-- Seed data: Academic year
INSERT INTO academic_years (year_name, start_date, end_date, status, current_semester) VALUES
('2024/25', '2024-09-01', '2025-06-30', 'active', 'Semester 1');

-- Seed data: Sections
INSERT INTO sections (name, description, year_level, department_id, academic_year_id) VALUES
('Year 1 - Section A', 'First year students - Section A', 1, 1, 1),
('Year 1 - Section B', 'First year students - Section B', 1, 1, 1),
('Year 2 - Section A', 'Second year students - Section A', 2, 1, 1),
('Year 2 - Section B', 'Second year students - Section B', 2, 1, 1),
('Year 3 - Section A', 'Third year students - Section A', 3, 1, 1),
('Year 3 - Stream SE', 'Third year Software Engineering stream', 3, 2, 1),
('Year 3 - Stream CS', 'Third year Computer Science stream', 3, 1, 1),
('Year 4 - Final Year', 'Final year students', 4, 1, 1);

-- Seed data: Evaluation criteria
INSERT INTO evaluation_criteria (category, title, description, question_type, rating_scale_min, rating_scale_max, order_number) VALUES
('Teaching Quality', 'How well does the teacher explain concepts?', 'How well does the teacher explain concepts and make the subject understandable?', 'rating', 1, 5, 1),
('Communication', 'Is the teacher easy to understand?', 'Is the teacher easy to understand and willing to listen to questions?', 'rating', 1, 5, 2),
('Fairness', 'Does the teacher treat all students fairly?', 'Does the teacher treat all students fairly and grade unbiasedly?', 'rating', 1, 5, 3),
('Punctuality', 'Does the teacher arrive on time?', 'Does the teacher arrive on time and use class time effectively?', 'rating', 1, 5, 4),
('Availability', 'Is the teacher available for help?', 'Is the teacher available for help outside of class hours?', 'rating', 1, 5, 5),
('Course Organization', 'Is the course well organized?', 'Is the course content well organized and presented?', 'rating', 1, 5, 6);

SET FOREIGN_KEY_CHECKS = 1;