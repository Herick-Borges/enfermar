<?php
require_once __DIR__ . '/conexao/conexao.php';

try {
    $pdo->exec("ALTER TABLE tbUser ADD COLUMN profile_picture VARCHAR(255) NULL");
    echo "Schema updated successfully.";
} catch (PDOException $e) {
    echo "Error updating schema: " . $e->getMessage();
}
