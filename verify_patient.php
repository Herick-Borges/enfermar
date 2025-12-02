<?php
// Force development environment
define('APP_ENV_OVERRIDE', 'development');

require_once __DIR__ . '/conexao/conexao.php';

echo "Testing Patient Profile Logic...\n";

// 1. Create a test user if not exists
$email = 'test_patient@example.com';
$username = 'test_patient';
$password = password_hash('password123', PASSWORD_DEFAULT);

$stmt = $pdo->prepare("SELECT id FROM tbUser WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user) {
    $stmt = $pdo->prepare("INSERT INTO tbUser (username, email, password_hash, role) VALUES (?, ?, ?, 'patient')");
    $stmt->execute([$username, $email, $password]);
    $userId = $pdo->lastInsertId();
    echo "Created test user (ID: $userId)\n";
} else {
    $userId = $user['id'];
    echo "Using existing test user (ID: $userId)\n";
}

// 2. Simulate Profile Creation (like edit_profile.php)
$fullName = "Test Patient Name";
$dob = "1990-01-01";
$gender = "male";

// Check if patient record exists
$stmt = $pdo->prepare("SELECT id FROM tbPatient WHERE user_id = ?");
$stmt->execute([$userId]);
$exists = $stmt->fetch();

if ($exists) {
    echo "Patient record already exists. Updating...\n";
    $sql = "UPDATE tbPatient SET full_name = ?, date_of_birth = ?, gender = ? WHERE user_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$fullName, $dob, $gender, $userId]);
} else {
    echo "Creating new patient record...\n";
    $sql = "INSERT INTO tbPatient (full_name, date_of_birth, gender, user_id) VALUES (?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$fullName, $dob, $gender, $userId]);
}

// 3. Verify Data Retrieval (like profile.php)
$stmt = $pdo->prepare("SELECT * FROM tbPatient WHERE user_id = ?");
$stmt->execute([$userId]);
$patient = $stmt->fetch();

if ($patient && $patient['full_name'] === $fullName) {
    echo "SUCCESS: Patient profile verified.\n";
    echo "Name: " . $patient['full_name'] . "\n";
} else {
    echo "FAILURE: Could not verify patient profile.\n";
    exit(1);
}
