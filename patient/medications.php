<?php
$pageTitle = "Meus Medicamentos";
require_once __DIR__ . '/../includes/header.php';
requireLogin('patient');

$userId = $_SESSION['user_id'];

// Fetch patient ID
$stmt = $pdo->prepare("SELECT id FROM tbPatient WHERE user_id = ?");
$stmt->execute([$userId]);
$patient = $stmt->fetch();

if (!$patient) {
    header('Location: edit_profile.php?msg=complete_profile');
    exit;
}

$patientId = $patient['id'];

// Fetch medications with doctor info if prescribed
try {
    $stmt = $pdo->prepare("
        SELECT m.*, d.full_name as doctor_name, d.license_number
        FROM tbMedication m
        LEFT JOIN tbDoctor d ON m.prescribed_by_doctor_id = d.id
        WHERE m.patient_id = ? AND m.status = 'active' 
        ORDER BY m.start_date DESC
    ");
    $stmt->execute([$patientId]);
    $medications = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Erro ao carregar medicamentos.";
}

// Handle Quick Log (Taking medication now)
if (isset($_POST['log_medication_id'])) {
    try {
        $medId = $_POST['log_medication_id'];
        $stmt = $pdo->prepare("INSERT INTO tbMedicationLog (medication_id, scheduled_time, taken_time, status) VALUES (?, NOW(), NOW(), 'taken')");
        $stmt->execute([$medId]);
        $successMsg = "Medicamento registrado com sucesso!";
    } catch (PDOException $e) {
        $error = "Erro ao registrar medicamento.";
    }
}
?>

<main>
    <div class="container">
        <div class="page-header">
            <h1>Meus Medicamentos</h1>
            <a href="add_medication.php" class="btn btn-primary">Adicionar Medicamento</a>
        </div>

        <?php if (isset($successMsg)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($successMsg); ?></div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (empty($medications)): ?>
            <div class="empty-state">
                <p>Você ainda não tem medicamentos cadastrados.</p>
                <a href="add_medication.php" class="btn btn-secondary">Cadastrar Primeiro Medicamento</a>
            </div>
        <?php else: ?>
            <div class="medication-grid">
                <?php foreach ($medications as $med): ?>
                    <div class="card medication-card <?php echo $med['prescribed_by_doctor_id'] ? 'prescribed' : ''; ?>">
                        <div class="card-header">
                            <h3><?php echo htmlspecialchars($med['medication_name']); ?></h3>
                            <div>
                                <?php if ($med['prescribed_by_doctor_id']): ?>
                                    <span class="badge badge-prescription">📋 Prescrição Médica</span>
                                <?php endif; ?>
                                <span class="badge badge-active">Ativo</span>
                            </div>
                        </div>
                        <div class="card-body">
                            <?php if ($med['prescribed_by_doctor_id']): ?>
                                <p><strong>Prescrito por:</strong> Dr(a). <?php echo htmlspecialchars($med['doctor_name']); ?> (CRM: <?php echo htmlspecialchars($med['license_number']); ?>)</p>
                            <?php endif; ?>
                            <p><strong>Dosagem:</strong> <?php echo htmlspecialchars($med['dosage']); ?></p>
                            <p><strong>Frequência:</strong> <?php echo htmlspecialchars($med['frequency']); ?>x ao dia</p>
                            <p><strong>Horários:</strong> 
                                <?php 
                                $times = json_decode($med['schedule_times'], true);
                                echo implode(', ', $times); 
                                ?>
                            </p>
                            <?php if (!empty($med['instructions'])): ?>
                                <p class="instructions"><em>"<?php echo htmlspecialchars($med['instructions']); ?>"</em></p>
                            <?php endif; ?>
                        </div>
                        <div class="card-footer">
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="log_medication_id" value="<?php echo $med['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-success">Tomar Agora</button>
                            </form>
                            <?php if (!$med['prescribed_by_doctor_id']): ?>
                                <a href="edit_medication.php?id=<?php echo $med['id']; ?>" class="btn btn-sm btn-outline">Editar</a>
                            <?php else: ?>
                                <span class="text-muted small">Somente médico pode editar</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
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

    .medication-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 20px;
    }

    .medication-card {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .card-header {
        display: flex;
        justify-content: space-between;
        align-items: start;
        margin-bottom: 15px;
    }

    .card-header h3 {
        margin: 0;
        color: var(--primary-color);
    }

    .badge {
        padding: 4px 8px;
        border-radius: 12px;
        font-size: 0.8rem;
        font-weight: bold;
    }

    .badge-active {
        background-color: #e6f4ea;
        color: #1e7e34;
    }

    .card-footer {
        margin-top: 20px;
        padding-top: 15px;
        border-top: 1px solid #eee;
        display: flex;
        gap: 10px;
    }

    .btn-sm {
        padding: 6px 12px;
        font-size: 0.9rem;
    }

    .btn-success {
        background-color: #28a745;
        color: white;
        border: none;
    }
    
    .btn-outline {
        background: transparent;
        border: 1px solid #ddd;
        color: #555;
    }

    .empty-state {
        text-align: center;
        padding: 50px;
        background: #f9f9f9;
        border-radius: 8px;
    }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
