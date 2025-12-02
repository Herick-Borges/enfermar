<?php
define('APP_ENV_OVERRIDE', 'development');
require_once __DIR__ . '/conexao/conexao.php';

echo "Testing Doctor Appointments...\n";

// 1. Get Test Doctor and Patient
// Assuming they exist from previous tests (ID 1 for doctor, ID 1 for patient)
// We need to fetch their actual IDs from tables, not User IDs
$stmt = $pdo->query("SELECT id FROM tbDoctor LIMIT 1");
$doctorId = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT id FROM tbPatient LIMIT 1");
$patientId = $stmt->fetchColumn();

if (!$doctorId || !$patientId) {
    die("Doctor or Patient not found. Run previous verification scripts.\n");
}

// 2. Create Appointment
echo "Creating appointment for Doctor ID $doctorId and Patient ID $patientId...\n";
$sql = "INSERT INTO tbAppointment (patient_id, doctor_id, appointment_date, appointment_time, healthcare_provider, appointment_type, status) 
        VALUES (?, ?, CURDATE(), '10:00:00', 'Clinic', 'consultation', 'scheduled')";
$stmt = $pdo->prepare($sql);
$stmt->execute([$patientId, $doctorId]);
$apptId = $pdo->lastInsertId();
echo "Appointment created (ID: $apptId)\n";

// 3. Verify Doctor Can See It
$stmt = $pdo->prepare("SELECT * FROM tbAppointment WHERE id = ? AND doctor_id = ?");
$stmt->execute([$apptId, $doctorId]);
$appt = $stmt->fetch();

if ($appt) {
    echo "SUCCESS: Doctor can see appointment.\n";
} else {
    echo "FAILURE: Appointment not visible to doctor.\n";
    exit(1);
}

// 4. Simulate Status Update (Complete)
echo "Updating status to 'completed'...\n";
$stmt = $pdo->prepare("UPDATE tbAppointment SET status = 'completed' WHERE id = ?");
$stmt->execute([$apptId]);

$stmt = $pdo->prepare("SELECT status FROM tbAppointment WHERE id = ?");
$stmt->execute([$apptId]);
$status = $stmt->fetchColumn();

if ($status === 'completed') {
    echo "SUCCESS: Status updated.\n";
} else {
    echo "FAILURE: Status update failed.\n";
    exit(1);
}
