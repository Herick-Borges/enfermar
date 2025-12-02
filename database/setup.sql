-- Create database
CREATE DATABASE IF NOT EXISTS enfermar_db 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE enfermar_db;

-- Create user (Adjust password in production)
-- CREATE USER IF NOT EXISTS 'enfermar_user'@'localhost' IDENTIFIED BY 'secure_password';
-- GRANT ALL PRIVILEGES ON enfermar_db.* TO 'enfermar_user'@'localhost';
-- FLUSH PRIVILEGES;

-- tbUser
CREATE TABLE IF NOT EXISTS tbUser (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('patient', 'doctor', 'administrator') NOT NULL,
    status ENUM('active', 'locked', 'inactive') DEFAULT 'active',
    failed_login_attempts INT DEFAULT 0,
    locked_until DATETIME NULL,
    email_verified BOOLEAN DEFAULT FALSE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login DATETIME NULL,
    INDEX idx_email (email),
    INDEX idx_username (username),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- tbPatient
CREATE TABLE IF NOT EXISTS tbPatient (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT UNIQUE NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    date_of_birth DATE NOT NULL,
    gender ENUM('male', 'female', 'other', 'prefer_not_to_say'),
    phone VARCHAR(20),
    address TEXT,
    blood_type VARCHAR(5),
    allergies TEXT,
    chronic_conditions TEXT,
    emergency_contact_name VARCHAR(100),
    emergency_contact_phone VARCHAR(20),
    health_preferences TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES tbUser(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- tbDoctor
CREATE TABLE IF NOT EXISTS tbDoctor (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT UNIQUE NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    license_number VARCHAR(20) UNIQUE NOT NULL,
    specialty VARCHAR(100),
    institution VARCHAR(200),
    phone VARCHAR(20),
    bio TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES tbUser(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_license (license_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- tbAdministrator
CREATE TABLE IF NOT EXISTS tbAdministrator (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT UNIQUE NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    phone VARCHAR(20),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES tbUser(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- tbMedication
CREATE TABLE IF NOT EXISTS tbMedication (
    id INT PRIMARY KEY AUTO_INCREMENT,
    patient_id INT NOT NULL,
    medication_name VARCHAR(200) NOT NULL,
    dosage VARCHAR(100) NOT NULL,
    frequency INT NOT NULL COMMENT 'Times per day',
    schedule_times JSON NOT NULL COMMENT 'Array of time strings ["08:00", "20:00"]',
    start_date DATE NOT NULL,
    end_date DATE NULL,
    status ENUM('active', 'discontinued') DEFAULT 'active',
    instructions TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES tbPatient(id) ON DELETE CASCADE,
    INDEX idx_patient_status (patient_id, status),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- tbMedicationLog
CREATE TABLE IF NOT EXISTS tbMedicationLog (
    id INT PRIMARY KEY AUTO_INCREMENT,
    medication_id INT NOT NULL,
    scheduled_time DATETIME NOT NULL,
    taken_time DATETIME NULL,
    status ENUM('taken', 'missed', 'skipped') NOT NULL,
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (medication_id) REFERENCES tbMedication(id) ON DELETE CASCADE,
    INDEX idx_medication_date (medication_id, scheduled_time),
    INDEX idx_scheduled_time (scheduled_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- tbAppointment
CREATE TABLE IF NOT EXISTS tbAppointment (
    id INT PRIMARY KEY AUTO_INCREMENT,
    patient_id INT NOT NULL,
    doctor_id INT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    healthcare_provider VARCHAR(200) NOT NULL,
    location TEXT,
    appointment_type ENUM('consultation', 'exam', 'procedure', 'follow_up') NOT NULL,
    status ENUM('scheduled', 'completed', 'cancelled', 'rescheduled') DEFAULT 'scheduled',
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    cancelled_at DATETIME NULL,
    FOREIGN KEY (patient_id) REFERENCES tbPatient(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES tbDoctor(id) ON DELETE SET NULL,
    INDEX idx_patient_date (patient_id, appointment_date),
    INDEX idx_doctor_date (doctor_id, appointment_date),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- tbHealthRecord
CREATE TABLE IF NOT EXISTS tbHealthRecord (
    id INT PRIMARY KEY AUTO_INCREMENT,
    patient_id INT NOT NULL,
    record_date DATE NOT NULL,
    record_type ENUM('diagnosis', 'treatment', 'prescription', 'note', 'exam_result') NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    doctor_id INT NULL,
    created_by_id INT NOT NULL,
    is_shared BOOLEAN DEFAULT FALSE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES tbPatient(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES tbDoctor(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by_id) REFERENCES tbUser(id) ON DELETE RESTRICT,
    FULLTEXT INDEX idx_search (title, description),
    INDEX idx_patient_date (patient_id, record_date),
    INDEX idx_type (record_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- tbMedicalDocument
CREATE TABLE IF NOT EXISTS tbMedicalDocument (
    id INT PRIMARY KEY AUTO_INCREMENT,
    health_record_id INT NULL,
    patient_id INT NOT NULL,
    document_type ENUM('exam', 'report', 'prescription', 'image') NOT NULL,
    original_filename VARCHAR(255) NOT NULL,
    stored_filename VARCHAR(255) UNIQUE NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_size INT NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    encryption_key VARBINARY(256) NOT NULL COMMENT 'Encrypted with master key',
    uploaded_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    uploaded_by_id INT NOT NULL,
    FOREIGN KEY (health_record_id) REFERENCES tbHealthRecord(id) ON DELETE SET NULL,
    FOREIGN KEY (patient_id) REFERENCES tbPatient(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by_id) REFERENCES tbUser(id) ON DELETE RESTRICT,
    INDEX idx_patient (patient_id),
    INDEX idx_health_record (health_record_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- tbAuthorizedAccess
CREATE TABLE IF NOT EXISTS tbAuthorizedAccess (
    id INT PRIMARY KEY AUTO_INCREMENT,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    access_level ENUM('read', 'write') DEFAULT 'read',
    granted_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME NULL,
    is_active BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (patient_id) REFERENCES tbPatient(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES tbDoctor(id) ON DELETE CASCADE,
    UNIQUE KEY unique_access (patient_id, doctor_id),
    INDEX idx_doctor_active (doctor_id, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- tbAccessLog
CREATE TABLE IF NOT EXISTS tbAccessLog (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    patient_id INT NOT NULL,
    action ENUM('view', 'create', 'update', 'delete') NOT NULL,
    resource_type ENUM('health_record', 'document', 'profile') NOT NULL,
    resource_id INT NOT NULL,
    ip_address VARCHAR(45),
    accessed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES tbUser(id) ON DELETE CASCADE,
    FOREIGN KEY (patient_id) REFERENCES tbPatient(id) ON DELETE CASCADE,
    INDEX idx_patient_date (patient_id, accessed_at),
    INDEX idx_user_date (user_id, accessed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- tbNotification
CREATE TABLE IF NOT EXISTS tbNotification (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    notification_type ENUM('medication_reminder', 'appointment_reminder', 'record_update', 'appointment_change') NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    priority ENUM('low', 'normal', 'high') DEFAULT 'normal',
    status ENUM('pending', 'sent', 'failed', 'read') DEFAULT 'pending',
    scheduled_for DATETIME NOT NULL,
    sent_at DATETIME NULL,
    read_at DATETIME NULL,
    delivery_method ENUM('email', 'sms', 'in_app') NOT NULL,
    metadata JSON NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES tbUser(id) ON DELETE CASCADE,
    INDEX idx_user_status (user_id, status),
    INDEX idx_scheduled (scheduled_for, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- tbNotificationPreferences
CREATE TABLE IF NOT EXISTS tbNotificationPreferences (
    user_id INT PRIMARY KEY,
    medication_reminders_enabled BOOLEAN DEFAULT TRUE,
    medication_reminders_method ENUM('email', 'sms', 'in_app', 'all') DEFAULT 'in_app',
    appointment_reminders_enabled BOOLEAN DEFAULT TRUE,
    appointment_reminders_method ENUM('email', 'sms', 'in_app', 'all') DEFAULT 'all',
    record_updates_enabled BOOLEAN DEFAULT TRUE,
    record_updates_method ENUM('email', 'sms', 'in_app', 'all') DEFAULT 'in_app',
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES tbUser(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- tbShareableLink
CREATE TABLE IF NOT EXISTS tbShareableLink (
    id INT PRIMARY KEY AUTO_INCREMENT,
    token VARCHAR(64) UNIQUE NOT NULL,
    health_record_id INT NOT NULL,
    patient_id INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME NOT NULL,
    access_count INT DEFAULT 0,
    last_accessed_at DATETIME NULL,
    FOREIGN KEY (health_record_id) REFERENCES tbHealthRecord(id) ON DELETE CASCADE,
    FOREIGN KEY (patient_id) REFERENCES tbPatient(id) ON DELETE CASCADE,
    INDEX idx_token (token),
    INDEX idx_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- tbProfileChangeLog
CREATE TABLE IF NOT EXISTS tbProfileChangeLog (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    field_name VARCHAR(100) NOT NULL,
    old_value TEXT NULL,
    new_value TEXT NULL,
    changed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    ip_address VARCHAR(45),
    FOREIGN KEY (user_id) REFERENCES tbUser(id) ON DELETE CASCADE,
    INDEX idx_user_date (user_id, changed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
