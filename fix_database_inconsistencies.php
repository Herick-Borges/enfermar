<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/conexao/conexao.php';

echo "--- STARTING DATABASE CLEANUP ---\n";

try {
    $pdo->beginTransaction();

    // 1. Find users who are in BOTH tbDoctor and tbPatient
    // We assume if they are in tbDoctor, they should be doctors.
    $stmt = $pdo->query("
        SELECT u.id, u.email 
        FROM tbUser u
        JOIN tbDoctor d ON u.id = d.user_id
        JOIN tbPatient p ON u.id = p.user_id
    ");
    $conflicts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($conflicts) > 0) {
        echo "Found " . count($conflicts) . " users in BOTH tables. Fixing...\n";
        foreach ($conflicts as $c) {
            echo " - Fixing User ID {$c['id']} ({$c['email']})... ";
            
            // Remove from tbPatient
            $del = $pdo->prepare("DELETE FROM tbPatient WHERE user_id = ?");
            $del->execute([$c['id']]);
            
            // Ensure role is 'doctor'
            $upd = $pdo->prepare("UPDATE tbUser SET role = 'doctor' WHERE id = ?");
            $upd->execute([$c['id']]);
            
            echo "Done.\n";
        }
    } else {
        echo "No users found in both tables.\n";
    }

    // 2. Find users in tbDoctor who have role 'patient'
    $stmt = $pdo->query("
        SELECT u.id, u.email, u.role
        FROM tbUser u
        JOIN tbDoctor d ON u.id = d.user_id
        WHERE u.role != 'doctor'
    ");
    $wrongRoleDocs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($wrongRoleDocs) > 0) {
        echo "Found " . count($wrongRoleDocs) . " doctors with wrong role. Fixing...\n";
        foreach ($wrongRoleDocs as $d) {
            echo " - Fixing User ID {$d['id']} ({$d['email']}) from '{$d['role']}' to 'doctor'... ";
            $upd = $pdo->prepare("UPDATE tbUser SET role = 'doctor' WHERE id = ?");
            $upd->execute([$d['id']]);
            echo "Done.\n";
        }
    } else {
        echo "No doctors with wrong role found.\n";
    }

    // 3. Find users in tbPatient who have role 'doctor' (and are NOT in tbDoctor)
    $stmt = $pdo->query("
        SELECT u.id, u.email, u.role
        FROM tbUser u
        JOIN tbPatient p ON u.id = p.user_id
        LEFT JOIN tbDoctor d ON u.id = d.user_id
        WHERE u.role != 'patient' AND d.id IS NULL
    ");
    $wrongRolePats = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($wrongRolePats) > 0) {
        echo "Found " . count($wrongRolePats) . " patients with wrong role. Fixing...\n";
        foreach ($wrongRolePats as $p) {
            echo " - Fixing User ID {$p['id']} ({$p['email']}) from '{$p['role']}' to 'patient'... ";
            $upd = $pdo->prepare("UPDATE tbUser SET role = 'patient' WHERE id = ?");
            $upd->execute([$p['id']]);
            echo "Done.\n";
        }
    } else {
        echo "No patients with wrong role found.\n";
    }

    $pdo->commit();
    echo "--- CLEANUP COMPLETE ---\n";

} catch (Exception $e) {
    $pdo->rollBack();
    echo "ERROR: " . $e->getMessage() . "\n";
}
?>
