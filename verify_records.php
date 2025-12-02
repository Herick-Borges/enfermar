<?php
define('APP_ENV_OVERRIDE', 'development');
require_once __DIR__ . '/conexao/conexao.php';

echo "Testing Appointment and Record Logic...\n";

// Get test user (ID 2)
$userId = 2; 
$stmt = $pdo->prepare("SELECT id FROM tbPatient WHERE user_id = ?");
$stmt->execute([$userId]);
$patient = $stmt->fetch();

if (!$patient) {
    die("Test patient not found. Run verify_patient.php first.\n");
}

$patientId = $patient['id'];

// 1. Create Dummy Appointment
echo "Creating dummy appointment...\n";
$sql = "INSERT INTO tbAppointment (patient_id, appointment_date, appointment_time, healthcare_provider, appointment_type, status) 
        VALUES (?, CURDATE(), '14:30:00', 'Dr. Test', 'consultation', 'scheduled')";
$stmt = $pdo->prepare($sql);
$stmt->execute([$patientId]);
$apptId = $pdo->lastInsertId();
echo "Appointment created (ID: $apptId)\n";

// 2. Create Dummy Record
echo "Creating dummy health record...\n";
$sql = "INSERT INTO tbHealthRecord (patient_id, record_date, record_type, title, description, created_by_id) 
        VALUES (?, CURDATE(), 'diagnosis', 'Test Diagnosis', 'Patient has test symptoms.', ?)";
$stmt = $pdo->prepare($sql);
$stmt->execute([$patientId, $userId]); // Created by self for test
$recId = $pdo->lastInsertId();
echo "Record created (ID: $recId)\n";

// 3. Verify Appointment List
$stmt = $pdo->prepare("SELECT * FROM tbAppointment WHERE id = ?");
$stmt->execute([$apptId]);
$appt = $stmt->fetch();

if ($appt) {
    echo "SUCCESS: Appointment verified.\n";
} else {
    echo "FAILURE: Appointment not found.\n";
    exit(1);
}

// 4. Verify Record List
$stmt = $pdo->prepare("SELECT * FROM tbHealthRecord WHERE id = ?");
$stmt->execute([$recId]);
$rec = $stmt->fetch();

if ($rec) {
    echo "SUCCESS: Record verified.\n";
} else {
    echo "FAILURE: Record not found.\n";
    exit(1);
}
