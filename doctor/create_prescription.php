<?php
$pageTitle = "Nova Prescrição Médica";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/notification_helper.php';
requireLogin('doctor');

// Get doctor info
$stmt = $pdo->prepare("SELECT id, full_name FROM tbDoctor WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$doctor = $stmt->fetch();

if (!$doctor) {
    die("Erro: Médico não encontrado.");
}

// Get patient_id from URL
$patientId = $_GET['patient_id'] ?? null;
$patient = null;

if ($patientId) {
    // Verify access
    if (!checkPatientAccess($pdo, $doctor['id'], $patientId)) {
        die("Erro: Você não tem acesso a este paciente.");
    }
    
    // Get patient info
    $stmt = $pdo->prepare("SELECT p.*, u.id as user_id FROM tbPatient p JOIN tbUser u ON p.user_id = u.id WHERE p.id = ?");
    $stmt->execute([$patientId]);
    $patient = $stmt->fetch();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $patientId = $_POST['patient_id'];
    $diagnosis = $_POST['diagnosis'] ?? '';
    $observations = $_POST['observations'] ?? '';
    $medications = $_POST['medications'] ?? [];
    
    try {
        $pdo->beginTransaction();
        
        // Get patient info for notification
        $stmt = $pdo->prepare("SELECT p.*, u.id as user_id FROM tbPatient p JOIN tbUser u ON p.user_id = u.id WHERE p.id = ?");
        $stmt->execute([$patientId]);
        $patient = $stmt->fetch();
        
        // Create health record for prescription
        $stmt = $pdo->prepare("
            INSERT INTO tbHealthRecord 
            (patient_id, record_date, record_type, title, description, doctor_id, created_by_id, is_shared)
            VALUES (?, CURDATE(), 'prescription', ?, ?, ?, ?, 1)
        ");
        
        $title = "Prescrição Médica - " . date('d/m/Y');
        $description = "**Diagnóstico:** $diagnosis\n\n**Observações:** $observations\n\n**Medicamentos Prescritos:**\n";
        
        foreach ($medications as $med) {
            if (!empty($med['name'])) {
                $description .= "- {$med['name']} - {$med['dosage']} - {$med['frequency']}x ao dia\n";
            }
        }
        
        $stmt->execute([
            $patientId,
            $title,
            $description,
            $doctor['id'],
            $_SESSION['user_id']
        ]);
        
        $recordId = $pdo->lastInsertId();
        
        // Create medications
        foreach ($medications as $med) {
            if (!empty($med['name'])) {
                // Parse schedule times
                $frequency = (int)$med['frequency'];
                $scheduleTimes = [];
                
                // Generate default times based on frequency
                if ($frequency == 1) {
                    $scheduleTimes = ["08:00"];
                } elseif ($frequency == 2) {
                    $scheduleTimes = ["08:00", "20:00"];
                } elseif ($frequency == 3) {
                    $scheduleTimes = ["08:00", "14:00", "20:00"];
                } elseif ($frequency == 4) {
                    $scheduleTimes = ["08:00", "12:00", "16:00", "20:00"];
                } else {
                    // For other frequencies, distribute evenly
                    $interval = 24 / $frequency;
                    for ($i = 0; $i < $frequency; $i++) {
                        $hour = 8 + ($i * $interval);
                        $scheduleTimes[] = sprintf("%02d:00", $hour);
                    }
                }
                
                // Insert medication
                $stmt = $pdo->prepare("
                    INSERT INTO tbMedication 
                    (patient_id, medication_name, dosage, frequency, schedule_times, start_date, end_date, status, instructions, prescribed_by_doctor_id, prescription_record_id)
                    VALUES (?, ?, ?, ?, ?, ?, ?, 'active', ?, ?, ?)
                ");
                
                $stmt->execute([
                    $patientId,
                    $med['name'],
                    $med['dosage'],
                    $frequency,
                    json_encode($scheduleTimes),
                    $med['start_date'],
                    !empty($med['end_date']) ? $med['end_date'] : null,
                    $med['instructions'] ?? '',
                    $doctor['id'],
                    $recordId
                ]);
            }
        }
        
        // Send notification to patient
        notifyNewPrescription($pdo, $patient['user_id'], $doctor['full_name'], $recordId);
        
        $pdo->commit();
        
        $success = "Prescrição criada com sucesso! O paciente foi notificado.";
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Erro ao criar prescrição: " . $e->getMessage();
    }
}

// Get all approved patients for selection
$stmt = $pdo->prepare("
    SELECT p.id, p.full_name 
    FROM tbPatient p
    JOIN tbAuthorizedAccess a ON p.id = a.patient_id
    WHERE a.doctor_id = ? AND a.is_active = 1
    ORDER BY p.full_name
");
$stmt->execute([$doctor['id']]);
$approvedPatients = $stmt->fetchAll();
?>

<main>
    <div class="container">
        <div class="page-header">
            <h1>Nova Prescrição Médica</h1>
            <a href="patients_approved.php" class="btn btn-secondary">Voltar</a>
        </div>
        
        <?php if (isset($success)): ?>
            <div class="alert alert-success">
                <?php echo $success; ?>
                <div class="mt-3">
                    <a href="patient_details.php?id=<?php echo $patientId; ?>" class="btn btn-primary">Ver Prontuário do Paciente</a>
                    <a href="create_prescription.php" class="btn btn-secondary">Nova Prescrição</a>
                </div>
            </div>
        <?php else: ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <form method="POST" id="prescriptionForm">
                <div class="card mb-4">
                    <div class="card-body">
                        <h3>Informações da Prescrição</h3>
                        
                        <div class="form-group">
                            <label>Paciente *</label>
                            <select name="patient_id" class="form-control" required <?php echo $patient ? 'disabled' : ''; ?>>
                                <option value="">-- Selecione um paciente --</option>
                                <?php foreach ($approvedPatients as $p): ?>
                                    <option value="<?php echo $p['id']; ?>" <?php echo ($patient && $patient['id'] == $p['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($p['full_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if ($patient): ?>
                                <input type="hidden" name="patient_id" value="<?php echo $patient['id']; ?>">
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group">
                            <label>Diagnóstico *</label>
                            <input type="text" name="diagnosis" class="form-control" placeholder="Ex: Hipertensão Arterial" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Observações</label>
                            <textarea name="observations" class="form-control" rows="3" placeholder="Observações gerais sobre o tratamento..."></textarea>
                        </div>
                    </div>
                </div>
                
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h3>Medicamentos</h3>
                            <button type="button" class="btn btn-success" onclick="addMedication()">+ Adicionar Medicamento</button>
                        </div>
                        
                        <div id="medicationsContainer">
                            <!-- Medications will be added here -->
                        </div>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-lg">Criar Prescrição</button>
                    <a href="patients_approved.php" class="btn btn-outline-secondary btn-lg">Cancelar</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</main>

<style>
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
    }
    
    .form-group {
        margin-bottom: 20px;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 5px;
        font-weight: 600;
    }
    
    .medication-item {
        background: #f8f9fa;
        padding: 20px;
        border-radius: 8px;
        margin-bottom: 15px;
        position: relative;
    }
    
    .medication-item h4 {
        margin-top: 0;
        margin-bottom: 15px;
    }
    
    .remove-medication {
        position: absolute;
        top: 10px;
        right: 10px;
        background: #dc3545;
        color: white;
        border: none;
        padding: 5px 10px;
        border-radius: 4px;
        cursor: pointer;
    }
    
    .form-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
    }
    
    .form-actions {
        display: flex;
        gap: 10px;
        margin-top: 30px;
    }
    
    .d-flex {
        display: flex;
    }
    
    .justify-content-between {
        justify-content: space-between;
    }
    
    .align-items-center {
        align-items: center;
    }
</style>

<script>
let medicationCount = 0;

function addMedication() {
    medicationCount++;
    const container = document.getElementById('medicationsContainer');
    const medDiv = document.createElement('div');
    medDiv.className = 'medication-item';
    medDiv.id = 'medication-' + medicationCount;
    
    medDiv.innerHTML = `
        <button type="button" class="remove-medication" onclick="removeMedication(${medicationCount})">✕ Remover</button>
        <h4>Medicamento ${medicationCount}</h4>
        
        <div class="form-row">
            <div class="form-group">
                <label>Nome do Medicamento *</label>
                <input type="text" name="medications[${medicationCount}][name]" class="form-control" placeholder="Ex: Losartana" required>
            </div>
            
            <div class="form-group">
                <label>Dosagem *</label>
                <input type="text" name="medications[${medicationCount}][dosage]" class="form-control" placeholder="Ex: 50mg" required>
            </div>
            
            <div class="form-group">
                <label>Frequência (vezes/dia) *</label>
                <input type="number" name="medications[${medicationCount}][frequency]" class="form-control" min="1" max="6" value="1" required>
                <small class="form-text">Horários serão gerados automaticamente</small>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label>Data de Início *</label>
                <input type="date" name="medications[${medicationCount}][start_date]" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
            </div>
            
            <div class="form-group">
                <label>Data de Término (opcional)</label>
                <input type="date" name="medications[${medicationCount}][end_date]" class="form-control">
            </div>
        </div>
        
        <div class="form-group">
            <label>Instruções Especiais</label>
            <textarea name="medications[${medicationCount}][instructions]" class="form-control" rows="2" placeholder="Ex: Tomar em jejum, com água..."></textarea>
        </div>
    `;
    
    container.appendChild(medDiv);
}

function removeMedication(id) {
    const element = document.getElementById('medication-' + id);
    if (element) {
        element.remove();
    }
}

// Add first medication on load
document.addEventListener('DOMContentLoaded', function() {
    addMedication();
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
