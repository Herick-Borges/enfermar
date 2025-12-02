<?php
// Force development environment for detailed errors
define('APP_ENV_OVERRIDE', 'development');

require_once __DIR__ . '/conexao/conexao.php';

echo "Connection successful!\n";

// Check if tables exist
$tables = ['tbUser', 'tbPatient', 'tbDoctor', 'tbAdministrator'];
$missing = [];

foreach ($tables as $table) {
    try {
        $pdo->query("SELECT 1 FROM $table LIMIT 1");
        echo "Table '$table' exists.\n";
    } catch (PDOException $e) {
        $missing[] = $table;
        echo "Table '$table' MISSING.\n";
    }
}

if (empty($missing)) {
    echo "All core tables verified.\n";
} else {
    echo "Some tables are missing: " . implode(', ', $missing) . "\n";
    exit(1);
}
