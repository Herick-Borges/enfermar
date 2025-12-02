<?php
$pageTitle = "Agendar Consulta";
require_once __DIR__ . '/../includes/header.php';
requireLogin('patient');

// Fetch Doctors
try {
    $stmt = $pdo->query("SELECT * FROM tbDoctor ORDER BY full_name ASC");
    $doctors = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Erro ao carregar médicos.";
}

// Handle Scheduling
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $doctorId = $_POST['doctor_id'];
        $date = $_POST['date'];
        $time = $_POST['time'];
        $type = $_POST['type'];
        
        // Basic validation: Check if slot is taken
        $stmt = $pdo->prepare("SELECT id FROM tbAppointment WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ? AND status != 'cancelled'");
        $stmt->execute([$doctorId, $date, $time]);
        
        if ($stmt->fetch()) {
            $error = "Este horário já está ocupado.";
        } else {
            // Get Patient ID
            $stmt = $pdo->prepare("SELECT id FROM tbPatient WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $patientId = $stmt->fetchColumn();
            
            // Insert Appointment
            $stmt = $pdo->prepare("INSERT INTO tbAppointment (patient_id, doctor_id, appointment_date, appointment_time, healthcare_provider, appointment_type, status) 
                VALUES (?, ?, ?, ?, 'Clínica Enfermar', ?, 'scheduled')");
            $stmt->execute([$patientId, $doctorId, $date, $time, $type]);
            
            header("Location: appointments.php?msg=scheduled");
            exit;
        }
    } catch (PDOException $e) {
        $error = "Erro ao agendar: " . $e->getMessage();
    }
}
?>

<main>
    <div class="container">
        <div class="page-header">
            <h1>Agendar Nova Consulta</h1>
            <a href="appointments.php" class="btn btn-secondary">Voltar</a>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="card" style="max-width: 600px; margin: 0 auto;">
            <form method="POST">
                <div class="form-group">
                    <label>Médico</label>
                    <select name="doctor_id" class="form-control" required>
                        <option value="">Selecione um médico...</option>
                        <?php foreach ($doctors as $d): ?>
                            <option value="<?php echo $d['id']; ?>">
                                Dr(a). <?php echo htmlspecialchars($d['full_name']); ?> - <?php echo htmlspecialchars($d['specialty']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="form-group">
                        <label>Data</label>
                        <input type="date" name="date" class="form-control" min="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Horário</label>
                        <select name="time" class="form-control" required>
                            <option value="08:00">08:00</option>
                            <option value="09:00">09:00</option>
                            <option value="10:00">10:00</option>
                            <option value="11:00">11:00</option>
                            <option value="14:00">14:00</option>
                            <option value="15:00">15:00</option>
                            <option value="16:00">16:00</option>
                            <option value="17:00">17:00</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Tipo de Consulta</label>
                    <select name="type" class="form-control" required>
                        <option value="consultation">Consulta de Rotina</option>
                        <option value="follow_up">Retorno</option>
                        <option value="exam">Exame</option>
                    </select>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-large" style="width: 100%;">Confirmar Agendamento</button>
                </div>
            </form>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
