<?php
$pageTitle = "Solicitar Acesso ao Paciente";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/notification_helper.php';
requireLogin('doctor');

// Get patient_id from URL if provided
$preselectedPatientId = $_GET['patient_id'] ?? null;
$patient = null;

if ($preselectedPatientId) {
    $stmt = $pdo->prepare("SELECT p.*, u.email, u.id as user_id FROM tbPatient p JOIN tbUser u ON p.user_id = u.id WHERE p.id = ?");
    $stmt->execute([$preselectedPatientId]);
    $patient = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $patientId = $_POST['patient_id'] ?? null;
    
    if ($patientId) {
        // Get patient info
        $stmt = $pdo->prepare("SELECT p.*, u.email, u.id as user_id FROM tbPatient p JOIN tbUser u ON p.user_id = u.id WHERE p.id = ?");
        $stmt->execute([$patientId]);
        $patient = $stmt->fetch();
        
        if ($patient) {
            // Get Doctor info
            $stmt = $pdo->prepare("SELECT id, full_name, specialty FROM tbDoctor WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $doctor = $stmt->fetch();
            
            // Create pending access request
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO tbAuthorizedAccess (patient_id, doctor_id, access_level, is_active) 
                    VALUES (?, ?, 'write', 0)
                ");
                $stmt->execute([$patientId, $doctor['id']]);
                
                // Send notification to patient
                notifyAccessRequest(
                    $pdo, 
                    $patient['user_id'], 
                    $doctor['id'], 
                    $doctor['full_name'], 
                    $doctor['specialty'] ?? 'Não especificada'
                );
                
                $success = "Solicitação de acesso enviada para " . htmlspecialchars($patient['full_name']) . ". Aguarde a aprovação do paciente.";
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) { // Duplicate entry
                    $error = "Você já solicitou acesso a este paciente.";
                } else {
                    $error = "Erro ao enviar solicitação: " . $e->getMessage();
                }
            }
        } else {
            $error = "Paciente não encontrado.";
        }
    } else {
        $error = "Selecione um paciente.";
    }
}

// Get all patients for selection
try {
    $stmt = $pdo->query("SELECT p.id, p.full_name, u.email FROM tbPatient p JOIN tbUser u ON p.user_id = u.id ORDER BY p.full_name");
    $allPatients = $stmt->fetchAll();
} catch (PDOException $e) {
    $allPatients = [];
}
?>

<main class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <h2 class="mb-4">Solicitar Acesso ao Prontuário</h2>
                        
                        <?php if (isset($success)): ?>
                            <div class="alert alert-success">
                                <?php echo $success; ?>
                                <div class="mt-3">
                                    <a href="patients.php" class="btn btn-primary">Voltar para Lista de Pacientes</a>
                                </div>
                            </div>
                        <?php else: ?>
                            <?php if (isset($error)): ?>
                                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                            <?php endif; ?>
                            
                            <div class="alert alert-info">
                                <strong>ℹ️ Como funciona:</strong>
                                <ul class="mb-0 mt-2">
                                    <li>Você solicita acesso ao prontuário do paciente</li>
                                    <li>O paciente recebe uma notificação</li>
                                    <li>O paciente pode aprovar ou negar sua solicitação</li>
                                    <li>Você será notificado da decisão</li>
                                </ul>
                            </div>
                            
                            <form method="POST">
                                <div class="mb-3">
                                    <label class="form-label">Selecione o Paciente</label>
                                    <select name="patient_id" class="form-control" required <?php echo $patient ? 'disabled' : ''; ?>>
                                        <option value="">-- Selecione --</option>
                                        <?php foreach ($allPatients as $p): ?>
                                            <option value="<?php echo $p['id']; ?>" <?php echo ($patient && $patient['id'] == $p['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($p['full_name']); ?> (<?php echo htmlspecialchars($p['email']); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if ($patient): ?>
                                        <input type="hidden" name="patient_id" value="<?php echo $patient['id']; ?>">
                                    <?php endif; ?>
                                </div>
                                
                                <?php if ($patient): ?>
                                    <div class="patient-info">
                                        <h5>Informações do Paciente</h5>
                                        <p><strong>Nome:</strong> <?php echo htmlspecialchars($patient['full_name']); ?></p>
                                        <p><strong>Email:</strong> <?php echo htmlspecialchars($patient['email']); ?></p>
                                        <p><strong>Data de Nascimento:</strong> <?php echo date('d/m/Y', strtotime($patient['date_of_birth'])); ?></p>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-primary btn-lg">Enviar Solicitação</button>
                                    <a href="patients.php" class="btn btn-outline-secondary">Cancelar</a>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<style>
    .patient-info {
        background: #f8f9fa;
        padding: 15px;
        border-radius: 8px;
        margin-bottom: 20px;
    }
    
    .patient-info h5 {
        margin-bottom: 15px;
        color: #495057;
    }
    
    .patient-info p {
        margin-bottom: 8px;
    }
    
    .d-grid {
        display: grid;
    }
    
    .gap-2 {
        gap: 10px;
    }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
