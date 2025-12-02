<?php
$pageTitle = "Minha Agenda";
require_once __DIR__ . '/../includes/header.php';
requireLogin('doctor');

// Get Doctor ID
$stmt = $pdo->prepare("SELECT id FROM tbDoctor WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$doctor = $stmt->fetch();
$doctorId = $doctor['id'];

// Handle Status Update
if (isset($_POST['update_status'])) {
    try {
        $apptId = $_POST['appointment_id'];
        $newStatus = $_POST['status'];
        
        $stmt = $pdo->prepare("UPDATE tbAppointment SET status = ? WHERE id = ? AND doctor_id = ?");
        $stmt->execute([$newStatus, $apptId, $doctorId]);
        
        $success = "Status atualizado com sucesso.";
    } catch (PDOException $e) {
        $error = "Erro ao atualizar status.";
    }
}

// Fetch Appointments
try {
    $stmt = $pdo->prepare("
        SELECT a.*, p.full_name as patient_name, p.id as patient_id
        FROM tbAppointment a
        JOIN tbPatient p ON a.patient_id = p.id
        WHERE a.doctor_id = ?
        ORDER BY a.appointment_date ASC, a.appointment_time ASC
    ");
    $stmt->execute([$doctorId]);
    $appointments = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Erro ao carregar agenda.";
}
?>

<main>
    <div class="container">
        <div class="page-header">
            <h1>Minha Agenda</h1>
        </div>

        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (empty($appointments)): ?>
            <div class="empty-state">Nenhum agendamento encontrado.</div>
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
                            <h3><?php echo htmlspecialchars($appt['patient_name']); ?></h3>
                            <p class="type"><?php echo ucfirst($appt['appointment_type']); ?></p>
                            <div class="actions">
                                <a href="patient_details.php?id=<?php echo $appt['patient_id']; ?>" class="btn btn-sm btn-outline">Ver Prontuário</a>
                                
                                <?php if ($appt['status'] === 'scheduled'): ?>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="appointment_id" value="<?php echo $appt['id']; ?>">
                                        <input type="hidden" name="status" value="completed">
                                        <button type="submit" name="update_status" class="btn btn-sm btn-success">Concluir</button>
                                    </form>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="appointment_id" value="<?php echo $appt['id']; ?>">
                                        <input type="hidden" name="status" value="cancelled">
                                        <button type="submit" name="update_status" class="btn btn-sm btn-danger">Cancelar</button>
                                    </form>
                                <?php else: ?>
                                    <span class="status-badge status-<?php echo $appt['status']; ?>">
                                        <?php echo ucfirst($appt['status']); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<style>
    .appointment-list { display: flex; flex-direction: column; gap: 15px; }
    .appointment-card { display: flex; align-items: center; padding: 0; overflow: hidden; }
    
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
        align-self: stretch;
    }
    .date-box .day { font-size: 1.5rem; font-weight: bold; line-height: 1; }
    .date-box .month { font-size: 0.9rem; text-transform: uppercase; }
    .date-box .time { margin-top: 5px; font-size: 0.9rem; background: rgba(0,0,0,0.2); padding: 2px 6px; border-radius: 4px; }

    .details { padding: 15px; flex-grow: 1; }
    .details h3 { margin: 0 0 5px 0; font-size: 1.2rem; }
    .details .type { color: #666; margin-bottom: 10px; }
    
    .actions { display: flex; gap: 10px; align-items: center; }
    
    .btn-sm { padding: 5px 10px; font-size: 0.85rem; }
    .btn-success { background: #28a745; color: white; border: none; }
    .btn-danger { background: #dc3545; color: white; border: none; }
    
    .status-badge { padding: 4px 8px; border-radius: 4px; font-weight: bold; font-size: 0.85rem; }
    .status-completed { background: #e6f4ea; color: #1e7e34; }
    .status-cancelled { background: #fbe9e7; color: #c62828; }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
