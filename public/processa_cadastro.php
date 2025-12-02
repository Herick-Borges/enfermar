<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../conexao/conexao.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: cadastro.php');
    exit;
}

// Basic sanitization
$role = filter_input(INPUT_POST, 'role', FILTER_SANITIZE_STRING);
$fullName = filter_input(INPUT_POST, 'full_name', FILTER_SANITIZE_STRING);
$email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
$password = $_POST['password']; // Don't sanitize password, but hash it
$phone = filter_input(INPUT_POST, 'phone', FILTER_SANITIZE_STRING);
$lgpdConsent = isset($_POST['lgpd_consent']);

// Validation
$errors = [];

if (empty($fullName) || empty($email) || empty($password)) {
    $errors[] = "Preencha todos os campos obrigatórios.";
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "E-mail inválido.";
}

if (strlen($password) < 8) {
    $errors[] = "A senha deve ter pelo menos 8 caracteres.";
}

if (!$lgpdConsent) {
    $errors[] = "Você deve concordar com os termos para prosseguir.";
}

// Role specific validation
if ($role === 'patient') {
    $dob = $_POST['date_of_birth'];
    if (empty($dob)) {
        $errors[] = "Data de nascimento é obrigatória para pacientes.";
    }
} elseif ($role === 'doctor') {
    $license = $_POST['license_number'];
    if (empty($license)) {
        $errors[] = "CRM é obrigatório para médicos.";
    }
} else {
    $errors[] = "Tipo de usuário inválido.";
}

if (!empty($errors)) {
    $errorString = implode('<br>', $errors);
    header('Location: cadastro.php?error=' . urlencode($errorString));
    exit;
}

try {
    $pdo->beginTransaction();

    // Check if email exists
    $stmt = $pdo->prepare("SELECT id FROM tbUser WHERE email = :email");
    $stmt->execute([':email' => $email]);
    if ($stmt->fetch()) {
        throw new Exception("Este e-mail já está cadastrado.");
    }

    // Create User
    $passwordHash = password_hash($password, PASSWORD_ARGON2ID);
    $username = explode('@', $email)[0] . rand(100, 999); // Generate temp username

    $stmt = $pdo->prepare("INSERT INTO tbUser (username, email, password_hash, role, status) VALUES (:username, :email, :hash, :role, 'active')");
    $stmt->execute([
        ':username' => $username,
        ':email' => $email,
        ':hash' => $passwordHash,
        ':role' => $role
    ]);
    
    $userId = $pdo->lastInsertId();

    // Create Role Specific Record
    if ($role === 'patient') {
        $stmt = $pdo->prepare("INSERT INTO tbPatient (user_id, full_name, date_of_birth, gender, phone) VALUES (:uid, :name, :dob, :gender, :phone)");
        $stmt->execute([
            ':uid' => $userId,
            ':name' => $fullName,
            ':dob' => $_POST['date_of_birth'],
            ':gender' => $_POST['gender'],
            ':phone' => $phone
        ]);
    } elseif ($role === 'doctor') {
        $stmt = $pdo->prepare("INSERT INTO tbDoctor (user_id, full_name, license_number, specialty, phone) VALUES (:uid, :name, :license, :specialty, :phone)");
        $stmt->execute([
            ':uid' => $userId,
            ':name' => $fullName,
            ':license' => $_POST['license_number'],
            ':specialty' => $_POST['specialty'],
            ':phone' => $phone
        ]);
    }

    $pdo->commit();

    // Redirect to login with success message
    session_start();
    $_SESSION['flash_message'] = "Cadastro realizado com sucesso! Faça login para continuar.";
    $_SESSION['flash_type'] = "success";
    header('Location: ../login.php');
    exit;

} catch (Exception $e) {
    $pdo->rollBack();
    header('Location: cadastro.php?error=' . urlencode($e->getMessage()));
    exit;
}
