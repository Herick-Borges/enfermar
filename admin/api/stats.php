<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../conexao/conexao.php';

initSession();
requireLogin('administrator');

header('Content-Type: application/json');

try {
    // 1. Appointments per Day (Last 7 days)
    $stmt = $pdo->query("
        SELECT DATE(appointment_date) as date, COUNT(*) as count 
        FROM tbAppointment 
        WHERE appointment_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        GROUP BY DATE(appointment_date) 
        ORDER BY date ASC
    ");
    $appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 2. Patient Demographics (Gender)
    $stmt = $pdo->query("SELECT gender, COUNT(*) as count FROM tbPatient GROUP BY gender");
    $demographics = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 3. System Stats
    $stats = [
        'patients' => $pdo->query("SELECT COUNT(*) FROM tbPatient")->fetchColumn(),
        'doctors' => $pdo->query("SELECT COUNT(*) FROM tbDoctor")->fetchColumn(),
        'appointments' => $pdo->query("SELECT COUNT(*) FROM tbAppointment")->fetchColumn()
    ];

    echo json_encode([
        'appointments' => $appointments,
        'demographics' => $demographics,
        'stats' => $stats
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
