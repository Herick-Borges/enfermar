-- Database: enfermar_db
CREATE DATABASE IF NOT EXISTS enfermar_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE enfermar_db;

-- Table: tbUser
-- Handles authentication and core user data
CREATE TABLE IF NOT EXISTS tbUser (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('patient', 'doctor', 'administrator') NOT NULL,
    status ENUM('active', 'locked', 'inactive') DEFAULT 'active',
    failed_login_attempts INT DEFAULT 0,
    locked_until DATETIME NULL,
    last_login DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Table: tbPatient
-- Specific data for patients, linked to tbUser
CREATE TABLE IF NOT EXISTS tbPatient (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    date_of_birth DATE NOT NULL,
    gender ENUM('male', 'female', 'other', 'prefer_not_to_say') DEFAULT 'prefer_not_to_say',
    phone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES tbUser(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Table: tbDoctor
-- Specific data for doctors, linked to tbUser
CREATE TABLE IF NOT EXISTS tbDoctor (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    license_number VARCHAR(50) NOT NULL UNIQUE COMMENT 'CRM or equivalent',
    specialty VARCHAR(100),
    phone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES tbUser(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Table: tbAppointment
-- Manages appointments between patients and doctors
CREATE TABLE IF NOT EXISTS tbAppointment (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    appointment_date DATETIME NOT NULL,
    status ENUM('scheduled', 'completed', 'cancelled') DEFAULT 'scheduled',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES tbPatient(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES tbDoctor(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Table: tbDocument
-- Stores references to uploaded medical documents
CREATE TABLE IF NOT EXISTS tbDocument (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    doctor_id INT NULL,
    file_path VARCHAR(255) NOT NULL,
    file_type VARCHAR(50),
    description VARCHAR(255),
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES tbPatient(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES tbDoctor(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Optional: Insert a default administrator
-- Password is 'admin123' (hashed) - CHANGE IN PRODUCTION
-- $2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi is 'password' default in laravel, let's generate a specific one or just leave it for registration.
-- For safety, I will not insert a default admin to avoid security risks, but here is the structure comment.
-- INSERT INTO tbUser (username, email, password_hash, role) VALUES ('admin', 'admin@enfermar.com', '$2y$10$YourHashedPasswordHere', 'administrator');
