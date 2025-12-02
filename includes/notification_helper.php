<?php
/**
 * Notification Helper Functions
 * Specific notification creators for access requests, prescriptions, etc.
 * Base functions are in system_helper.php
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../conexao/conexao.php';
require_once __DIR__ . '/system_helper.php';

/**
 * Create access request notification
 * @param PDO $pdo Database connection
 * @param int $patientUserId Patient's user ID
 * @param int $doctorId Doctor's ID
 * @param string $doctorName Doctor's name
 * @param string $specialty Doctor's specialty
 * @return bool Success
 */
function notifyAccessRequest($pdo, $patientUserId, $doctorId, $doctorName, $specialty) {
    $title = "Nova Solicitação de Acesso";
    $message = "Dr(a). $doctorName ($specialty) solicitou acesso ao seu prontuário médico.";
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO tbNotification 
            (user_id, notification_type, title, message, priority, status, scheduled_for, delivery_method, metadata)
            VALUES (?, 'access_request', ?, ?, 'high', 'pending', NOW(), 'in_app', ?)
        ");
        
        $metadata = json_encode(['doctor_id' => $doctorId, 'action_url' => '/patient/access_requests.php']);
        
        return $stmt->execute([$patientUserId, $title, $message, $metadata]);
    } catch (PDOException $e) {
        error_log("Error creating access request notification: " . $e->getMessage());
        return false;
    }
}

/**
 * Create access approved notification
 * @param PDO $pdo Database connection
 * @param int $doctorUserId Doctor's user ID
 * @param string $patientName Patient's name
 * @return bool Success
 */
function notifyAccessApproved($pdo, $doctorUserId, $patientName) {
    $title = "Acesso Aprovado";
    $message = "$patientName aprovou sua solicitação de acesso ao prontuário.";
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO tbNotification 
            (user_id, notification_type, title, message, priority, status, scheduled_for, delivery_method, metadata)
            VALUES (?, 'access_approved', ?, ?, 'normal', 'pending', NOW(), 'in_app', ?)
        ");
        
        $metadata = json_encode(['action_url' => '/doctor/patients.php']);
        
        return $stmt->execute([$doctorUserId, $title, $message, $metadata]);
    } catch (PDOException $e) {
        error_log("Error creating access approved notification: " . $e->getMessage());
        return false;
    }
}

/**
 * Create access denied notification
 * @param PDO $pdo Database connection
 * @param int $doctorUserId Doctor's user ID
 * @param string $patientName Patient's name
 * @return bool Success
 */
function notifyAccessDenied($pdo, $doctorUserId, $patientName) {
    $title = "Acesso Negado";
    $message = "$patientName negou sua solicitação de acesso ao prontuário.";
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO tbNotification 
            (user_id, notification_type, title, message, priority, status, scheduled_for, delivery_method, metadata)
            VALUES (?, 'access_denied', ?, ?, 'normal', 'pending', NOW(), 'in_app', ?)
        ");
        
        $metadata = json_encode(['action_url' => '/doctor/patients.php']);
        
        return $stmt->execute([$doctorUserId, $title, $message, $metadata]);
    } catch (PDOException $e) {
        error_log("Error creating access denied notification: " . $e->getMessage());
        return false;
    }
}

/**
 * Create new prescription notification
 * @param PDO $pdo Database connection
 * @param int $patientUserId Patient's user ID
 * @param string $doctorName Doctor's name
 * @param int $recordId Health record ID
 * @return bool Success
 */
function notifyNewPrescription($pdo, $patientUserId, $doctorName, $recordId) {
    $title = "Nova Prescrição Médica";
    $message = "Dr(a). $doctorName criou uma nova prescrição para você.";
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO tbNotification 
            (user_id, notification_type, title, message, priority, status, scheduled_for, delivery_method, metadata)
            VALUES (?, 'new_prescription', ?, ?, 'high', 'pending', NOW(), 'in_app', ?)
        ");
        
        $metadata = json_encode(['record_id' => $recordId, 'action_url' => '/patient/records.php']);
        
        return $stmt->execute([$patientUserId, $title, $message, $metadata]);
    } catch (PDOException $e) {
        error_log("Error creating prescription notification: " . $e->getMessage());
        return false;
    }
}

/**
 * Create shared record notification
 * @param PDO $pdo Database connection
 * @param int $patientUserId Patient's user ID
 * @param string $doctorName Doctor's name
 * @param string $recordTitle Record title
 * @param int $recordId Health record ID
 * @return bool Success
 */
function notifyRecordShared($pdo, $patientUserId, $doctorName, $recordTitle, $recordId) {
    $title = "Novo Registro Médico";
    $message = "Dr(a). $doctorName compartilhou um registro: $recordTitle";
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO tbNotification 
            (user_id, notification_type, title, message, priority, status, scheduled_for, delivery_method, metadata)
            VALUES (?, 'record_shared', ?, ?, 'normal', 'pending', NOW(), 'in_app', ?)
        ");
        
        $metadata = json_encode(['record_id' => $recordId, 'action_url' => '/patient/records.php']);
        
        return $stmt->execute([$patientUserId, $title, $message, $metadata]);
    } catch (PDOException $e) {
        error_log("Error creating record shared notification: " . $e->getMessage());
        return false;
    }
}

