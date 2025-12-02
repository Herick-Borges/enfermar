<?php
function uploadFile($file, $patientId, $type, $recordId = null) {
    global $pdo;
    
    $uploadDir = __DIR__ . '/../uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Validate file
    $allowedTypes = ['application/pdf', 'image/jpeg', 'image/png'];
    if (!in_array($file['type'], $allowedTypes)) {
        throw new Exception("Tipo de arquivo não permitido. Apenas PDF, JPG e PNG.");
    }
    
    if ($file['size'] > 5 * 1024 * 1024) { // 5MB
        throw new Exception("Arquivo muito grande. Máximo 5MB.");
    }
    
    // Generate secure filename
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $storedFilename = uniqid('doc_', true) . '.' . $ext;
    $targetPath = $uploadDir . $storedFilename;
    
    // Read file content
    $content = file_get_contents($file['tmp_name']);
    
    // Generate encryption key and IV
    $key = random_bytes(32); // 256-bit key
    $iv = random_bytes(16); // AES-128-CBC IV
    
    // Encrypt content
    $encryptedContent = openssl_encrypt($content, 'aes-256-cbc', $key, 0, $iv);
    
    if ($encryptedContent === false) {
        throw new Exception("Falha na criptografia do arquivo.");
    }
    
    // Save encrypted content
    if (file_put_contents($targetPath, $encryptedContent) === false) {
        throw new Exception("Falha ao salvar arquivo criptografado.");
    }
    
    // Store key and IV (hex encoded)
    // Format: hex(key) . ':' . hex(iv)
    $storedKey = bin2hex($key) . ':' . bin2hex($iv);
    
    // Insert into DB
    try {
        $stmt = $pdo->prepare("INSERT INTO tbMedicalDocument 
            (health_record_id, patient_id, document_type, original_filename, stored_filename, file_path, file_size, mime_type, encryption_key, uploaded_by_id) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
        $stmt->execute([
            $recordId,
            $patientId,
            $type,
            $file['name'],
            $storedFilename,
            $targetPath,
            $file['size'],
            $file['type'],
            $storedKey,
            $_SESSION['user_id']
        ]);
        
        return true;
    } catch (PDOException $e) {
        unlink($targetPath); // Delete file if DB insert fails
        throw new Exception("Erro ao salvar no banco: " . $e->getMessage());
    }
}
