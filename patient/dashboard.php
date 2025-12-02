<?php
$pageTitle = "Painel do Paciente";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/auth.php';

// Ensure user is logged in and is a patient
requireLogin('patient');

// Get patient ID
$stmt = $pdo->prepare("SELECT id FROM tbPatient WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$patient = $stmt->fetch();

if (!$patient) {
    header('Location: edit_profile.php?msg=complete_profile');
    exit;
}

$patientId = $patient['id'];

// Get statistics
try {
    // Upcoming appointments
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM tbAppointment 
        WHERE patient_id = ? AND status = 'scheduled' AND appointment_date >= CURDATE()
    ");
    $stmt->execute([$patientId]);
    $upcomingAppointments = $stmt->fetchColumn();
    
    // Active medications
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM tbMedication 
        WHERE patient_id = ? AND status = 'active'
    ");
    $stmt->execute([$patientId]);
    $activeMedications = $stmt->fetchColumn();
    
    // Medical records
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM tbHealthRecord 
        WHERE patient_id = ? AND is_shared = 1
    ");
    $stmt->execute([$patientId]);
    $medicalRecords = $stmt->fetchColumn();
    
    // Documents
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM tbMedicalDocument 
        WHERE patient_id = ?
    ");
    $stmt->execute([$patientId]);
    $documents = $stmt->fetchColumn();
    
    // Authorized doctors
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM tbAuthorizedAccess 
        WHERE patient_id = ? AND is_active = 1
    ");
    $stmt->execute([$patientId]);
    $authorizedDoctors = $stmt->fetchColumn();
    
    // Next appointment
    $stmt = $pdo->prepare("
        SELECT a.*, d.full_name as doctor_name
        FROM tbAppointment a
        LEFT JOIN tbDoctor d ON a.doctor_id = d.id
        WHERE a.patient_id = ? AND a.status = 'scheduled' AND a.appointment_date >= CURDATE()
        ORDER BY a.appointment_date ASC, a.appointment_time ASC
        LIMIT 1
    ");
    $stmt->execute([$patientId]);
    $nextAppt = $stmt->fetch();
    
    // Recent medications
    $stmt = $pdo->prepare("
        SELECT m.*, d.full_name as doctor_name
        FROM tbMedication m
        LEFT JOIN tbDoctor d ON m.prescribed_by_doctor_id = d.id
        WHERE m.patient_id = ? AND m.status = 'active'
        ORDER BY m.created_at DESC
        LIMIT 3
    ");
    $stmt->execute([$patientId]);
    $recentMeds = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $error = "Erro ao carregar dados: " . $e->getMessage();
}
?>

<main>
    <div class="container">
        <div class="page-header">
            <h1>Bem-vindo, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</h1>
            <a href="edit_profile.php" class="btn btn-outline">Editar Perfil</a>
        </div>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📅</div>
                <div class="stat-info">
                    <h3><?php echo $upcomingAppointments; ?></h3>
                    <p>Consultas Agendadas</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">💊</div>
                <div class="stat-info">
                    <h3><?php echo $activeMedications; ?></h3>
                    <p>Medicamentos Ativos</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">📋</div>
                <div class="stat-info">
                    <h3><?php echo $medicalRecords; ?></h3>
                    <p>Registros Médicos</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">📄</div>
                <div class="stat-info">
                    <h3><?php echo $documents; ?></h3>
                    <p>Documentos</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">👨‍⚕️</div>
                <div class="stat-info">
                    <h3><?php echo $authorizedDoctors; ?></h3>
                    <p>Médicos Autorizados</p>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="section">
            <h2>Acesso Rápido</h2>
            <div class="action-grid">
                <a href="appointments.php" class="action-card">
                    <div class="action-icon">📅</div>
                    <h3>Consultas</h3>
                    <p>Agende e gerencie suas consultas médicas</p>
                </a>
                
                <a href="medications.php" class="action-card">
                    <div class="action-icon">💊</div>
                    <h3>Medicamentos</h3>
                    <p>Controle seus medicamentos e horários</p>
                </a>
                
                <a href="records.php" class="action-card">
                    <div class="action-icon">📋</div>
                    <h3>Prontuário</h3>
                    <p>Visualize seu histórico médico completo</p>
                </a>
                
                <a href="documents.php" class="action-card">
                    <div class="action-icon">📄</div>
                    <h3>Documentos</h3>
                    <p>Exames, laudos e prescrições</p>
                </a>
                
                <a href="access_requests.php" class="action-card">
                    <div class="action-icon">🔐</div>
                    <h3>Gerenciar Acessos</h3>
                    <p>Controle quem acessa seu prontuário</p>
                </a>
                
                <a href="profile.php" class="action-card">
                    <div class="action-icon">👤</div>
                    <h3>Meu Perfil</h3>
                    <p>Informações pessoais e de saúde</p>
                </a>
            </div>
        </div>
        
        <!-- Next Appointment -->
        <?php if ($nextAppt): ?>
        <div class="section">
            <h2>Próxima Consulta</h2>
            <div class="card highlight-card">
                <div class="card-body">
                    <div class="appointment-info">
                        <div class="appt-date">
                            <div class="date-day"><?php echo date('d', strtotime($nextAppt['appointment_date'])); ?></div>
                            <div class="date-month"><?php echo strftime('%b', strtotime($nextAppt['appointment_date'])); ?></div>
                        </div>
                        <div class="appt-details">
                            <h3><?php echo htmlspecialchars($nextAppt['healthcare_provider']); ?></h3>
                            <?php if ($nextAppt['doctor_name']): ?>
                                <p><strong>Médico:</strong> Dr(a). <?php echo htmlspecialchars($nextAppt['doctor_name']); ?></p>
                            <?php endif; ?>
                            <p><strong>Horário:</strong> <?php echo date('H:i', strtotime($nextAppt['appointment_time'])); ?></p>
                            <p><strong>Tipo:</strong> <?php echo ucfirst($nextAppt['appointment_type']); ?></p>
                            <?php if ($nextAppt['location']): ?>
                                <p><strong>Local:</strong> <?php echo htmlspecialchars($nextAppt['location']); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Recent Medications -->
        <?php if (!empty($recentMeds)): ?>
        <div class="section">
            <h2>Medicamentos em Uso</h2>
            <div class="meds-grid">
                <?php foreach ($recentMeds as $med): ?>
                    <div class="med-card">
                        <h4><?php echo htmlspecialchars($med['medication_name']); ?></h4>
                        <p class="dosage"><?php echo htmlspecialchars($med['dosage']); ?> - <?php echo $med['frequency']; ?>x/dia</p>
                        <?php if ($med['doctor_name']): ?>
                            <p class="prescribed">Prescrito por Dr(a). <?php echo htmlspecialchars($med['doctor_name']); ?></p>
                        <?php endif; ?>
                        <p class="times">
                            <?php 
                            $times = json_decode($med['schedule_times'], true);
                            echo implode(' • ', $times);
                            ?>
                        </p>
                    </div>
                <?php endforeach; ?>
            </div>
            <a href="medications.php" class="btn btn-secondary mt-3">Ver Todos os Medicamentos</a>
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
    
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 40px;
    }
    
    .stat-card {
        background: white;
        padding: 20px;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        display: flex;
        align-items: center;
        gap: 15px;
        transition: transform 0.2s;
    }
    
    .stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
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
    
    .section {
        margin-bottom: 40px;
    }
    
    .section h2 {
        margin-bottom: 20px;
        color: #333;
    }
    
    .action-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
    }
    
    .action-card {
        background: white;
        padding: 25px;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        text-decoration: none;
        color: inherit;
        transition: all 0.3s;
        border: 2px solid transparent;
    }
    
    .action-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 6px 16px rgba(0,0,0,0.15);
        border-color: var(--primary-color);
    }
    
    .action-icon {
        font-size: 3rem;
        margin-bottom: 15px;
    }
    
    .action-card h3 {
        margin: 0 0 10px 0;
        color: var(--primary-color);
    }
    
    .action-card p {
        margin: 0;
        color: #666;
        font-size: 0.9rem;
    }
    
    .highlight-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
    }
    
    .appointment-info {
        display: flex;
        gap: 20px;
        align-items: center;
    }
    
    .appt-date {
        background: rgba(255,255,255,0.2);
        padding: 15px 20px;
        border-radius: 8px;
        text-align: center;
        min-width: 80px;
    }
    
    .date-day {
        font-size: 2rem;
        font-weight: bold;
    }
    
    .date-month {
        font-size: 1rem;
        text-transform: uppercase;
    }
    
    .appt-details h3 {
        margin: 0 0 10px 0;
        color: white;
    }
    
    .appt-details p {
        margin: 5px 0;
        color: rgba(255,255,255,0.9);
    }
    
    .meds-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 15px;
    }
    
    .med-card {
        background: white;
        padding: 20px;
        border-radius: 8px;
        border-left: 4px solid var(--primary-color);
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    
    .med-card h4 {
        margin: 0 0 10px 0;
        color: #333;
    }
    
    .dosage {
        font-weight: 600;
        color: #666;
        margin: 5px 0;
    }
    
    .prescribed {
        font-size: 0.85rem;
        color: #888;
        font-style: italic;
        margin: 5px 0;
    }
    
    .times {
        font-size: 0.9rem;
        color: var(--primary-color);
        font-weight: 500;
        margin: 10px 0 0 0;
    }
    
    .mt-3 {
        margin-top: 20px;
    }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
