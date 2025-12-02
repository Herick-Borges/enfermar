<?php
// Audit Logger
function logAccess($userId, $patientId, $action, $resourceType, $resourceId) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("INSERT INTO tbAccessLog (user_id, patient_id, action, resource_type, resource_id, ip_address) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $userId, 
            $patientId, 
            $action, 
            $resourceType, 
            $resourceId, 
            $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'
        ]);
    } catch (PDOException $e) {
        // Silently fail logging to not disrupt user flow, but log to file
        error_log("Audit Log Error: " . $e->getMessage());
    }
}

// Notification System
function createNotification($userId, $type, $title, $message, $scheduledFor = null) {
    global $pdo;
    try {
        $scheduledFor = $scheduledFor ?? date('Y-m-d H:i:s');
        $stmt = $pdo->prepare("INSERT INTO tbNotification (user_id, notification_type, title, message, scheduled_for, delivery_method) VALUES (?, ?, ?, ?, ?, 'in_app')");
        $stmt->execute([$userId, $type, $title, $message, $scheduledFor]);
    } catch (PDOException $e) {
        error_log("Notification Error: " . $e->getMessage());
    }
}

function getUnreadNotifications($userId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM tbNotification WHERE user_id = ? AND status = 'pending' AND scheduled_for <= NOW() ORDER BY scheduled_for DESC");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function markNotificationRead($id) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE tbNotification SET status = 'read', read_at = NOW() WHERE id = ?");
    $stmt->execute([$id]);
}
