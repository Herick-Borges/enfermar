<?php
define('APP_ENV_OVERRIDE', 'development');
require_once __DIR__ . '/conexao/conexao.php';
require_once __DIR__ . '/includes/system_helper.php';

echo "Testing Phase 4 Features...\n";

// 1. Test Notification Creation
echo "Creating notification...\n";
$stmt = $pdo->query("SELECT id FROM tbUser LIMIT 1");
$userId = $stmt->fetchColumn();

createNotification($userId, 'appointment_reminder', 'Test Notification', 'This is a test.');

$stmt = $pdo->prepare("SELECT * FROM tbNotification WHERE user_id = ? ORDER BY id DESC LIMIT 1");
$stmt->execute([$userId]);
$notif = $stmt->fetch();

if ($notif && $notif['title'] === 'Test Notification') {
    echo "SUCCESS: Notification created.\n";
} else {
    echo "FAILURE: Notification creation failed.\n";
    exit(1);
}

// 2. Test Audit Log
echo "Creating audit log...\n";
$stmt = $pdo->query("SELECT id FROM tbPatient LIMIT 1");
$patientId = $stmt->fetchColumn();

logAccess($userId, $patientId, 'view', 'profile', $patientId);

$stmt = $pdo->prepare("SELECT * FROM tbAccessLog WHERE user_id = ? ORDER BY id DESC LIMIT 1");
$stmt->execute([$userId]);
$log = $stmt->fetch();

if ($log && $log['action'] === 'view') {
    echo "SUCCESS: Audit log created.\n";
} else {
    echo "FAILURE: Audit log creation failed.\n";
    exit(1);
}

// 3. Test Document Upload Logic (Mock)
echo "Testing document upload logic (mock)...\n";
// We can't easily test file upload via CLI without a real file, 
// but we can verify the DB insert logic if we had a file.
// Skipping actual file move, just testing DB insert with dummy path.

try {
    $stmt = $pdo->prepare("INSERT INTO tbMedicalDocument 
        (health_record_id, patient_id, document_type, original_filename, stored_filename, file_path, file_size, mime_type, encryption_key, uploaded_by_id) 
        VALUES (NULL, ?, 'report', 'test.pdf', 'test_stored.pdf', '/tmp/test.pdf', 1024, 'application/pdf', 'key', ?)");
    $stmt->execute([$patientId, $userId]);
    echo "SUCCESS: Document DB insert verified.\n";
} catch (PDOException $e) {
    echo "FAILURE: Document DB insert failed: " . $e->getMessage() . "\n";
    exit(1);
}
