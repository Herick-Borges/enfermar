<?php
define('APP_ENV_OVERRIDE', 'development');
require_once __DIR__ . '/conexao/conexao.php';

echo "Testing Medication Logic...\n";

// Get test user (ID 2 from previous test)
$userId = 2; // Assuming ID 2 exists from verify_patient.php
$stmt = $pdo->prepare("SELECT id FROM tbPatient WHERE user_id = ?");
$stmt->execute([$userId]);
$patient = $stmt->fetch();

if (!$patient) {
    die("Test patient not found. Run verify_patient.php first.\n");
}

$patientId = $patient['id'];

// 1. Add Medication
echo "Adding medication...\n";
$name = "Test Med " . time();
$dosage = "500mg";
$frequency = 2;
$times = json_encode(["08:00", "20:00"]);
$startDate = date('Y-m-d');

$sql = "INSERT INTO tbMedication (patient_id, medication_name, dosage, frequency, schedule_times, start_date, status) 
        VALUES (?, ?, ?, ?, ?, ?, 'active')";
$stmt = $pdo->prepare($sql);
$stmt->execute([$patientId, $name, $dosage, $frequency, $times, $startDate]);
$medId = $pdo->lastInsertId();

echo "Medication added (ID: $medId)\n";

// 2. Log Medication Intake
echo "Logging intake...\n";
$stmt = $pdo->prepare("INSERT INTO tbMedicationLog (medication_id, scheduled_time, taken_time, status) VALUES (?, NOW(), NOW(), 'taken')");
$stmt->execute([$medId]);
$logId = $pdo->lastInsertId();

echo "Intake logged (ID: $logId)\n";

// 3. Verify List
$stmt = $pdo->prepare("SELECT * FROM tbMedication WHERE id = ?");
$stmt->execute([$medId]);
$med = $stmt->fetch();

if ($med && $med['medication_name'] === $name) {
    echo "SUCCESS: Medication verified.\n";
} else {
    echo "FAILURE: Medication not found.\n";
    exit(1);
}
