<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/conexao/conexao.php';

initSession();

if (!isLoggedIn()) {
    die("Acesso negado.");
}

$docId = $_GET['id'] ?? null;
if (!$docId) die("Documento não especificado.");

$stmt = $pdo->prepare("SELECT * FROM tbMedicalDocument WHERE id = ?");
$stmt->execute([$docId]);
$doc = $stmt->fetch();

if (!$doc) die("Documento não encontrado.");

// Access Control (Basic: User must be owner or a doctor)
// In a real app, check tbAuthorizedAccess for doctors
$canAccess = false;
if ($_SESSION['user_role'] === 'patient') {
    // Check if patient owns the document
    $stmt = $pdo->prepare("SELECT id FROM tbPatient WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $patient = $stmt->fetch();
    if ($patient && $patient['id'] == $doc['patient_id']) {
        $canAccess = true;
    }
} elseif ($_SESSION['user_role'] === 'doctor' || $_SESSION['user_role'] === 'administrator') {
    $canAccess = true; // Doctors/Admins can view all for now (refine later)
}

if (!$canAccess) die("Acesso não autorizado.");

// Serve file
if (file_exists($doc['file_path'])) {
    $content = file_get_contents($doc['file_path']);
    
    // Check if encrypted (key contains ':')
    if (strpos($doc['encryption_key'], ':') !== false) {
        list($hexKey, $hexIv) = explode(':', $doc['encryption_key']);
        $key = hex2bin($hexKey);
        $iv = hex2bin($hexIv);
        
        $decryptedContent = openssl_decrypt($content, 'aes-256-cbc', $key, 0, $iv);
        
        if ($decryptedContent === false) {
            die("Erro na descriptografia do arquivo.");
        }
        $content = $decryptedContent;
    }
    
    header('Content-Type: ' . $doc['mime_type']);
    header('Content-Disposition: attachment; filename="' . $doc['original_filename'] . '"');
    header('Content-Length: ' . strlen($content));
    echo $content;
    exit;
} else {
    die("Arquivo físico não encontrado.");
}
