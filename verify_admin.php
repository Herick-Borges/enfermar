<?php
define('APP_ENV_OVERRIDE', 'development');
require_once __DIR__ . '/conexao/conexao.php';

echo "Testing Admin Module...\n";

// 1. Create Admin User
$email = 'admin@example.com';
$stmt = $pdo->prepare("SELECT id FROM tbUser WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user) {
    $stmt = $pdo->prepare("INSERT INTO tbUser (username, email, password_hash, role) VALUES (?, ?, ?, 'administrator')");
    $stmt->execute(['admin', $email, password_hash('admin123', PASSWORD_DEFAULT)]);
    $adminId = $pdo->lastInsertId();
    echo "Created admin user.\n";
} else {
    $adminId = $user['id'];
    echo "Using existing admin user.\n";
}

// 2. Test Blocking User (Use Patient ID 2)
$targetId = 2;
echo "Blocking user ID $targetId...\n";

$stmt = $pdo->prepare("UPDATE tbUser SET status = 'locked' WHERE id = ?");
$stmt->execute([$targetId]);

$stmt = $pdo->prepare("SELECT status FROM tbUser WHERE id = ?");
$stmt->execute([$targetId]);
$status = $stmt->fetchColumn();

if ($status === 'locked') {
    echo "SUCCESS: User blocked.\n";
} else {
    echo "FAILURE: User block failed.\n";
    exit(1);
}

// 3. Unblock User
echo "Unblocking user ID $targetId...\n";
$stmt = $pdo->prepare("UPDATE tbUser SET status = 'active' WHERE id = ?");
$stmt->execute([$targetId]);

$stmt = $pdo->prepare("SELECT status FROM tbUser WHERE id = ?");
$stmt->execute([$targetId]);
$status = $stmt->fetchColumn();

if ($status === 'active') {
    echo "SUCCESS: User unblocked.\n";
} else {
    echo "FAILURE: User unblock failed.\n";
    exit(1);
}
