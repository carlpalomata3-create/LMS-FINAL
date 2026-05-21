-- ============================================================
-- Library Management System - Database Setup Script
-- Run this in your MySQL client (phpMyAdmin, MySQL Workbench, etc.)
-- ============================================================

-- Step 1: Create the database
CREATE DATABASE IF NOT EXISTS library_db;
USE library_db;

-- ============================================================
-- TABLE: users
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(50)  NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    role       ENUM('admin','librarian','student') NOT NULL DEFAULT 'student',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- TABLE: books
-- ============================================================
CREATE TABLE IF NOT EXISTS books (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    title            VARCHAR(200) NOT NULL,
    author           VARCHAR(150) NOT NULL,
    isbn             VARCHAR(20)  UNIQUE,
    genre            VARCHAR(80),
    year_published   YEAR,
    copies_total     INT NOT NULL DEFAULT 1,
    copies_available INT NOT NULL DEFAULT 1,
    added_at         DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- TABLE: booksTransaction
-- FIX: Added missing comma between FOREIGN KEY declarations,
--      changed transactionStatus to VARCHAR to match PHP code,
--      added due_date and returned_date columns used in dashboard.php
-- ============================================================
CREATE TABLE IF NOT EXISTS booksTransaction (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    userID            INT NOT NULL,
    bookID            INT NOT NULL,
    quantity          INT NOT NULL DEFAULT 1,
    created_by        INT,
    createdDate       DATETIME NOT NULL,
    due_date          DATETIME,
    returned_date     DATETIME,
    transactionStatus VARCHAR(20) NOT NULL DEFAULT 'borrowed',
    FOREIGN KEY (userID)  REFERENCES users(id),
    FOREIGN KEY (bookID)  REFERENCES books(id)
);

-- ============================================================
-- SAMPLE DATA
-- Passwords: admin/librarian → admin123 | student → student123
-- These are freshly generated bcrypt hashes (cost 12).
-- If login still fails, run generate_hash.php once and replace.
-- ============================================================

INSERT INTO users (username, password, role) VALUES
('admin',     '$2y$12$XuCxKbnYHaOJUFVGcFr.IuKp8Oz95Bp5o6uqbPm/V.I1.5PmFdxjy', 'admin'),
('librarian', '$2y$12$XuCxKbnYHaOJUFVGcFr.IuKp8Oz95Bp5o6uqbPm/V.I1.5PmFdxjy', 'librarian'),
('student',   '$2y$12$TH37DkxTSX6tgHMN3sE9E.e0B/a8TkLdkHp.s4yN2rLVUqOUHbFJi', 'student');
-- admin → admin123 | librarian → admin123 | student → student123

INSERT INTO books (title, author, isbn, genre, year_published, copies_total, copies_available) VALUES
('To Kill a Mockingbird',     'Harper Lee',           '978-0-06-112008-4', 'Fiction',       1960, 3, 3),
('1984',                      'George Orwell',        '978-0-45-228285-3', 'Dystopian',     1949, 2, 2),
('The Great Gatsby',          'F. Scott Fitzgerald',  '978-0-74-326009-8', 'Classic',       1925, 2, 1),
('A Brief History of Time',   'Stephen Hawking',      '978-0-55-305340-1', 'Science',       1988, 1, 1),
('Sapiens',                   'Yuval Noah Harari',    '978-0-06-231609-7', 'Non-Fiction',   2011, 2, 2),
('The Alchemist',             'Paulo Coelho',         '978-0-06-231500-7', 'Fiction',       1988, 3, 3),
('Introduction to Algorithms','Thomas H. Cormen',     '978-0-26-204630-5', 'Computer Sci.', 2009, 1, 1),
('Pride and Prejudice',       'Jane Austen',          '978-0-14-143951-8', 'Classic',       1813, 2, 2);