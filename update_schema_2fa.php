<?php
require_once __DIR__ . '/conexao/conexao.php';

try {
    $pdo->exec("ALTER TABLE tbUser ADD COLUMN two_factor_secret VARCHAR(255) NULL");
    $pdo->exec("ALTER TABLE tbUser ADD COLUMN two_factor_enabled TINYINT(1) DEFAULT 0");
    echo "Schema updated successfully.";
} catch (PDOException $e) {
    echo "Error updating schema: " . $e->getMessage();
}
