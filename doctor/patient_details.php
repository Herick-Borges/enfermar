<?php
$pageTitle = "Prontuário do Paciente";
require_once __DIR__ . '/../includes/header.php';
requireLogin('doctor');

$patientId = $_GET['id'] ?? null;
if (!$patientId) {
    header('Location: patients.php');
    exit;
}

// Get doctor ID
$stmt = $pdo->prepare("SELECT id, full_name FROM tbDoctor WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$doctor = $stmt->fetch();

if (!$doctor || !checkPatientAccess($pdo, $doctor['id'], $patientId)) {
    header('Location: patients.php?error=unauthorized');
    exit;
}

// Fetch patient details with user info
$stmt = $pdo->prepare("SELECT p.*, u.email, u.created_at as registered_at FROM tbPatient p JOIN tbUser u ON p.user_id = u.id WHERE p.id = ?");
$stmt->execute([$patientId]);
$patient = $stmt->fetch();

if (!$patient) {
    header('Location: patients.php');
    exit;
}

// Get statistics
try {
    // Active medications
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tbMedication WHERE patient_id = ? AND status = 'active'");
    $stmt->execute([$patientId]);
    $activeMeds = $stmt->fetchColumn();
    
    // Total appointments
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tbAppointment WHERE patient_id = ?");
    $stmt->execute([$patientId]);
    $totalAppointments = $stmt->fetchColumn();
    
    // Medical records
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tbHealthRecord WHERE patient_id = ?");
    $stmt->execute([$patientId]);
    $totalRecords = $stmt->fetchColumn();
    
    // Documents
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tbMedicalDocument WHERE patient_id = ?");
    $stmt->execute([$patientId]);
    $totalDocuments = $stmt->fetchColumn();
    
    // Get active medications
    $stmt = $pdo->prepare("
        SELECT m.*, d.full_name as doctor_name
        FROM tbMedication m
        LEFT JOIN tbDoctor d ON m.prescribed_by_doctor_id = d.id
        WHERE m.patient_id = ? AND m.status = 'active'
        ORDER BY m.created_at DESC
        LIMIT 5
    ");
    $stmt->execute([$patientId]);
    $medications = $stmt->fetchAll();
    
    // Get upcoming appointments
    $stmt = $pdo->prepare("
        SELECT * FROM tbAppointment 
        WHERE patient_id = ? AND appointment_date >= CURDATE() AND status = 'scheduled'
        ORDER BY appointment_date ASC, appointment_time ASC
        LIMIT 3
    ");
    $stmt->execute([$patientId]);
    $upcomingAppointments = $stmt->fetchAll();
    
    // Get medical history
    $stmt = $pdo->prepare("
        SELECT r.*, d.full_name as doctor_name
        FROM tbHealthRecord r
        LEFT JOIN tbDoctor d ON r.doctor_id = d.id
        WHERE r.patient_id = ? 
        ORDER BY r.record_date DESC, r.created_at DESC
    ");
    $stmt->execute([$patientId]);
    $records = $stmt->fetchAll();
    
    // Get documents
    $stmt = $pdo->prepare("
        SELECT * FROM tbMedicalDocument 
        WHERE patient_id = ?
        ORDER BY uploaded_at DESC
        LIMIT 5
    ");
    $stmt->execute([$patientId]);
    $documents = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $error = "Erro ao carregar dados: " . $e->getMessage();
}

$age = (new DateTime($patient['date_of_birth']))->diff(new DateTime())->y;
?>

<main>
    <div class="container">
        <!-- Header -->
        <div class="page-header">
            <div class="patient-header-info">
                <div class="patient-avatar-large">
                    <?php echo strtoupper(substr($patient['full_name'], 0, 1)); ?>
                </div>
                <div>
                    <h1><?php echo htmlspecialchars($patient['full_name']); ?></h1>
                    <p class="subtitle">
                        <?php echo $age; ?> anos • <?php echo ucfirst($patient['gender']); ?>
                        <?php if ($patient['blood_type']): ?>
                            • Tipo Sanguíneo: <?php echo htmlspecialchars($patient['blood_type']); ?>
                        <?php endif; ?>
                    </p>
                    <p class="contact-info">
                        📧 <?php echo htmlspecialchars($patient['email']); ?>
                        <?php if ($patient['phone']): ?>
                            • 📞 <?php echo htmlspecialchars($patient['phone']); ?>
                        <?php endif; ?>
                    </p>
                </div>
            </div>
            <div class="actions">
                <a href="create_prescription.php?patient_id=<?php echo $patientId; ?>" class="btn btn-success">
                    <span class="icon">💊</span> Nova Prescrição
                </a>
                <a href="create_record.php?patient_id=<?php echo $patientId; ?>" class="btn btn-primary">
                    <span class="icon">📋</span> Novo Registro
                </a>
                <a href="patients_approved.php" class="btn btn-secondary">Voltar</a>
            </div>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">💊</div>
                <div class="stat-info">
                    <h3><?php echo $activeMeds; ?></h3>
                    <p>Medicamentos Ativos</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📅</div>
                <div class="stat-info">
                    <h3><?php echo $totalAppointments; ?></h3>
                    <p>Consultas Totais</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📋</div>
                <div class="stat-info">
                    <h3><?php echo $totalRecords; ?></h3>
                    <p>Registros Médicos</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📄</div>
                <div class="stat-info">
                    <h3><?php echo $totalDocuments; ?></h3>
                    <p>Documentos</p>
                </div>
            </div>
        </div>

        <div class="patient-grid">
            <!-- Left Column - Clinical Info -->
            <div class="sidebar">
                <!-- Clinical Information -->
                <div class="card">
                    <div class="card-header">
                        <h3>Informações Clínicas</h3>
                    </div>
                    <div class="card-body">
                        <div class="info-group">
                            <label>🩸 Tipo Sanguíneo</label>
                            <p class="value"><?php echo htmlspecialchars($patient['blood_type'] ?? 'Não informado'); ?></p>
                        </div>
                        <div class="info-group">
                            <label>⚠️ Alergias</label>
                            <p class="value"><?php echo nl2br(htmlspecialchars($patient['allergies'] ?? 'Nenhuma alergia registrada')); ?></p>
                        </div>
                        <div class="info-group">
                            <label>🏥 Condições Crônicas</label>
                            <p class="value"><?php echo nl2br(htmlspecialchars($patient['chronic_conditions'] ?? 'Nenhuma condição crônica')); ?></p>
                        </div>
                        <div class="info-group">
                            <label>📅 Cadastrado em</label>
                            <p class="value"><?php echo date('d/m/Y', strtotime($patient['registered_at'])); ?></p>
                        </div>
                    </div>
                </div>

                <!-- Active Medications -->
                <?php if (!empty($medications)): ?>
                <div class="card">
                    <div class="card-header">
                        <h3>Medicamentos Ativos</h3>
                    </div>
                    <div class="card-body">
                        <?php foreach ($medications as $med): ?>
                            <div class="med-item">
                                <h4><?php echo htmlspecialchars($med['medication_name']); ?></h4>
                                <p class="med-dosage"><?php echo htmlspecialchars($med['dosage']); ?> - <?php echo $med['frequency']; ?>x/dia</p>
                                <?php if ($med['doctor_name']): ?>
                                    <p class="med-prescribed">Prescrito por Dr(a). <?php echo htmlspecialchars($med['doctor_name']); ?></p>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Upcoming Appointments -->
                <?php if (!empty($upcomingAppointments)): ?>
                <div class="card">
                    <div class="card-header">
                        <h3>Próximas Consultas</h3>
                    </div>
                    <div class="card-body">
                        <?php foreach ($upcomingAppointments as $appt): ?>
                            <div class="appt-item">
                                <div class="appt-date-badge">
                                    <span class="day"><?php echo date('d', strtotime($appt['appointment_date'])); ?></span>
                                    <span class="month"><?php 
                                        $meses = ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'];
                                        echo $meses[date('n', strtotime($appt['appointment_date']))-1];
                                    ?></span>
                                </div>
                                <div>
                                    <p class="appt-time"><?php echo date('H:i', strtotime($appt['appointment_time'])); ?></p>
                                    <p class="appt-type"><?php echo ucfirst($appt['appointment_type']); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Right Column - Medical History -->
            <div class="content">
                <div class="card">
                    <div class="card-header">
                        <h2>Histórico Médico Completo</h2>
                        <span class="badge"><?php echo count($records); ?> registros</span>
                    </div>
                    <div class="card-body">
                        <?php if (empty($records)): ?>
                            <div class="empty-state">
                                <p>📋 Nenhum registro médico encontrado.</p>
                                <a href="create_record.php?patient_id=<?php echo $patientId; ?>" class="btn btn-primary">Criar Primeiro Registro</a>
                            </div>
                        <?php else: ?>
                            <div class="timeline">
                                <?php foreach ($records as $record): ?>
                                    <div class="timeline-item">
                                        <div class="timeline-marker"></div>
                                        <div class="timeline-content">
                                            <div class="record-header">
                                                <div>
                                                    <h3><?php echo htmlspecialchars($record['title']); ?></h3>
                                                    <p class="record-meta">
                                                        <span class="record-date">📅 <?php echo date('d/m/Y', strtotime($record['record_date'])); ?></span>
                                                        <span class="record-doctor">👨‍⚕️ Dr(a). <?php echo htmlspecialchars($record['doctor_name'] ?? 'Sistema'); ?></span>
                                                    </p>
                                                </div>
                                                <div class="record-actions">
                                                    <span class="badge badge-<?php echo $record['record_type']; ?>">
                                                        <?php 
                                                        $types = [
                                                            'diagnosis' => 'Diagnóstico',
                                                            'treatment' => 'Tratamento',
                                                            'prescription' => 'Prescrição',
                                                            'note' => 'Nota',
                                                            'exam_result' => 'Exame'
                                                        ];
                                                        echo $types[$record['record_type']] ?? ucfirst($record['record_type']);
                                                        ?>
                                                    </span>
                                                    <?php if ($record['doctor_id'] == $doctor['id']): ?>
                                                        <a href="edit_record.php?id=<?php echo $record['id']; ?>" class="btn-edit" title="Editar">✏️</a>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <div class="record-body">
                                                <?php echo nl2br(htmlspecialchars($record['description'])); ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Documents Section -->
                <?php if (!empty($documents)): ?>
                <div class="card">
                    <div class="card-header">
                        <h3>Documentos Recentes</h3>
                    </div>
                    <div class="card-body">
                        <div class="documents-grid">
                            <?php foreach ($documents as $doc): ?>
                                <a href="../download.php?id=<?php echo $doc['id']; ?>" class="document-item" target="_blank">
                                    <div class="doc-icon">📄</div>
                                    <div class="doc-info">
                                        <h4><?php echo htmlspecialchars($doc['original_filename']); ?></h4>
                                        <p><?php echo date('d/m/Y H:i', strtotime($doc['uploaded_at'])); ?></p>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<style>
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 30px;
        padding-bottom: 20px;
        border-bottom: 2px solid #eee;
    }

    .patient-header-info {
        display: flex;
        gap: 20px;
        align-items: center;
    }

    .patient-avatar-large {
        width: 80px;
        height: 80px;
        background: linear-gradient(135deg, var(--primary-color), #667eea);
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2.5rem;
        font-weight: bold;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    }

    .page-header h1 {
        margin: 0 0 8px 0;
        font-size: 2rem;
    }

    .subtitle {
        color: #666;
        margin: 0 0 5px 0;
        font-size: 1rem;
    }

    .contact-info {
        color: #888;
        font-size: 0.9rem;
        margin: 0;
    }

    .actions {
        display: flex;
        gap: 10px;
        align-items: flex-start;
    }

    .actions .btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .icon {
        font-size: 1.1rem;
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .stat-card {
        background: white;
        padding: 20px;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .stat-icon {
        font-size: 2.5rem;
    }

    .stat-info h3 {
        margin: 0;
        font-size: 2rem;
        color: var(--primary-color);
    }

    .stat-info p {
        margin: 5px 0 0 0;
        color: #666;
        font-size: 0.9rem;
    }

    .patient-grid {
        display: grid;
        grid-template-columns: 350px 1fr;
        gap: 25px;
    }

    @media (max-width: 1024px) {
        .patient-grid {
            grid-template-columns: 1fr;
        }
    }

    .card {
        background: white;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        margin-bottom: 20px;
    }

    .card-header {
        padding: 20px;
        border-bottom: 1px solid #eee;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .card-header h2, .card-header h3 {
        margin: 0;
        font-size: 1.2rem;
        color: #333;
    }

    .card-body {
        padding: 20px;
    }

    .info-group {
        margin-bottom: 20px;
    }

    .info-group:last-child {
        margin-bottom: 0;
    }

    .info-group label {
        display: block;
        font-weight: 600;
        color: #555;
        margin-bottom: 8px;
        font-size: 0.9rem;
    }

    .info-group .value {
        margin: 0;
        color: #333;
        line-height: 1.6;
    }

    .med-item {
        padding: 12px;
        background: #f9fafb;
        border-radius: 8px;
        margin-bottom: 10px;
        border-left: 3px solid var(--primary-color);
    }

    .med-item h4 {
        margin: 0 0 5px 0;
        color: #333;
        font-size: 1rem;
    }

    .med-dosage {
        margin: 0 0 5px 0;
        color: #666;
        font-size: 0.9rem;
        font-weight: 600;
    }

    .med-prescribed {
        margin: 0;
        font-size: 0.85rem;
        color: #888;
        font-style: italic;
    }

    .appt-item {
        display: flex;
        gap: 12px;
        padding: 12px;
        background: #f9fafb;
        border-radius: 8px;
        margin-bottom: 10px;
    }

    .appt-date-badge {
        background: var(--primary-color);
        color: white;
        padding: 8px 12px;
        border-radius: 6px;
        text-align: center;
        min-width: 50px;
    }

    .appt-date-badge .day {
        display: block;
        font-size: 1.3rem;
        font-weight: bold;
    }

    .appt-date-badge .month {
        display: block;
        font-size: 0.75rem;
        text-transform: uppercase;
    }

    .appt-time {
        margin: 0 0 3px 0;
        font-weight: 600;
        color: #333;
    }

    .appt-type {
        margin: 0;
        font-size: 0.85rem;
        color: #666;
    }

    .timeline {
        position: relative;
        padding-left: 30px;
    }

    .timeline::before {
        content: '';
        position: absolute;
        left: 10px;
        top: 0;
        bottom: 0;
        width: 2px;
        background: #e5e7eb;
    }

    .timeline-item {
        position: relative;
        margin-bottom: 25px;
    }

    .timeline-marker {
        position: absolute;
        left: -24px;
        top: 8px;
        width: 12px;
        height: 12px;
        background: var(--primary-color);
        border-radius: 50%;
        border: 3px solid white;
        box-shadow: 0 0 0 2px var(--primary-color);
    }

    .timeline-content {
        background: #f9fafb;
        border-radius: 8px;
        padding: 20px;
        border: 1px solid #e5e7eb;
    }

    .record-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 15px;
    }

    .record-header h3 {
        margin: 0 0 8px 0;
        color: #333;
        font-size: 1.1rem;
    }

    .record-meta {
        display: flex;
        gap: 15px;
        font-size: 0.85rem;
        color: #666;
        margin: 0;
    }

    .record-actions {
        display: flex;
        gap: 8px;
        align-items: center;
    }

    .badge {
        padding: 4px 10px;
        border-radius: 12px;
        font-size: 0.8rem;
        font-weight: 600;
    }

    .badge-diagnosis { background: #fee2e2; color: #991b1b; }
    .badge-treatment { background: #dbeafe; color: #1e40af; }
    .badge-prescription { background: #d1fae5; color: #065f46; }
    .badge-note { background: #e5e7eb; color: #374151; }
    .badge-exam_result { background: #fef3c7; color: #92400e; }

    .btn-edit {
        background: white;
        border: 1px solid #ddd;
        padding: 4px 8px;
        border-radius: 4px;
        text-decoration: none;
        font-size: 1rem;
        transition: all 0.2s;
    }

    .btn-edit:hover {
        background: var(--primary-color);
        border-color: var(--primary-color);
    }

    .record-body {
        color: #333;
        line-height: 1.6;
    }

    .empty-state {
        text-align: center;
        padding: 60px 20px;
        color: #9ca3af;
    }

    .empty-state p {
        font-size: 1.1rem;
        margin-bottom: 20px;
    }

    .documents-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
        gap: 12px;
    }

    .document-item {
        display: flex;
        gap: 12px;
        padding: 12px;
        background: #f9fafb;
        border-radius: 8px;
        text-decoration: none;
        color: inherit;
        border: 1px solid #e5e7eb;
        transition: all 0.2s;
    }

    .document-item:hover {
        background: white;
        border-color: var(--primary-color);
        transform: translateY(-2px);
    }

    .doc-icon {
        font-size: 2rem;
    }

    .doc-info h4 {
        margin: 0 0 5px 0;
        font-size: 0.9rem;
        color: #333;
    }

    .doc-info p {
        margin: 0;
        font-size: 0.8rem;
        color: #666;
    }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
