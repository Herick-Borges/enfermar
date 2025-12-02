-- Update schema for access request system and prescriptions
-- Run this after setup.sql

USE enfermar_db;

-- Add columns to tbMedication for prescription tracking
ALTER TABLE tbMedication 
ADD COLUMN prescribed_by_doctor_id INT NULL AFTER patient_id,
ADD COLUMN prescription_record_id INT NULL AFTER prescribed_by_doctor_id,
ADD FOREIGN KEY (prescribed_by_doctor_id) REFERENCES tbDoctor(id) ON DELETE SET NULL,
ADD FOREIGN KEY (prescription_record_id) REFERENCES tbHealthRecord(id) ON DELETE SET NULL;

-- Add index for better performance
ALTER TABLE tbMedication
ADD INDEX idx_prescribed_by (prescribed_by_doctor_id);

-- Add notification types for access requests
-- tbNotification already supports these via notification_type ENUM
-- We'll use: 'medication_reminder', 'appointment_reminder', 'record_update', 'appointment_change'
-- Need to add new types

ALTER TABLE tbNotification
MODIFY COLUMN notification_type ENUM(
    'medication_reminder', 
    'appointment_reminder', 
    'record_update', 
    'appointment_change',
    'access_request',
    'access_approved',
    'access_denied',
    'new_prescription',
    'record_shared'
) NOT NULL;

-- Update complete
SELECT 'Schema updated successfully for access request system!' as status;
