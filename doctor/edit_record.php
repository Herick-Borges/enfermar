<?php
$pageTitle = "Editar Registro Médico";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/notification_helper.php';
requireLogin('doctor');

$recordId = $_GET['id'] ?? null;

if (!$recordId) {
    header('Location: patients_approved.php');
    exit;
}

// Get doctor info
$stmt = $pdo->prepare("SELECT id FROM tbDoctor WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$doctor = $stmt->fetch();

// Get record and verify permissions
$stmt = $pdo->prepare("
    SELECT hr.*, p.full_name as patient_name, p.id as patient_id, p.user_id as patient_user_id
    FROM tbHealthRecord hr
    JOIN tbPatient p ON hr.patient_id = p.id
    WHERE hr.id = ? AND hr.doctor_id = ?
");
$stmt->execute([$recordId, $doctor['id']]);
$record = $stmt->fetch();

if (!$record) {
    die("Erro: Registro não encontrado ou você não tem permissão para editá-lo.");
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $recordType = $_POST['record_type'];
    $isShared = isset($_POST['is_shared']) ? 1 : 0;
    
    try {
        $stmt = $pdo->prepare("
            UPDATE tbHealthRecord 
            SET title = ?, description = ?, record_type = ?, is_shared = ?
            WHERE id = ?
        ");
        $stmt->execute([$title, $description, $recordType, $isShared, $recordId]);
        
        // Notify patient if shared
        if ($isShared && !$record['is_shared']) {
            notifyRecordShared($pdo, $record['patient_user_id'], $_SESSION['user_name'], $title, $recordId);
        }
        
        $success = "Registro atualizado com sucesso!";
        
        // Reload record
        $stmt = $pdo->prepare("SELECT * FROM tbHealthRecord WHERE id = ?");
        $stmt->execute([$recordId]);
        $record = $stmt->fetch();
        
    } catch (PDOException $e) {
        $error = "Erro ao atualizar registro: " . $e->getMessage();
    }
}
?>

<main>
    <div class="container">
        <div class="page-header">
            <h1>Editar Registro Médico</h1>
            <a href="patient_details.php?id=<?php echo $record['patient_id']; ?>" class="btn btn-secondary">Voltar ao Prontuário</a>
        </div>
        
        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-body">
                <div class="patient-info mb-4">
                    <strong>Paciente:</strong> <?php echo htmlspecialchars($record['patient_name']); ?>
                </div>
                
                <form method="POST">
                    <div class="form-group">
                        <label>Tipo de Registro *</label>
                        <select name="record_type" class="form-control" required>
                            <option value="diagnosis" <?php echo $record['record_type'] == 'diagnosis' ? 'selected' : ''; ?>>Diagnóstico</option>
                            <option value="treatment" <?php echo $record['record_type'] == 'treatment' ? 'selected' : ''; ?>>Tratamento</option>
                            <option value="prescription" <?php echo $record['record_type'] == 'prescription' ? 'selected' : ''; ?>>Prescrição</option>
                            <option value="note" <?php echo $record['record_type'] == 'note' ? 'selected' : ''; ?>>Nota Clínica</option>
                            <option value="exam_result" <?php echo $record['record_type'] == 'exam_result' ? 'selected' : ''; ?>>Resultado de Exame</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Título *</label>
                        <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($record['title']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Descrição *</label>
                        <textarea name="description" class="form-control" rows="10" required><?php echo htmlspecialchars($record['description']); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="is_shared" value="1" <?php echo $record['is_shared'] ? 'checked' : ''; ?>>
                            Compartilhar com paciente
                        </label>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Salvar Alterações</button>
                        <a href="patient_details.php?id=<?php echo $record['patient_id']; ?>" class="btn btn-outline-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>

<style>
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
    }
    
    .patient-info {
        background: #e7f3ff;
        padding: 15px;
        border-radius: 8px;
        border-left: 4px solid #0d6efd;
    }
    
    .form-group {
        margin-bottom: 20px;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 5px;
        font-weight: 600;
    }
    
    .checkbox-label {
        font-weight: normal !important;
        cursor: pointer;
    }
    
    .checkbox-label input {
        margin-right: 8px;
    }
    
    .form-actions {
        display: flex;
        gap: 10px;
        margin-top: 30px;
    }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
