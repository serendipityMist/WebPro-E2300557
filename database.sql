-- ============================================================
-- EduSkill Marketplace System — Database Schema
-- Run this SQL to set up the database
-- ============================================================

CREATE DATABASE IF NOT EXISTS ems_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ems_db;

-- ── Users (Learners) ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(150) NOT NULL,
    email        VARCHAR(200) NOT NULL UNIQUE,
    phone        VARCHAR(20),
    password     VARCHAR(255) NOT NULL,
    role         ENUM('learner','provider','officer') DEFAULT 'learner',
    avatar       VARCHAR(255),
    status       ENUM('active','suspended') DEFAULT 'active',
    reset_token  VARCHAR(100),
    reset_expiry DATETIME,
    created_at   DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ── Training Providers ───────────────────────────────────────
CREATE TABLE IF NOT EXISTS providers (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL,
    org_name        VARCHAR(200) NOT NULL,
    reg_number      VARCHAR(100) NOT NULL UNIQUE,
    contact_person  VARCHAR(150) NOT NULL,
    phone           VARCHAR(20),
    email           VARCHAR(200) NOT NULL,
    website         VARCHAR(255),
    description     TEXT,
    category        VARCHAR(100),
    logo            VARCHAR(255),
    status          ENUM('pending','approved','rejected') DEFAULT 'pending',
    rejection_reason TEXT,
    approved_by     INT,
    approved_at     DATETIME,
    doc_registration VARCHAR(255),
    doc_accreditation VARCHAR(255),
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ── Ministry Officers ────────────────────────────────────────
CREATE TABLE IF NOT EXISTS officers (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    officer_id VARCHAR(50) NOT NULL UNIQUE,
    department VARCHAR(200),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ── Courses ──────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS courses (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    provider_id  INT NOT NULL,
    title        VARCHAR(255) NOT NULL,
    slug         VARCHAR(255) NOT NULL UNIQUE,
    description  TEXT,
    category     VARCHAR(100),
    level        ENUM('beginner','intermediate','advanced','all') DEFAULT 'all',
    mode         ENUM('online','physical','hybrid') DEFAULT 'online',
    duration     VARCHAR(50),
    language     VARCHAR(50) DEFAULT 'English',
    price        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    original_price DECIMAL(10,2),
    max_participants INT,
    thumbnail    VARCHAR(255),
    status       ENUM('active','draft','inactive') DEFAULT 'draft',
    total_enrolled INT DEFAULT 0,
    avg_rating   DECIMAL(3,2) DEFAULT 0.00,
    total_reviews INT DEFAULT 0,
    created_at   DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (provider_id) REFERENCES providers(id) ON DELETE CASCADE
);

-- ── Enrolments ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS enrolments (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    learner_id     INT NOT NULL,
    course_id      INT NOT NULL,
    provider_id    INT NOT NULL,
    receipt_no     VARCHAR(50) NOT NULL UNIQUE,
    amount_paid    DECIMAL(10,2) NOT NULL,
    payment_method VARCHAR(50) DEFAULT 'card',
    transaction_id VARCHAR(100),
    status         ENUM('pending','paid','cancelled','refunded') DEFAULT 'pending',
    enrolled_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    completed_at   DATETIME,
    UNIQUE KEY unique_enrolment (learner_id, course_id),
    FOREIGN KEY (learner_id)  REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id)   REFERENCES courses(id) ON DELETE CASCADE,
    FOREIGN KEY (provider_id) REFERENCES providers(id) ON DELETE CASCADE
);

-- ── Reviews ──────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS reviews (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    course_id   INT NOT NULL,
    learner_id  INT NOT NULL,
    enrolment_id INT NOT NULL,
    rating      TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    review_text TEXT,
    status      ENUM('published','hidden','flagged') DEFAULT 'published',
    flag_reason VARCHAR(255),
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_review (course_id, learner_id),
    FOREIGN KEY (course_id)    REFERENCES courses(id) ON DELETE CASCADE,
    FOREIGN KEY (learner_id)   REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (enrolment_id) REFERENCES enrolments(id) ON DELETE CASCADE
);

-- ── Notifications ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS notifications (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    type        ENUM('enrolment','review','approval','system','report') DEFAULT 'system',
    title       VARCHAR(255) NOT NULL,
    message     TEXT,
    link        VARCHAR(255),
    is_read     TINYINT(1) DEFAULT 0,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ── Password Reset Tokens ────────────────────────────────────
CREATE TABLE IF NOT EXISTS password_resets (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    email      VARCHAR(200) NOT NULL,
    token      VARCHAR(100) NOT NULL,
    expires_at DATETIME NOT NULL,
    used       TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ── Indexes ──────────────────────────────────────────────────
CREATE INDEX idx_courses_provider  ON courses(provider_id);
CREATE INDEX idx_courses_status    ON courses(status);
CREATE INDEX idx_courses_category  ON courses(category);
CREATE INDEX idx_enrolments_learner ON enrolments(learner_id);
CREATE INDEX idx_enrolments_course  ON enrolments(course_id);
CREATE INDEX idx_reviews_course     ON reviews(course_id);
CREATE INDEX idx_notifications_user ON notifications(user_id, is_read);

-- ── Seed Data: Default Officer Account ───────────────────────
INSERT IGNORE INTO users (name, email, password, role) VALUES
('Admin Officer', 'officer@ems.gov.my', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'officer');
-- default password: password

INSERT IGNORE INTO officers (user_id, officer_id, department)
SELECT id, 'OFF-001', 'Ministry of Human Resources'
FROM users WHERE email = 'officer@ems.gov.my';

-- ── Seed: Sample Learner ─────────────────────────────────────
INSERT IGNORE INTO users (name, email, password, role) VALUES
('Ali Hassan', 'ali@learner.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'learner');
