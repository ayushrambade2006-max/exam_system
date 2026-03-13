-- ============================================
-- ONLINE EXAMINATION SYSTEM DATABASE
-- Run this in phpMyAdmin or MySQL CLI via XAMPP
-- ============================================

-- CREATE DATABASE IF NOT EXISTS exam_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE exam_system;

-- -----------------------------------------------
-- USERS TABLE (Admin + Students)
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'student') DEFAULT 'student',
    roll_number VARCHAR(50),
    profile_pic VARCHAR(255) DEFAULT 'default.png',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL
);

-- -----------------------------------------------
-- SUBJECTS TABLE
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    code VARCHAR(20) NOT NULL UNIQUE,
    description TEXT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- -----------------------------------------------
-- EXAMS TABLE
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS exams (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    subject_id INT,
    description TEXT,
    exam_type ENUM('objective', 'subjective', 'mixed') DEFAULT 'objective',
    total_marks INT DEFAULT 100,
    pass_marks INT DEFAULT 40,
    duration_minutes INT DEFAULT 60,
    start_time DATETIME,
    end_time DATETIME,
    instructions TEXT,
    shuffle_questions TINYINT(1) DEFAULT 0,
    shuffle_options TINYINT(1) DEFAULT 0,
    show_result ENUM('immediate', 'after_end') DEFAULT 'immediate',
    attempts_allowed INT DEFAULT 1,
    is_active TINYINT(1) DEFAULT 1,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- -----------------------------------------------
-- QUESTIONS TABLE
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exam_id INT NOT NULL,
    question_text TEXT NOT NULL,
    question_type ENUM('mcq', 'true_false', 'short_answer', 'long_answer') DEFAULT 'mcq',
    marks INT DEFAULT 1,
    negative_marks DECIMAL(4,2) DEFAULT 0,
    image_path VARCHAR(255) NULL,
    order_num INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE
);

-- -----------------------------------------------
-- OPTIONS TABLE (for MCQ / True-False)
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS options (
    id INT AUTO_INCREMENT PRIMARY KEY,
    question_id INT NOT NULL,
    option_text TEXT NOT NULL,
    is_correct TINYINT(1) DEFAULT 0,
    order_num INT DEFAULT 0,
    FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
);

-- -----------------------------------------------
-- EXAM ATTEMPTS TABLE
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS exam_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exam_id INT NOT NULL,
    student_id INT NOT NULL,
    attempt_number INT DEFAULT 1,
    start_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    end_time TIMESTAMP NULL,
    time_taken_seconds INT DEFAULT 0,
    total_marks INT DEFAULT 0,
    obtained_marks DECIMAL(8,2) DEFAULT 0,
    percentage DECIMAL(5,2) DEFAULT 0,
    status ENUM('in_progress', 'completed', 'timed_out', 'submitted') DEFAULT 'in_progress',
    ip_address VARCHAR(45),
    FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
);

-- -----------------------------------------------
-- STUDENT ANSWERS TABLE
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS student_answers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    attempt_id INT NOT NULL,
    question_id INT NOT NULL,
    selected_option_id INT NULL,
    text_answer TEXT NULL,
    is_correct TINYINT(1) NULL,
    marks_obtained DECIMAL(6,2) DEFAULT 0,
    reviewed_by INT NULL,
    review_comment TEXT NULL,
    answered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (attempt_id) REFERENCES exam_attempts(id) ON DELETE CASCADE,
    FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE,
    FOREIGN KEY (selected_option_id) REFERENCES options(id) ON DELETE SET NULL
);

-- -----------------------------------------------
-- NOTIFICATIONS TABLE
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(200),
    message TEXT,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- -----------------------------------------------
-- INSERT DEFAULT ADMIN USER
-- Password: admin@123 (bcrypt hashed)
-- -----------------------------------------------
INSERT INTO users (name, email, password, role, roll_number) VALUES
('Super Admin', 'admin@exam.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'ADMIN001'),
('John Student', 'student@exam.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'STU001');

-- -----------------------------------------------
-- INSERT SAMPLE SUBJECTS
-- -----------------------------------------------
INSERT INTO subjects (name, code, description, created_by) VALUES
('Mathematics', 'MATH101', 'Basic Mathematics and Algebra', 1),
('Computer Science', 'CS101', 'Introduction to Programming', 1),
('English', 'ENG101', 'English Grammar and Literature', 1);

-- -----------------------------------------------
-- INSERT SAMPLE EXAM
-- -----------------------------------------------
INSERT INTO exams (title, subject_id, description, exam_type, total_marks, pass_marks, duration_minutes, start_time, end_time, instructions, shuffle_questions, shuffle_options, show_result, attempts_allowed, is_active, created_by) VALUES
('Mathematics Mid-Term', 1, 'Covering chapters 1-5', 'objective', 50, 20, 30, 
 DATE_ADD(NOW(), INTERVAL -1 HOUR), DATE_ADD(NOW(), INTERVAL 7 DAY),
 '1. Read all questions carefully.\n2. Each MCQ carries 2 marks.\n3. No negative marking.\n4. You cannot go back after submitting.',
 1, 1, 'immediate', 2, 1, 1);

-- -----------------------------------------------
-- INSERT SAMPLE QUESTIONS
-- -----------------------------------------------
INSERT INTO questions (exam_id, question_text, question_type, marks, order_num) VALUES
(1, 'What is 2 + 2?', 'mcq', 2, 1),
(1, 'What is the square root of 144?', 'mcq', 2, 2),
(1, 'Is the value of Pi approximately 3.14?', 'true_false', 2, 3),
(1, 'Solve: x² - 5x + 6 = 0. What are the values of x?', 'mcq', 2, 4),
(1, 'What is 15% of 200?', 'mcq', 2, 5);

-- -----------------------------------------------
-- INSERT SAMPLE OPTIONS
-- -----------------------------------------------
-- Q1: 2+2
INSERT INTO options (question_id, option_text, is_correct, order_num) VALUES
(1, '3', 0, 1), (1, '4', 1, 2), (1, '5', 0, 3), (1, '6', 0, 4);
-- Q2: sqrt(144)
INSERT INTO options (question_id, option_text, is_correct, order_num) VALUES
(2, '10', 0, 1), (2, '11', 0, 2), (2, '12', 1, 3), (2, '14', 0, 4);
-- Q3: Pi true/false
INSERT INTO options (question_id, option_text, is_correct, order_num) VALUES
(3, 'True', 1, 1), (3, 'False', 0, 2);
-- Q4: x²-5x+6
INSERT INTO options (question_id, option_text, is_correct, order_num) VALUES
(4, 'x = 1 and x = 6', 0, 1), (4, 'x = 2 and x = 3', 1, 2), 
(4, 'x = -2 and x = -3', 0, 3), (4, 'x = 0 and x = 5', 0, 4);
-- Q5: 15% of 200
INSERT INTO options (question_id, option_text, is_correct, order_num) VALUES
(5, '25', 0, 1), (5, '30', 1, 2), (5, '35', 0, 3), (5, '40', 0, 4);

-- ============================================
-- NOTE: Default password for both accounts is: password
-- Admin: admin@exam.com / password
-- Student: student@exam.com / password
-- ============================================
