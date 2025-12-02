<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'enfermar_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Application settings
define('APP_NAME', 'Enfermar');
define('APP_URL', 'http://localhost/trab.lulu'); // Adjust based on local setup
define('APP_ENV', 'development'); // development, staging, production

// Security settings
define('MASTER_ENCRYPTION_KEY', 'change_this_to_a_secure_random_string_in_production');
define('SESSION_LIFETIME', 1800); // 30 minutes

// File upload settings
define('UPLOAD_MAX_SIZE', 10485760); // 10MB in bytes
define('UPLOAD_PATH', __DIR__ . '/../uploads/medical_documents/');
define('ALLOWED_MIME_TYPES', ['application/pdf', 'image/jpeg', 'image/png']);

// Email settings (Placeholder)
define('SMTP_HOST', 'smtp.example.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'noreply@enfermar.example.com');
define('SMTP_PASS', 'smtp_password');
define('SMTP_FROM', 'noreply@enfermar.example.com');
define('SMTP_FROM_NAME', 'Enfermar Health Platform');

// Notification settings
define('NOTIFICATION_ENABLED', true);
define('NOTIFICATION_EMAIL_ENABLED', true);
define('NOTIFICATION_SMS_ENABLED', false);

// Timezone
date_default_timezone_set('America/Sao_Paulo');

// Error reporting for development
if (APP_ENV === 'development') {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/../logs/php_errors.log');
    error_reporting(E_ALL);
}
