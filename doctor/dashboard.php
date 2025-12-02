<?php
$pageTitle = "Painel do Médico";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/system_helper.php';
requireLogin('doctor');

// Get doctor info
$stmt = $pdo->prepare("SELECT id, full_name, specialty FROM tbDoctor WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$doctor = $stmt->fetch();

if (!$doctor) {
    die("Erro: Médico não encontrado.");
}

$doctorId = $doctor['id'];
$today = date('Y-m-d');

// Get statistics
try {
    // Today's appointments
    $stmt = $pdo->prepare("
        SELECT a.*, p.full_name as patient_name, p.phone
        FROM tbAppointment a
        JOIN tbPatient p ON a.patient_id = p.id
        JOIN tbAuthorizedAccess aa ON p.id = aa.patient_id
        WHERE aa.doctor_id = ? AND aa.is_active = 1
        AND a.appointment_date = ? AND a.status = 'scheduled'
        ORDER BY a.appointment_time ASC
    ");
    $stmt->execute([$doctorId, $today]);
    $todayAppointments = $stmt->fetchAll();
    
    // Next appointments (next 7 days)
    $stmt = $pdo->prepare("
        SELECT a.*, p.full_name as patient_name
        FROM tbAppointment a
        JOIN tbPatient p ON a.patient_id = p.id
        JOIN tbAuthorizedAccess aa ON p.id = aa.patient_id
        WHERE aa.doctor_id = ? AND aa.is_active = 1
        AND a.appointment_date > ? AND a.appointment_date <= DATE_ADD(?, INTERVAL 7 DAY)
        AND a.status = 'scheduled'
        ORDER BY a.appointment_date ASC, a.appointment_time ASC
        LIMIT 5
    ");
    $stmt->execute([$doctorId, $today, $today]);
    $upcomingAppointments = $stmt->fetchAll();
    
    // Recent patients (last 10 accessed)
    $stmt = $pdo->prepare("
        SELECT DISTINCT p.id, p.full_name, p.date_of_birth, p.phone, 
               MAX(al.accessed_at) as last_access
        FROM tbPatient p
        JOIN tbAuthorizedAccess aa ON p.id = aa.patient_id
        LEFT JOIN tbAccessLog al ON p.id = al.patient_id AND al.user_id = ?
        WHERE aa.doctor_id = ? AND aa.is_active = 1
        GROUP BY p.id
        ORDER BY last_access DESC
        LIMIT 10
    ");
    $stmt->execute([$_SESSION['user_id'], $doctorId]);
    $recentPatients = $stmt->fetchAll();
    
    // Statistics
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tbAuthorizedAccess WHERE doctor_id = ? AND is_active = 1");
    $stmt->execute([$doctorId]);
    $totalPatients = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM tbAppointment a
        JOIN tbAuthorizedAccess aa ON a.patient_id = aa.patient_id
        WHERE aa.doctor_id = ? AND a.appointment_date >= ? AND a.status = 'scheduled'
    ");
    $stmt->execute([$doctorId, $today]);
    $upcomingCount = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM tbHealthRecord 
        WHERE doctor_id = ? AND DATE(created_at) = ?
    ");
    $stmt->execute([$doctorId, $today]);
    $todayRecords = $stmt->fetchColumn();
    
    // Notifications
    $notifications = getUnreadNotifications($_SESSION['user_id']);
    
} catch (PDOException $e) {
    $error = "Erro ao carregar dados: " . $e->getMessage();
}
?>

<main>
    <div class="container">
        <!-- Header -->
        <div class="dashboard-header">
            <div>
                <h1>Olá, Dr(a). <?php echo htmlspecialchars($doctor['full_name']); ?></h1>
                <p class="subtitle"><?php echo htmlspecialchars($doctor['specialty'] ?? 'Medicina Geral'); ?> • <?php 
                    $dias = ['Domingo', 'Segunda-feira', 'Terça-feira', 'Quarta-feira', 'Quinta-feira', 'Sexta-feira', 'Sábado'];
                    $meses = ['Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];
                    echo $dias[date('w')] . ', ' . date('d') . ' de ' . $meses[date('n')-1] . ' de ' . date('Y');
                ?></p>
            </div>
            <div class="header-actions">
                <a href="create_prescription.php" class="btn btn-primary">
                    <span class="icon">💊</span> Nova Prescrição
                </a>
            </div>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card blue">
                <div class="stat-icon">📅</div>
                <div class="stat-info">
                    <h3><?php echo count($todayAppointments); ?></h3>
                    <p>Consultas Hoje</p>
                </div>
            </div>
            
            <div class="stat-card green">
                <div class="stat-icon">👥</div>
                <div class="stat-info">
                    <h3><?php echo $totalPatients; ?></h3>
                    <p>Pacientes Ativos</p>
                </div>
            </div>
            
            <div class="stat-card purple">
                <div class="stat-icon">📋</div>
                <div class="stat-info">
                    <h3><?php echo $todayRecords; ?></h3>
                    <p>Registros Hoje</p>
                </div>
            </div>
            
            <div class="stat-card orange">
                <div class="stat-icon">🔔</div>
                <div class="stat-info">
                    <h3><?php echo count($notifications); ?></h3>
                    <p>Notificações</p>
                </div>
            </div>
        </div>

        <div class="dashboard-grid">
            <!-- Left Column -->
            <div class="left-column">
                <!-- Today's Schedule -->
                <div class="card">
                    <div class="card-header">
                        <h2>Agenda de Hoje</h2>
                        <span class="badge"><?php echo count($todayAppointments); ?> consultas</span>
                    </div>
                    <div class="card-body">
                        <?php if (empty($todayAppointments)): ?>
                            <div class="empty-state">
                                <p>✓ Nenhuma consulta agendada para hoje</p>
                            </div>
                        <?php else: ?>
                            <div class="appointments-list">
                                <?php foreach ($todayAppointments as $appt): ?>
                                    <div class="appointment-item">
                                        <div class="appt-time">
                                            <?php echo date('H:i', strtotime($appt['appointment_time'])); ?>
                                        </div>
                                        <div class="appt-details">
                                            <h4><?php echo htmlspecialchars($appt['patient_name']); ?></h4>
                                            <p class="appt-type"><?php echo ucfirst($appt['appointment_type']); ?></p>
                                            <?php if ($appt['phone']): ?>
                                                <p class="appt-phone">📞 <?php echo htmlspecialchars($appt['phone']); ?></p>
                                            <?php endif; ?>
                                        </div>
                                        <div class="appt-actions">
                                            <a href="patient_details.php?id=<?php echo $appt['patient_id']; ?>" class="btn-icon" title="Ver Prontuário">📋</a>
                                            <a href="create_record.php?patient_id=<?php echo $appt['patient_id']; ?>" class="btn-icon" title="Novo Registro">➕</a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Upcoming Appointments -->
                <?php if (!empty($upcomingAppointments)): ?>
                <div class="card">
                    <div class="card-header">
                        <h2>Próximas Consultas</h2>
                    </div>
                    <div class="card-body">
                        <div class="upcoming-list">
                            <?php foreach ($upcomingAppointments as $appt): ?>
                                <div class="upcoming-item">
                                    <div class="upcoming-date">
                                        <span class="day"><?php echo date('d', strtotime($appt['appointment_date'])); ?></span>
                                        <span class="month"><?php 
                                            $meses_abrev = ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'];
                                            echo $meses_abrev[date('n', strtotime($appt['appointment_date']))-1];
                                        ?></span>
                                    </div>
                                    <div class="upcoming-info">
                                        <h4><?php echo htmlspecialchars($appt['patient_name']); ?></h4>
                                        <p><?php echo date('H:i', strtotime($appt['appointment_time'])); ?> • <?php echo ucfirst($appt['appointment_type']); ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Right Column -->
            <div class="right-column">
                <!-- Quick Patient Search -->
                <div class="card">
                    <div class="card-header">
                        <h2>Buscar Paciente</h2>
                    </div>
                    <div class="card-body">
                        <form action="patients.php" method="GET" class="search-form">
                            <input type="text" name="search" placeholder="Nome ou email do paciente..." class="search-input" autofocus>
                            <button type="submit" class="btn btn-primary">Buscar</button>
                        </form>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="card">
                    <div class="card-header">
                        <h2>Ações Rápidas</h2>
                    </div>
                    <div class="card-body">
                        <div class="quick-actions">
                            <a href="patients_approved.php" class="action-btn">
                                <span class="action-icon">👥</span>
                                <span>Meus Pacientes</span>
                            </a>
                            <a href="create_prescription.php" class="action-btn">
                                <span class="action-icon">💊</span>
                                <span>Nova Prescrição</span>
                            </a>
                            <a href="appointments.php" class="action-btn">
                                <span class="action-icon">📅</span>
                                <span>Consultas</span>
                            </a>
                            <a href="patients.php" class="action-btn">
                                <span class="action-icon">🔍</span>
                                <span>Buscar Pacientes</span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Recent Patients -->
                <?php if (!empty($recentPatients)): ?>
                <div class="card">
                    <div class="card-header">
                        <h2>Pacientes Recentes</h2>
                    </div>
                    <div class="card-body">
                        <div class="patients-list">
                            <?php foreach (array_slice($recentPatients, 0, 5) as $patient): ?>
                                <div class="patient-item">
                                    <div class="patient-avatar">
                                        <?php echo strtoupper(substr($patient['full_name'], 0, 1)); ?>
                                    </div>
                                    <div class="patient-info">
                                        <h4><?php echo htmlspecialchars($patient['full_name']); ?></h4>
                                        <p>
                                            <?php 
                                            $age = (new DateTime($patient['date_of_birth']))->diff(new DateTime())->y;
                                            echo "$age anos";
                                            ?>
                                        </p>
                                    </div>
                                    <a href="patient_details.php?id=<?php echo $patient['id']; ?>" class="btn-icon">→</a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <a href="patients_approved.php" class="view-all">Ver todos os pacientes →</a>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Notifications -->
                <?php if (!empty($notifications)): ?>
                <div class="card">
                    <div class="card-header">
                        <h2>Notificações</h2>
                        <span class="badge"><?php echo count($notifications); ?></span>
                    </div>
                    <div class="card-body">
                        <div class="notifications-list">
                            <?php foreach (array_slice($notifications, 0, 5) as $notif): ?>
                                <div class="notification-item">
                                    <div class="notif-icon">🔔</div>
                                    <div class="notif-content">
                                        <h4><?php echo htmlspecialchars($notif['title']); ?></h4>
                                        <p><?php echo htmlspecialchars($notif['message']); ?></p>
                                        <span class="notif-time"><?php echo date('d/m H:i', strtotime($notif['created_at'])); ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <a href="../notifications.php" class="view-all">Ver todas →</a>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<style>
    .dashboard-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
        padding-bottom: 20px;
        border-bottom: 2px solid #eee;
    }

    .dashboard-header h1 {
        margin: 0;
        font-size: 2rem;
        color: #333;
    }

    .subtitle {
        color: #666;
        margin: 5px 0 0 0;
    }

    .header-actions .btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .icon {
        font-size: 1.2rem;
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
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
        border-left: 4px solid;
    }

    .stat-card.blue { border-left-color: #3b82f6; }
    .stat-card.green { border-left-color: #10b981; }
    .stat-card.purple { border-left-color: #8b5cf6; }
    .stat-card.orange { border-left-color: #f59e0b; }

    .stat-icon {
        font-size: 2.5rem;
    }

    .stat-info h3 {
        margin: 0;
        font-size: 2rem;
        color: #333;
    }

    .stat-info p {
        margin: 5px 0 0 0;
        color: #666;
        font-size: 0.9rem;
    }

    .dashboard-grid {
        display: grid;
        grid-template-columns: 1.5fr 1fr;
        gap: 25px;
    }

    @media (max-width: 1024px) {
        .dashboard-grid {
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

    .card-header h2 {
        margin: 0;
        font-size: 1.2rem;
        color: #333;
    }

    .badge {
        background: #e5e7eb;
        padding: 4px 12px;
        border-radius: 12px;
        font-size: 0.85rem;
        font-weight: 600;
        color: #6b7280;
    }

    .card-body {
        padding: 20px;
    }

    .empty-state {
        text-align: center;
        padding: 40px 20px;
        color: #9ca3af;
    }

    .appointments-list {
        display: flex;
        flex-direction: column;
        gap: 15px;
    }

    .appointment-item {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 15px;
        background: #f9fafb;
        border-radius: 8px;
        border-left: 3px solid var(--primary-color);
    }

    .appt-time {
        font-size: 1.1rem;
        font-weight: bold;
        color: var(--primary-color);
        min-width: 60px;
    }

    .appt-details {
        flex: 1;
    }

    .appt-details h4 {
        margin: 0 0 5px 0;
        color: #333;
    }

    .appt-type, .appt-phone {
        margin: 3px 0;
        font-size: 0.9rem;
        color: #666;
    }

    .appt-actions {
        display: flex;
        gap: 8px;
    }

    .btn-icon {
        width: 36px;
        height: 36px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: white;
        border: 1px solid #ddd;
        border-radius: 6px;
        text-decoration: none;
        font-size: 1.1rem;
        transition: all 0.2s;
    }

    .btn-icon:hover {
        background: var(--primary-color);
        border-color: var(--primary-color);
        transform: scale(1.1);
    }

    .upcoming-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .upcoming-item {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 12px;
        background: #f9fafb;
        border-radius: 8px;
    }

    .upcoming-date {
        background: var(--primary-color);
        color: white;
        padding: 8px 12px;
        border-radius: 6px;
        text-align: center;
        min-width: 50px;
    }

    .upcoming-date .day {
        display: block;
        font-size: 1.3rem;
        font-weight: bold;
    }

    .upcoming-date .month {
        display: block;
        font-size: 0.75rem;
        text-transform: uppercase;
    }

    .upcoming-info h4 {
        margin: 0 0 5px 0;
        color: #333;
    }

    .upcoming-info p {
        margin: 0;
        font-size: 0.9rem;
        color: #666;
    }

    .search-form {
        display: flex;
        gap: 10px;
    }

    .search-input {
        flex: 1;
        padding: 12px;
        border: 2px solid #e5e7eb;
        border-radius: 8px;
        font-size: 1rem;
    }

    .search-input:focus {
        outline: none;
        border-color: var(--primary-color);
    }

    .quick-actions {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
    }

    .action-btn {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 8px;
        padding: 20px;
        background: #f9fafb;
        border-radius: 8px;
        text-decoration: none;
        color: #333;
        transition: all 0.2s;
        border: 2px solid transparent;
    }

    .action-btn:hover {
        background: white;
        border-color: var(--primary-color);
        transform: translateY(-2px);
    }

    .action-icon {
        font-size: 2rem;
    }

    .patients-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .patient-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px;
        background: #f9fafb;
        border-radius: 8px;
    }

    .patient-avatar {
        width: 40px;
        height: 40px;
        background: var(--primary-color);
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 1.2rem;
    }

    .patient-info {
        flex: 1;
    }

    .patient-info h4 {
        margin: 0 0 3px 0;
        font-size: 0.95rem;
        color: #333;
    }

    .patient-info p {
        margin: 0;
        font-size: 0.85rem;
        color: #666;
    }

    .notifications-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .notification-item {
        display: flex;
        gap: 12px;
        padding: 12px;
        background: #fef3c7;
        border-radius: 8px;
        border-left: 3px solid #f59e0b;
    }

    .notif-icon {
        font-size: 1.5rem;
    }

    .notif-content h4 {
        margin: 0 0 5px 0;
        font-size: 0.95rem;
        color: #333;
    }

    .notif-content p {
        margin: 0 0 5px 0;
        font-size: 0.85rem;
        color: #666;
    }

    .notif-time {
        font-size: 0.75rem;
        color: #9ca3af;
    }

    .view-all {
        display: block;
        text-align: center;
        margin-top: 15px;
        color: var(--primary-color);
        text-decoration: none;
        font-weight: 600;
        font-size: 0.9rem;
    }

    .view-all:hover {
        text-decoration: underline;
    }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
