<?php
$pageTitle = "Meus Documentos";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/upload_helper.php';
requireLogin('patient');

$userId = $_SESSION['user_id'];

// Fetch patient ID
$stmt = $pdo->prepare("SELECT id FROM tbPatient WHERE user_id = ?");
$stmt->execute([$userId]);
$patient = $stmt->fetch();
$patientId = $patient['id'];

// Handle Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['document'])) {
    try {
        uploadFile($_FILES['document'], $patientId, $_POST['type']);
        $success = "Documento enviado com sucesso!";
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Fetch Documents
$stmt = $pdo->prepare("SELECT * FROM tbMedicalDocument WHERE patient_id = ? ORDER BY uploaded_at DESC");
$stmt->execute([$patientId]);
$documents = $stmt->fetchAll();
?>

<main>
    <div class="container">
        <div class="page-header">
            <h1>Meus Documentos</h1>
        </div>

        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- Upload Form -->
        <div class="card" style="margin-bottom: 30px;">
            <h3>Enviar Novo Documento</h3>
            <form method="POST" enctype="multipart/form-data" style="display: flex; gap: 10px; align-items: flex-end;">
                <div class="form-group" style="flex: 1;">
                    <label>Arquivo (PDF, JPG, PNG)</label>
                    <input type="file" name="document" class="form-control" required>
                </div>
                <div class="form-group" style="width: 200px;">
                    <label>Tipo</label>
                    <select name="type" class="form-control">
                        <option value="exam">Exame</option>
                        <option value="report">Laudo</option>
                        <option value="image">Imagem</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Enviar</button>
            </form>
        </div>

        <!-- Document List -->
        <div class="document-grid">
            <?php foreach ($documents as $doc): ?>
                <div class="card doc-card">
                    <div class="doc-icon">📄</div>
                    <div class="doc-info">
                        <h4><?php echo htmlspecialchars($doc['original_filename']); ?></h4>
                        <p><?php echo date('d/m/Y H:i', strtotime($doc['uploaded_at'])); ?></p>
                        <span class="badge"><?php echo ucfirst($doc['document_type']); ?></span>
                    </div>
                    <a href="../download.php?id=<?php echo $doc['id']; ?>" class="btn btn-sm btn-outline" target="_blank">Baixar</a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</main>

<style>
    .document-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 20px; }
    .doc-card { display: flex; align-items: center; gap: 15px; }
    .doc-icon { font-size: 2rem; }
    .doc-info { flex: 1; overflow: hidden; }
    .doc-info h4 { margin: 0; font-size: 1rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .doc-info p { margin: 5px 0; font-size: 0.8rem; color: #666; }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
