<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../conexao/conexao.php';

/**
 * Initialize secure session
 */
function initSession() {
    if (session_status() === PHP_SESSION_NONE) {
        // Set secure session parameters
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_only_cookies', 1);
        
        if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
            ini_set('session.cookie_secure', 1);
        }
        
        session_start();
        
        // Regenerate session ID periodically to prevent fixation
        if (!isset($_SESSION['last_regeneration'])) {
            session_regenerate_id(true);
            $_SESSION['last_regeneration'] = time();
        } elseif (time() - $_SESSION['last_regeneration'] > 300) { // 5 minutes
            session_regenerate_id(true);
            $_SESSION['last_regeneration'] = time();
        }
    }
}

/**
 * Check if user is logged in
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current user role
 * @return string|null
 */
function getCurrentRole() {
    return $_SESSION['user_role'] ?? null;
}

/**
 * Require user to be logged in, optionally with a specific role
 * @param string|array|null $allowedRoles Single role or array of allowed roles
 */
function requireLogin($allowedRoles = null) {
    if (!isLoggedIn()) {
        header('Location: ' . APP_URL . '/login.php');
        exit;
    }
    
    if ($allowedRoles !== null) {
        $currentRole = getCurrentRole();
        $roles = is_array($allowedRoles) ? $allowedRoles : [$allowedRoles];
        
        if (!in_array($currentRole, $roles)) {
            // User logged in but unauthorized for this page
            header('Location: ' . APP_URL . '/index.php?error=unauthorized');
            exit;
        }
    }
}

/**
 * Authenticate user
 * @param PDO $pdo Database connection
 * @param string $email User email
 * @param string $password User password
 * @return array|false User data if successful, false otherwise
 */
function authenticateUser($pdo, $email, $password) {
    try {
        $stmt = $pdo->prepare("SELECT id, username, password_hash, role, status, failed_login_attempts, locked_until, two_factor_enabled FROM tbUser WHERE email = :email");
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        $user = $stmt->fetch();
        
        if (!$user) {
            return false;
        }
        
        // Check if account is locked
        if ($user['status'] === 'locked') {
            if (strtotime($user['locked_until']) > time()) {
                return ['error' => 'Account locked. Try again later.'];
            } else {
                // Unlock account
                $stmt = $pdo->prepare("UPDATE tbUser SET status = 'active', failed_login_attempts = 0, locked_until = NULL WHERE id = :id");
                $stmt->execute([':id' => $user['id']]);
            }
        }
        
        if (password_verify($password, $user['password_hash'])) {
            // Login success
            // Reset failed attempts
            $stmt = $pdo->prepare("UPDATE tbUser SET failed_login_attempts = 0, last_login = NOW() WHERE id = :id");
            $stmt->execute([':id' => $user['id']]);
            
            return $user;
        } else {
            // Login failed
            $attempts = $user['failed_login_attempts'] + 1;
            $status = 'active';
            $lockedUntil = null;
            
            if ($attempts >= 3) {
                $status = 'locked';
                $lockedUntil = date('Y-m-d H:i:s', time() + (15 * 60)); // Lock for 15 minutes
            }
            
            $stmt = $pdo->prepare("UPDATE tbUser SET failed_login_attempts = :attempts, status = :status, locked_until = :locked WHERE id = :id");
            $stmt->execute([
                ':attempts' => $attempts,
                ':status' => $status,
                ':locked' => $lockedUntil,
                ':id' => $user['id']
            ]);
            
            return false;
        }
        
    } catch (PDOException $e) {
        error_log("Auth error: " . $e->getMessage());
        return false;
    }
}

/**
 * Log out user
 */
function logout() {
    $_SESSION = [];
    
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    session_destroy();
}
/**
 * Check if doctor has access to patient
 * @param PDO $pdo Database connection
 * @param int $doctorId Doctor's ID
 * @param int $patientId Patient's ID
 * @return bool
 */
function checkPatientAccess($pdo, $doctorId, $patientId) {
    $stmt = $pdo->prepare("SELECT 1 FROM tbAuthorizedAccess WHERE doctor_id = ? AND patient_id = ? AND is_active = 1");
    $stmt->execute([$doctorId, $patientId]);
    return (bool) $stmt->fetch();
}
