<?php
$pageTitle = "Novo Registro Médico";
require_once __DIR__ . '/../includes/header.php';
requireLogin('doctor');

$patientId = $_GET['patient_id'] ?? null;
if (!$patientId) {
    header('Location: patients.php');
    exit;
}

// Get doctor ID
$stmt = $pdo->prepare("SELECT id FROM tbDoctor WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$doctor = $stmt->fetch();

if (!$doctor || !checkPatientAccess($pdo, $doctor['id'], $patientId)) {
    header('Location: patients.php?error=unauthorized');
    exit;
}

// Fetch patient info
$stmt = $pdo->prepare("SELECT full_name FROM tbPatient WHERE id = ?");
$stmt->execute([$patientId]);
$patient = $stmt->fetch();

require_once __DIR__ . '/../includes/upload_helper.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();

        $type = $_POST['record_type'];
        $title = filter_input(INPUT_POST, 'title', FILTER_SANITIZE_SPECIAL_CHARS);
        $description = filter_input(INPUT_POST, 'description', FILTER_SANITIZE_SPECIAL_CHARS);
        $date = $_POST['record_date'];
        
        $sql = "INSERT INTO tbHealthRecord (patient_id, doctor_id, created_by_id, record_date, record_type, title, description) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        // Get doctor ID from user ID
        $docStmt = $pdo->prepare("SELECT id FROM tbDoctor WHERE user_id = ?");
        $docStmt->execute([$_SESSION['user_id']]);
        $doctor = $docStmt->fetch();
        $doctorId = $doctor['id'] ?? null;

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $patientId, 
            $doctorId, 
            $_SESSION['user_id'], 
            $date, 
            $type, 
            $title, 
            $description
        ]);
        
        $recordId = $pdo->lastInsertId();

        // Handle File Upload
        if (isset($_FILES['document']) && $_FILES['document']['error'] === UPLOAD_ERR_OK) {
            uploadFile($_FILES['document'], $patientId, 'report', $recordId);
        }

        $pdo->commit();
        header("Location: patient_details.php?id=$patientId&msg=created");
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Erro ao criar registro: " . $e->getMessage();
    }
}
?>

<main>
    <div class="container">
        <div class="page-header">
            <h1>Novo Registro: <?php echo htmlspecialchars($patient['full_name']); ?></h1>
            <a href="patients.php" class="btn btn-secondary">Voltar</a>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" class="record-form" enctype="multipart/form-data">
            <div class="card">
                <div class="form-row">
                    <div class="form-group">
                        <label>Data</label>
                        <input type="date" name="record_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Tipo de Registro</label>
                        <select name="record_type" class="form-control" required>
                            <option value="diagnosis">Diagnóstico</option>
                            <option value="treatment">Tratamento</option>
                            <option value="prescription">Prescrição</option>
                            <option value="exam_result">Resultado de Exame</option>
                            <option value="note">Anotação Geral</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Título</label>
                    <input type="text" name="title" class="form-control" placeholder="Ex: Consulta de Rotina" required>
                </div>

                <div class="form-group">
                    <label>Descrição Detalhada</label>
                    <textarea name="description" class="form-control" rows="10" required></textarea>
                </div>

                <div class="form-group">
                    <label>Anexar Documento (Opcional)</label>
                    <input type="file" name="document" class="form-control">
                    <small>PDF, JPG ou PNG. Máx 5MB.</small>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-large">Salvar Registro</button>
                </div>
            </div>
        </form>
    </div>
</main>

<style>
    .record-form { max-width: 800px; margin: 0 auto; }
    .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
