<?php
require_once __DIR__ . '/conexao/conexao.php';

try {
    $pdo->exec("ALTER TABLE tbUser ADD COLUMN reset_token VARCHAR(64) NULL UNIQUE AFTER locked_until");
    $pdo->exec("ALTER TABLE tbUser ADD COLUMN reset_expires DATETIME NULL AFTER reset_token");
    echo "Tabela tbUser atualizada com sucesso.";
} catch (PDOException $e) {
    echo "Erro (pode ser que as colunas já existam): " . $e->getMessage();
}
