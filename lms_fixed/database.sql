-- ============================================================
--  LearnHub LMS - Database Schema
--  Import this file in phpMyAdmin or run: mysql -u root -p < database.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS lms_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lms_db;

-- ----------------------
-- Users
-- ----------------------
CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100)  NOT NULL,
    email       VARCHAR(150)  UNIQUE NOT NULL,
    password    VARCHAR(255)  NOT NULL,
    role        ENUM('admin','instructor','student') DEFAULT 'student',
    avatar      VARCHAR(255)  DEFAULT NULL,
    bio         TEXT          DEFAULT NULL,
    created_at  TIMESTAMP     DEFAULT CURRENT_TIMESTAMP
) ENGINE=INNODB;

-- ----------------------
-- Categories
-- ----------------------
CREATE TABLE IF NOT EXISTS categories (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100)  NOT NULL,
    slug        VARCHAR(100)  UNIQUE NOT NULL,
    icon        VARCHAR(50)   DEFAULT 'book',
    created_at  TIMESTAMP     DEFAULT CURRENT_TIMESTAMP
) ENGINE=INNODB;

-- ----------------------
-- Courses
-- ----------------------
CREATE TABLE IF NOT EXISTS courses (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    title          VARCHAR(200)  NOT NULL,
    slug           VARCHAR(200)  UNIQUE NOT NULL,
    description    TEXT,
    thumbnail      VARCHAR(255)  DEFAULT NULL,
    instructor_id  INT           NOT NULL,
    category_id    INT           DEFAULT NULL,
    level          ENUM('beginner','intermediate','advanced') DEFAULT 'beginner',
    price          DECIMAL(10,2) DEFAULT 0.00,
    duration_hours DECIMAL(5,1)  DEFAULT 0,
    status         ENUM('draft','published','archived')       DEFAULT 'draft',
    created_at     TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (instructor_id) REFERENCES users(id)      ON DELETE CASCADE,
    FOREIGN KEY (category_id)   REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=INNODB;

-- ----------------------
-- Lessons
-- ----------------------
CREATE TABLE IF NOT EXISTS lessons (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    course_id        INT          NOT NULL,
    title            VARCHAR(200) NOT NULL,
    content          LONGTEXT,
    video_url        VARCHAR(500) DEFAULT NULL,
    duration_minutes INT          DEFAULT 0,
    position         INT          DEFAULT 0,
    is_free          TINYINT(1)   DEFAULT 0,
    created_at       TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=INNODB;

-- ----------------------
-- Enrollments (FIXED VERSION)
-- ----------------------
CREATE TABLE IF NOT EXISTS enrollments (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT       NOT NULL,
    course_id    INT       NOT NULL,
    enrolled_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL DEFAULT NULL,
    UNIQUE KEY unique_enrollment (user_id, course_id),
    FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=INNODB;

-- ----------------------
-- Lesson Progress
-- ----------------------
CREATE TABLE IF NOT EXISTS lesson_progress (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT       NOT NULL,
    lesson_id    INT       NOT NULL,
    completed    TINYINT(1) DEFAULT 0,
    completed_at TIMESTAMP  NULL DEFAULT NULL,
    UNIQUE KEY unique_progress (user_id, lesson_id),
    FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE,
    FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE CASCADE
) ENGINE=INNODB;

-- ----------------------
-- Quizzes
-- ----------------------
CREATE TABLE IF NOT EXISTS quizzes (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    course_id       INT          NOT NULL,
    title           VARCHAR(200) NOT NULL,
    description     TEXT,
    pass_percentage INT          DEFAULT 70,
    created_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=INNODB;

-- ----------------------
-- Quiz Questions
-- ----------------------
CREATE TABLE IF NOT EXISTS quiz_questions (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    quiz_id        INT          NOT NULL,
    question       TEXT         NOT NULL,
    option_a       VARCHAR(255) NOT NULL,
    option_b       VARCHAR(255) NOT NULL,
    option_c       VARCHAR(255) DEFAULT NULL,
    option_d       VARCHAR(255) DEFAULT NULL,
    correct_answer CHAR(1)      NOT NULL,
    FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE
) ENGINE=INNODB;

-- ----------------------
-- Quiz Attempts
-- ----------------------
CREATE TABLE IF NOT EXISTS quiz_attempts (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT       NOT NULL,
    quiz_id      INT       NOT NULL,
    score        INT       DEFAULT 0,
    total        INT       DEFAULT 0,
    passed       TINYINT(1) DEFAULT 0,
    attempted_at TIMESTAMP  DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)  REFERENCES users(id)   ON DELETE CASCADE,
    FOREIGN KEY (quiz_id)  REFERENCES quizzes(id) ON DELETE CASCADE
) ENGINE=INNODB;

-- ----------------------
-- Reviews
-- ----------------------
CREATE TABLE IF NOT EXISTS reviews (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT       NOT NULL,
    course_id  INT       NOT NULL,
    rating     INT       CHECK(rating BETWEEN 1 AND 5),
    comment    TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_review (user_id, course_id),
    FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=INNODB;

-- ----------------------
-- Announcements
-- ----------------------
CREATE TABLE IF NOT EXISTS announcements (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    course_id     INT          NOT NULL,
    instructor_id INT          NOT NULL,
    title         VARCHAR(200) NOT NULL,
    message       TEXT         NOT NULL,
    created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id)     REFERENCES courses(id) ON DELETE CASCADE,
    FOREIGN KEY (instructor_id) REFERENCES users(id)   ON DELETE CASCADE
) ENGINE=INNODB;

-- ----------------------
-- Seed: Categories
-- ----------------------
INSERT INTO categories (name, slug, icon) VALUES
('Web Development', 'web-development', 'code'),
('Data Science',    'data-science',    'chart-bar'),
('Design',          'design',          'paint-brush'),
('Business',        'business',        'briefcase'),
('Marketing',       'marketing',       'bullhorn'),
('Photography',     'photography',     'camera');

-- ======================================================
-- NOTE: Do NOT seed users here.
-- Run  http://localhost/lms/setup.php  ONCE after import
-- to create the 3 demo accounts with correct password hashes.
-- ======================================================