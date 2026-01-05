-- Teacher Evaluation System Database Schema (Fully Updated)
-- Based on New Requirements Specification
SET FOREIGN_KEY_CHECKS = 0;

-- Create Database if not exists
CREATE DATABASE IF NOT EXISTS web_project;
USE web_project;

-- Drop existing tables in reverse order of dependencies
DROP TABLE IF EXISTS evaluation_answers;
DROP TABLE IF EXISTS evaluations;
DROP TABLE IF EXISTS student_enrollments;
DROP TABLE IF EXISTS teacher_assignments;
DROP TABLE IF EXISTS classes;
DROP TABLE IF EXISTS evaluation_criteria;
DROP TABLE IF EXISTS evaluation_periods;
DROP TABLE IF EXISTS courses;
DROP TABLE IF EXISTS sections;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS academic_years;
DROP TABLE IF EXISTS departments;

-- =============================================================================
-- 1. DEPARTMENTS TABLE (Top-level organizational structure)
-- =============================================================================
CREATE TABLE IF NOT EXISTS departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =============================================================================
-- 2. ACADEMIC YEARS TABLE (Temporal organization)
-- =============================================================================
CREATE TABLE IF NOT EXISTS academic_years (
    id INT AUTO_INCREMENT PRIMARY KEY,
    year_name VARCHAR(20) NOT NULL, -- e.g., "2023-2024", "2024/25"
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    semester ENUM('Semester 1', 'Semester 2', 'Semester 3') DEFAULT 'Semester 1',
    status ENUM('active', 'inactive', 'completed') DEFAULT 'inactive',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =============================================================================
-- 3. SECTIONS TABLE (Student grouping within departments)
-- =============================================================================
CREATE TABLE IF NOT EXISTS sections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL, -- e.g., "Section A", "Group 1", "Year 1 Class A"
    description TEXT,
    department_id INT,
    academic_year_id INT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id),
    FOREIGN KEY (academic_year_id) REFERENCES academic_years(id)
);

-- =============================================================================
-- 4. USERS TABLE (All user types: Admin, Teacher, Student)
-- =============================================================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(50) UNIQUE NOT NULL, -- Unique identifier (Student ID, Teacher ID, Admin ID)
    username VARCHAR(50) UNIQUE NOT NULL, -- Login username
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('student', 'teacher', 'admin') NOT NULL DEFAULT 'student',
    department_id INT, -- For Teachers (assigned department)
    section_id INT, -- For Students (primary section/cohort)
    academic_year_id INT, -- For Students (current academic year they belong to)
    profile_pic VARCHAR(1500) DEFAULT 'https://plus.unsplash.com/premium_photo-1677252438411-9a930d7a5168?q=80&w=880&auto=format&fit=crop&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D',
    status ENUM('active', 'inactive') DEFAULT 'active',
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id),
    FOREIGN KEY (section_id) REFERENCES sections(id),
    FOREIGN KEY (academic_year_id) REFERENCES academic_years(id)
);

-- =============================================================================
-- 5. COURSES TABLE (Course catalog)
-- =============================================================================
CREATE TABLE IF NOT EXISTS courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_code VARCHAR(20) UNIQUE NOT NULL, -- e.g., "CS101", "MATH201"
    name VARCHAR(100) NOT NULL, -- e.g., "Introduction to Programming"
    description TEXT,
    credits INT DEFAULT 3,
    department_id INT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id)
);

-- =============================================================================
-- 6. CLASSES TABLE (The bridge between Students and Teachers)
-- =============================================================================
-- A Class represents a specific course section taught by a teacher in a given semester
CREATE TABLE IF NOT EXISTS classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL, -- e.g., "CS101 - Section A", "Algebra 101 - Section B"
    course_id INT NOT NULL,
    teacher_id INT NOT NULL,
    section_id INT NOT NULL,
    academic_year_id INT NOT NULL,
    semester ENUM('Semester 1', 'Semester 2', 'Semester 3') DEFAULT 'Semester 1',
    max_students INT DEFAULT 50,
    status ENUM('active', 'inactive', 'completed') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id),
    FOREIGN KEY (teacher_id) REFERENCES users(id),
    FOREIGN KEY (section_id) REFERENCES sections(id),
    FOREIGN KEY (academic_year_id) REFERENCES academic_years(id),
    UNIQUE KEY unique_class (course_id, section_id, academic_year_id, semester)
);

-- =============================================================================
-- 7. STUDENT ENROLLMENTS TABLE (Students enrolled in classes)
-- =============================================================================
CREATE TABLE IF NOT EXISTS student_enrollments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    class_id INT NOT NULL,
    enrollment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('enrolled', 'completed', 'dropped', 'transferred') DEFAULT 'enrolled',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id),
    FOREIGN KEY (class_id) REFERENCES classes(id),
    UNIQUE KEY unique_enrollment (student_id, class_id)
);

