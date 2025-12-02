<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/conexao/conexao.php';

$output = "--- USERS REPORT ---\n";
try {
    $stmt = $pdo->query("SELECT id, username, email, role FROM tbUser ORDER BY id");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($users as $u) {
        $output .= "User ID: {$u['id']} | Role: {$u['role']} | Email: {$u['email']}\n";
        
        // Check tbPatient
        $stmt = $pdo->prepare("SELECT id FROM tbPatient WHERE user_id = ?");
        $stmt->execute([$u['id']]);
        $pat = $stmt->fetch();
        if ($pat) $output .= "   [X] Present in tbPatient (ID: {$pat['id']})\n";
        else $output .= "   [ ] Not in tbPatient\n";
        
        // Check tbDoctor
        $stmt = $pdo->prepare("SELECT id FROM tbDoctor WHERE user_id = ?");
        $stmt->execute([$u['id']]);
        $doc = $stmt->fetch();
        if ($doc) $output .= "   [X] Present in tbDoctor (ID: {$doc['id']})\n";
        else $output .= "   [ ] Not in tbDoctor\n";
        
        $output .= "--------------------------------------------------\n";
    }
} catch (PDOException $e) {
    $output .= "Error: " . $e->getMessage();
}

file_put_contents(__DIR__ . '/debug_output.txt', $output);
echo "Done.";
?>
