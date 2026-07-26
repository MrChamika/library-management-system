-- Create database if not exists
CREATE DATABASE IF NOT EXISTS `library_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `library_db`;

-- Librarians Table
CREATE TABLE IF NOT EXISTS `librarians` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `fullname` VARCHAR(100) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Books Table
CREATE TABLE IF NOT EXISTS `books` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL,
  `author` VARCHAR(100) NOT NULL,
  `isbn` VARCHAR(20) NOT NULL UNIQUE,
  `genre` VARCHAR(50) NOT NULL,
  `copies_available` INT NOT NULL DEFAULT 1,
  `cover_image` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Reservations Table
CREATE TABLE IF NOT EXISTS `reservations` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `book_id` INT NOT NULL,
  `student_name` VARCHAR(100) NOT NULL,
  `student_phone` VARCHAR(20) NOT NULL,
  `reserve_date` DATE NOT NULL,
  `return_date` DATE NOT NULL,
  `status` ENUM('Pending', 'Approved', 'Returned', 'Cancelled') DEFAULT 'Pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`book_id`) REFERENCES `books`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed default librarian (Username: admin, Password: admin123)
INSERT INTO `librarians` (`id`, `username`, `password`, `fullname`)
VALUES (1, 'admin', '$2y$10$v7gWd5w5D7eA0k7R8F2cTeHpx7gZ99kY0Y6781jBqD41xYmB/7U0S', 'System Librarian')
ON DUPLICATE KEY UPDATE `username` = `username`;

-- Seed sample books
INSERT INTO `books` (`id`, `title`, `author`, `isbn`, `genre`, `copies_available`, `cover_image`)
VALUES 
(1, 'The Great Gatsby', 'F. Scott Fitzgerald', '9780743273565', 'Fiction', 5, 'uploads/gatsby.png'),
(2, 'A Brief History of Time', 'Stephen Hawking', '9780553380163', 'Science', 3, 'uploads/hawking.png'),
(3, 'The Hobbit', 'J.R.R. Tolkien', '9780261102217', 'Fantasy', 4, 'uploads/hobbit.png')
ON DUPLICATE KEY UPDATE `isbn` = `isbn`;