-- =============================================================================
-- 8. EVALUATION PERIODS TABLE (Controls when evaluations are open/closed)
-- =============================================================================
CREATE TABLE IF NOT EXISTS evaluation_periods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL, -- e.g., "Fall 2023 Evaluation", "Mid-Semester Evaluation"
    academic_year_id INT NOT NULL,
    semester ENUM('Semester 1', 'Semester 2', 'Semester 3') DEFAULT 'Semester 1',
    start_date DATETIME NOT NULL,
    end_date DATETIME NOT NULL,
    status ENUM('upcoming', 'open', 'closed') DEFAULT 'upcoming',
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (academic_year_id) REFERENCES academic_years(id)
);

-- =============================================================================
-- 9. EVALUATION CRITERIA TABLE (Standard 10 evaluation criteria)
-- =============================================================================
CREATE TABLE IF NOT EXISTS evaluation_criteria (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    order_number INT DEFAULT 0,
    rating_scale_min TINYINT DEFAULT 1,
    rating_scale_max TINYINT DEFAULT 5,
    is_required BOOLEAN DEFAULT TRUE,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =============================================================================
-- 10. EVALUATIONS TABLE (Main evaluation records)
-- =============================================================================
CREATE TABLE IF NOT EXISTS evaluations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    class_id INT NOT NULL,
    teacher_id INT NOT NULL,
    course_id INT NOT NULL,
    academic_year_id INT NOT NULL,
    semester ENUM('Semester 1', 'Semester 2', 'Semester 3') DEFAULT 'Semester 1',
    evaluation_period_id INT NOT NULL,
    additional_comments TEXT, -- General comment box at bottom
    is_submitted BOOLEAN DEFAULT FALSE,
    submitted_at TIMESTAMP NULL,
    ip_address VARCHAR(45), -- For audit purposes (not displayed)
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id),
    FOREIGN KEY (class_id) REFERENCES classes(id),
    FOREIGN KEY (teacher_id) REFERENCES users(id),
    FOREIGN KEY (course_id) REFERENCES courses(id),
    FOREIGN KEY (academic_year_id) REFERENCES academic_years(id),
    FOREIGN KEY (evaluation_period_id) REFERENCES evaluation_periods(id),
    UNIQUE KEY unique_evaluation (student_id, class_id, evaluation_period_id)
);

-- =============================================================================
-- 11. EVALUATION ANSWERS TABLE (Individual criterion ratings)
-- =============================================================================
CREATE TABLE IF NOT EXISTS evaluation_answers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    evaluation_id INT NOT NULL,
    criterion_id INT NOT NULL,
    rating_value TINYINT NULL, -- 1-5 stars, NULL represents N/A
    is_na BOOLEAN DEFAULT FALSE, -- Explicit N/A flag
    text_answer TEXT NULL, -- Reserved for text-based questions
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (evaluation_id) REFERENCES evaluations(id) ON DELETE CASCADE,
    FOREIGN KEY (criterion_id) REFERENCES evaluation_criteria(id),
    UNIQUE KEY unique_answer (evaluation_id, criterion_id)
);

-- =============================================================================
-- 12. EVALUATION AGGREGATES TABLE (Pre-calculated stats for faster reporting)
-- =============================================================================
CREATE TABLE IF NOT EXISTS evaluation_aggregates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT NOT NULL,
    teacher_id INT NOT NULL,
    course_id INT NOT NULL,
    academic_year_id INT NOT NULL,
    semester ENUM('Semester 1', 'Semester 2', 'Semester 3') DEFAULT 'Semester 1',
    evaluation_period_id INT NOT NULL,
    criterion_id INT NOT NULL,
    total_responses INT DEFAULT 0,
    na_count INT DEFAULT 0,
    avg_rating DECIMAL(4,2) DEFAULT 0.00,
    min_rating TINYINT NULL,
    max_rating TINYINT NULL,
    calculated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id) REFERENCES classes(id),
    FOREIGN KEY (teacher_id) REFERENCES users(id),
    FOREIGN KEY (course_id) REFERENCES courses(id),
    FOREIGN KEY (academic_year_id) REFERENCES academic_years(id),
    FOREIGN KEY (evaluation_period_id) REFERENCES evaluation_periods(id),
    FOREIGN KEY (criterion_id) REFERENCES evaluation_criteria(id),
    UNIQUE KEY unique_aggregate (class_id, teacher_id, course_id, academic_year_id, semester, evaluation_period_id, criterion_id)
);

