<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/conexao/conexao.php';

// Helper to print results
function printResults($title, $results) {
    echo "\n=== $title ===\n";
    if (empty($results)) {
        echo "No results found.\n";
    } else {
        foreach ($results as $r) {
            $name = $r['full_name'] ?? 'N/A';
            $email = $r['email'] ?? 'N/A';
            $role = $r['role'] ?? 'N/A'; // We might need to add role to query to see it
            echo "- $name ($email)\n";
        }
    }
}

try {
    // 1. Simulate DOCTOR (ID 6) searching for PATIENTS
    echo "--- SIMULATION: Doctor (ID 6) searching for Patients ---\n";
    $doctorId = 2; // From debug output, User ID 6 is Doctor ID 2
    $userId = 6;
    
    $sql = "SELECT 
                p.*, 
                u.email,
                u.role
            FROM tbPatient p 
            JOIN tbUser u ON p.user_id = u.id 
            LEFT JOIN tbAuthorizedAccess a ON p.id = a.patient_id AND a.doctor_id = ?
            WHERE u.role = 'patient' 
            AND u.id != ?
            AND NOT EXISTS (SELECT 1 FROM tbDoctor d WHERE d.user_id = u.id)
            ORDER BY p.full_name ASC";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$doctorId, $userId]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    printResults("Doctor View Results", $results);

    // 2. Simulate PATIENT (ID 5) searching for DOCTORS
    echo "\n--- SIMULATION: Patient (ID 5) searching for Doctors ---\n";
    $patientId = 3; // From debug output, User ID 5 is Patient ID 3
    $userId = 5;
    
    $sql = "SELECT 
                d.full_name,
                u.email,
                u.role
            FROM tbDoctor d
            JOIN tbUser u ON d.user_id = u.id 
            LEFT JOIN tbAuthorizedAccess a ON ? IS NOT NULL AND a.patient_id = ? AND a.doctor_id = d.id
            WHERE u.role = 'doctor'
            AND u.id != ?
            AND NOT EXISTS (SELECT 1 FROM tbPatient p WHERE p.user_id = u.id)
            ORDER BY d.full_name ASC";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$patientId, $patientId, $userId]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    printResults("Patient View Results", $results);

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
