<?php
$pageTitle = "Meus Agendamentos";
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

// Fetch appointments
try {
    $stmt = $pdo->prepare("
        SELECT a.*, d.full_name as doctor_name, d.specialty 
        FROM tbAppointment a
        LEFT JOIN tbDoctor d ON a.doctor_id = d.id
        WHERE a.patient_id = ? 
        ORDER BY a.appointment_date DESC, a.appointment_time DESC
    ");
    $stmt->execute([$patient['id']]);
    $appointments = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Erro ao carregar agendamentos.";
}
?>

<main>
    <div class="container">
        <div class="page-header">
            <h1>Meus Agendamentos</h1>
            <a href="schedule.php" class="btn btn-primary">Agendar Nova Consulta</a>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (empty($appointments)): ?>
            <div class="empty-state">
                <p>Nenhum agendamento encontrado.</p>
            </div>
        <?php else: ?>
            <div class="appointment-list">
                <?php foreach ($appointments as $appt): ?>
                    <div class="card appointment-card <?php echo $appt['status']; ?>">
                        <div class="date-box">
                            <span class="day"><?php echo date('d', strtotime($appt['appointment_date'])); ?></span>
                            <span class="month"><?php echo date('M', strtotime($appt['appointment_date'])); ?></span>
                            <span class="time"><?php echo date('H:i', strtotime($appt['appointment_time'])); ?></span>
                        </div>
                        <div class="details">
                            <h3><?php echo htmlspecialchars($appt['appointment_type']); ?></h3>
                            <p class="doctor">
                                <?php echo $appt['doctor_name'] ? "Dr(a). " . htmlspecialchars($appt['doctor_name']) : htmlspecialchars($appt['healthcare_provider']); ?>
                            </p>
                            <p class="location"><small>📍 <?php echo htmlspecialchars($appt['location']); ?></small></p>
                            
                            <?php if ($appt['status'] !== 'scheduled'): ?>
                                <span class="status-badge status-<?php echo $appt['status']; ?>">
                                    <?php echo ucfirst($appt['status']); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<style>
    .appointment-list {
        display: flex;
        flex-direction: column;
        gap: 15px;
    }

    .appointment-card {
        display: flex;
        align-items: center;
        padding: 0;
        overflow: hidden;
    }

    .date-box {
        background: var(--primary-color);
        color: white;
        padding: 15px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-width: 80px;
        text-align: center;
    }

    .date-box .day { font-size: 1.5rem; font-weight: bold; line-height: 1; }
    .date-box .month { font-size: 0.9rem; text-transform: uppercase; }
    .date-box .time { margin-top: 5px; font-size: 0.9rem; background: rgba(0,0,0,0.2); padding: 2px 6px; border-radius: 4px; }

    .details {
        padding: 15px;
        flex-grow: 1;
    }

    .details h3 { margin: 0 0 5px 0; font-size: 1.2rem; }
    .details .doctor { margin: 0 0 5px 0; color: #555; font-weight: 500; }
    .details .location { margin: 0; color: #777; }

    .status-badge {
        display: inline-block;
        margin-top: 5px;
        padding: 3px 8px;
        border-radius: 4px;
        font-size: 0.8rem;
        font-weight: bold;
    }

    .status-completed { background: #e6f4ea; color: #1e7e34; }
    .status-cancelled { background: #fbe9e7; color: #c62828; }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