-- =============================================================================
-- 13. TEACHER CLASS ASSIGNMENTS TABLE (For quick teacher-class lookup)
-- =============================================================================
-- This provides a quick way to see what classes a teacher is assigned to
CREATE TABLE IF NOT EXISTS teacher_assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT NOT NULL,
    class_id INT NOT NULL,
    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('active', 'inactive') DEFAULT 'active',
    FOREIGN KEY (teacher_id) REFERENCES users(id),
    FOREIGN KEY (class_id) REFERENCES classes(id),
    UNIQUE KEY unique_assignment (teacher_id, class_id)
);

-- =============================================================================
-- SEED DATA: DEPARTMENTS
-- =============================================================================
INSERT IGNORE INTO departments (name, description) VALUES
('Computer Science', 'Department of Computer Science and Software Engineering'),
('Mathematics', 'Department of Mathematics and Statistics'),
('Arts', 'Department of Arts and Humanities'),
('Science', 'Department of Natural Sciences'),
('Business', 'Department of Business Administration');

-- =============================================================================
-- SEED DATA: ACADEMIC YEAR
-- =============================================================================
INSERT IGNORE INTO academic_years (year_name, start_date, end_date, semester, status) VALUES
('2023-2024', '2023-09-01', '2024-06-30', 'Semester 1', 'active');

-- =============================================================================
-- SEED DATA: SECTIONS
-- =============================================================================
INSERT IGNORE INTO sections (name, description, department_id, academic_year_id) VALUES
('Section A', 'Default Section A', 1, 1),
('Section B', 'Default Section B', 1, 1),
('Year 1', 'First Year Students', 1, 1),
('Year 2', 'Second Year Students', 1, 1);

-- =============================================================================
-- SEED DATA: COURSES
-- =============================================================================
INSERT IGNORE INTO courses (course_code, name, description, credits, department_id) VALUES
('CS101', 'Introduction to Programming', 'Basic programming concepts using Python', 4, 1),
('CS201', 'Data Structures', 'Advanced data structures and algorithms', 4, 1),
('CS301', 'Database Systems', 'Relational database design and SQL', 3, 1),
('MATH101', 'Calculus I', 'Introduction to differential calculus', 4, 2),
('MATH201', 'Linear Algebra', 'Matrix theory and linear algebra', 3, 2);

-- =============================================================================
-- SEED DATA: ADMIN USER (Default login)
-- =============================================================================
INSERT IGNORE INTO users (user_id, username, full_name, email, password_hash, role, department_id, status) VALUES
('ADMIN001', 'admin', 'System Administrator', 'admin@evaluation.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1, 'active');

-- =============================================================================
-- SEED DATA: EVALUATION CRITERIA (Exact 10 Items from Requirements)
-- =============================================================================
INSERT INTO evaluation_criteria (title, description, order_number) VALUES
('Subject Knowledge', 'Demonstrates thorough command of the subject matter and answers questions accurately.', 1),
('Clarity of Explanation', 'Explains complex concepts clearly and understandably.', 2),
('Organization of Course Material', 'Presents lectures and materials in a logical, structured sequence.', 3),
('Teaching Methodology', 'Uses effective teaching aids and examples to illustrate points.', 4),
('Encouragement of Participation', 'Invites questions and encourages class discussion and student involvement.', 5),
('Availability & Approachability', 'Is available to help students outside class and is approachable.', 6),
('Fairness & Impartiality', 'Treats all students equally and grades fairly without bias.', 7),
('Punctuality & Time Management', 'Starts and ends classes on time and covers the scheduled material.', 8),
('Respect for Students', 'Shows respect for student opinions and maintains a positive classroom environment.', 9),
('Relevance of Content', 'Ensures the course content is relevant, up-to-date, and practical.', 10);

-- =============================================================================
-- INDEXES FOR PERFORMANCE
-- =============================================================================
CREATE INDEX idx_users_role ON users(role);
CREATE INDEX idx_users_department ON users(department_id);
CREATE INDEX idx_classes_teacher ON classes(teacher_id);
CREATE INDEX idx_classes_academic_year ON classes(academic_year_id);
CREATE INDEX idx_enrollments_student ON student_enrollments(student_id);
CREATE INDEX idx_enrollments_class ON student_enrollments(class_id);
CREATE INDEX idx_evaluations_teacher ON evaluations(teacher_id);
CREATE INDEX idx_evaluations_period ON evaluations(evaluation_period_id);
CREATE INDEX idx_evaluation_periods_status ON evaluation_periods(status);

SET FOREIGN_KEY_CHECKS = 1;
