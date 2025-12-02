<?php
require_once __DIR__ . '/../config/config.php';

try {
    // First, connect without specifying a database to check if it exists
    $dsn_no_db = "mysql:host=" . DB_HOST . ";charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    
    $pdo = new PDO($dsn_no_db, DB_USER, DB_PASS, $options);

    // Check if database exists
    $stmt = $pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = '" . DB_NAME . "'");
    $exists = (bool) $stmt->fetchColumn();

    if (!$exists) {
        // Database doesn't exist, create it
        error_log("Database '" . DB_NAME . "' not found. Attempting to create...");
        
        $sqlFile = __DIR__ . '/../database/setup.sql';
        if (!file_exists($sqlFile)) {
            throw new Exception("Database setup file not found: $sqlFile");
        }

        $sqlContent = file_get_contents($sqlFile);
        
        // Remove comments to avoid issues with parsing
        $sqlContent = preg_replace('/--.*$/m', '', $sqlContent);
        $sqlContent = preg_replace('/\/\*.*?\*\//s', '', $sqlContent);

        // Split by semicolon
        $statements = explode(';', $sqlContent);

        foreach ($statements as $statement) {
            $statement = trim($statement);
            if (!empty($statement)) {
                try {
                    $pdo->exec($statement);
                } catch (PDOException $e) {
                    // Log error but continue if possible (or throw depending on severity)
                    // For now, we log and re-throw to stop if a table fails
                    error_log("SQL Execution Error: " . $e->getMessage() . " in statement: " . substr($statement, 0, 100) . "...");
                    throw $e; 
                }
            }
        }
        
        error_log("Database '" . DB_NAME . "' created and populated successfully.");
    }

    // Now connect to the specific database
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    
} catch (PDOException $e) {
    if (APP_ENV === 'development') {
        die("Connection failed: " . $e->getMessage());
    } else {
        error_log("Database connection failed: " . $e->getMessage());
        die("Unable to connect to database. Please try again later.");
    }
} catch (Exception $e) {
    if (APP_ENV === 'development') {
        die("Setup failed: " . $e->getMessage());
    } else {
        error_log("Database setup failed: " . $e->getMessage());
        die("System initialization failed. Please contact administrator.");
    }
}
