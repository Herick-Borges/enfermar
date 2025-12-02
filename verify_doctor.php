<?php
define('APP_ENV_OVERRIDE', 'development');
require_once __DIR__ . '/conexao/conexao.php';

echo "Testing Doctor Module Logic...\n";

// 1. Create Test Doctor
$email = 'dr_test@example.com';
$stmt = $pdo->prepare("SELECT id FROM tbUser WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user) {
    $stmt = $pdo->prepare("INSERT INTO tbUser (username, email, password_hash, role) VALUES (?, ?, ?, 'doctor')");
    $stmt->execute(['dr_test', $email, password_hash('pass', PASSWORD_DEFAULT)]);
    $userId = $pdo->lastInsertId();
    
    $stmt = $pdo->prepare("INSERT INTO tbDoctor (user_id, full_name, license_number) VALUES (?, ?, ?)");
    $stmt->execute([$userId, 'Dr. Test', 'CRM12345']);
    echo "Created test doctor.\n";
} else {
    $userId = $user['id'];
    echo "Using existing test doctor.\n";
}

// Get Doctor ID
$stmt = $pdo->prepare("SELECT id FROM tbDoctor WHERE user_id = ?");
$stmt->execute([$userId]);
$doctor = $stmt->fetch();
$doctorId = $doctor['id'];

// 2. Get Test Patient (ID 2)
$patientUserId = 2;
$stmt = $pdo->prepare("SELECT id FROM tbPatient WHERE user_id = ?");
$stmt->execute([$patientUserId]);
$patient = $stmt->fetch();
$patientId = $patient['id'];

// 3. Create Record as Doctor
echo "Creating record as doctor...\n";
$title = "Doctor Created Record " . time();
$sql = "INSERT INTO tbHealthRecord (patient_id, doctor_id, created_by_id, record_date, record_type, title, description) 
        VALUES (?, ?, ?, CURDATE(), 'diagnosis', ?, 'Created by verification script')";
$stmt = $pdo->prepare($sql);
$stmt->execute([$patientId, $doctorId, $userId, $title]);
$recId = $pdo->lastInsertId();

echo "Record created (ID: $recId)\n";

// 4. Verify Record Exists and is linked to Doctor
$stmt = $pdo->prepare("SELECT * FROM tbHealthRecord WHERE id = ?");
$stmt->execute([$recId]);
$rec = $stmt->fetch();

if ($rec && $rec['doctor_id'] == $doctorId) {
    echo "SUCCESS: Doctor record verified.\n";
} else {
    echo "FAILURE: Record verification failed.\n";
    exit(1);
}
