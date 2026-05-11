-- RESHIRE Database Schema
-- Run this in phpMyAdmin or MySQL CLI

CREATE DATABASE IF NOT EXISTS reshire_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE reshire_db;

-- Users Table (Startups/Companies)
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    company_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    plan ENUM('starter', 'pro', 'enterprise') DEFAULT 'starter',
    plan_status ENUM('active', 'trial', 'expired', 'cancelled') DEFAULT 'trial',
    trial_ends_at DATETIME NULL,
    subscription_id VARCHAR(255) NULL,
    razorpay_customer_id VARCHAR(255) NULL,
    phone VARCHAR(20) NULL,
    website VARCHAR(255) NULL,
    address TEXT NULL,
    logo_url VARCHAR(500) NULL,
    is_admin BOOLEAN DEFAULT FALSE,
    email_verified BOOLEAN DEFAULT FALSE,
    verification_token VARCHAR(100) NULL,
    password_reset_token VARCHAR(100) NULL,
    password_reset_expires DATETIME NULL,
    last_login DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_plan (plan_status)
);

-- Resumes Table
CREATE TABLE resumes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NULL,
    uploaded_by INT NOT NULL,
    candidate_name VARCHAR(255) NOT NULL,
    candidate_email VARCHAR(255) NULL,
    candidate_phone VARCHAR(20) NULL,
    file_name VARCHAR(500) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_size INT NOT NULL,
    file_type VARCHAR(50) NOT NULL,
    skills JSON NULL,
    experience_years INT DEFAULT 0,
    current_job_title VARCHAR(255) NULL,
    current_company VARCHAR(255) NULL,
    previous_companies JSON NULL,
    education JSON NULL,
    certifications JSON NULL,
    languages JSON NULL,
    expected_salary_min DECIMAL(10,2) NULL,
    expected_salary_max DECIMAL(10,2) NULL,
    current_location VARCHAR(255) NULL,
    preferred_locations JSON NULL,
    resume_summary TEXT NULL,
    ai_embedding LONGTEXT NULL,
    quality_score INT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    views_count INT DEFAULT 0,
    shortlisted_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_skills (skills(255)),
    INDEX idx_experience (experience_years),
    INDEX idx_location (current_location(100)),
    INDEX idx_quality (quality_score),
    FULLTEXT INDEX ft_search (candidate_name, current_job_title, skills, resume_summary)
);

-- Saved Candidates
CREATE TABLE saved_candidates (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    resume_id INT NOT NULL,
    notes TEXT NULL,
    tags JSON NULL,
    status ENUM('new', 'contacted', 'interviewed', 'hired', 'rejected') DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (resume_id) REFERENCES resumes(id) ON DELETE CASCADE,
    UNIQUE KEY unique_save (user_id, resume_id),
    INDEX idx_user_status (user_id, status)
);

-- Search History
CREATE TABLE search_history (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    query TEXT NOT NULL,
    filters JSON NULL,
    results_count INT DEFAULT 0,
    searched_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_time (user_id, searched_at)
);

-- Subscriptions
CREATE TABLE subscriptions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    plan_type ENUM('starter', 'pro', 'enterprise') NOT NULL,
    razorpay_subscription_id VARCHAR(255) UNIQUE NOT NULL,
    razorpay_order_id VARCHAR(255) NULL,
    status ENUM('active', 'cancelled', 'expired', 'pending') DEFAULT 'pending',
    current_period_start DATETIME NOT NULL,
    current_period_end DATETIME NOT NULL,
    cancel_at_period_end BOOLEAN DEFAULT FALSE,
    searches_used INT DEFAULT 0,
    searches_limit INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_status (user_id, status)
);

-- Payments
CREATE TABLE payments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    subscription_id INT NULL,
    razorpay_payment_id VARCHAR(255) UNIQUE NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    currency VARCHAR(3) DEFAULT 'INR',
    status ENUM('captured', 'failed', 'refunded') NOT NULL,
    payment_method VARCHAR(100) NULL,
    invoice_number VARCHAR(100) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (subscription_id) REFERENCES subscriptions(id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_payment_id (razorpay_payment_id)
);

-- Activity Logs
CREATE TABLE activity_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    admin_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(50) NOT NULL,
    entity_id INT NULL,
    old_values JSON NULL,
    new_values JSON NULL,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_action_time (action, created_at)
);

-- Job Postings (Future)
CREATE TABLE job_postings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NULL,
    skills_required JSON NOT NULL,
    experience_min INT DEFAULT 0,
    experience_max INT DEFAULT 10,
    location VARCHAR(255) NULL,
    job_type ENUM('full-time', 'part-time', 'contract', 'internship') DEFAULT 'full-time',
    salary_min DECIMAL(10,2) NULL,
    salary_max DECIMAL(10,2) NULL,
    is_active BOOLEAN DEFAULT TRUE,
    applications_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_active (user_id, is_active),
    INDEX idx_skills (skills_required(255))
);
