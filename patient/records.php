<?php
$pageTitle = "Prontuário Eletrônico";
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

// Fetch records
try {
    $stmt = $pdo->prepare("
        SELECT r.*, d.full_name as doctor_name 
        FROM tbHealthRecord r
        LEFT JOIN tbDoctor d ON r.doctor_id = d.id
        WHERE r.patient_id = ? 
        ORDER BY r.record_date DESC
    ");
    $stmt->execute([$patient['id']]);
    $records = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Erro ao carregar prontuário.";
}
?>

<main>
    <div class="container">
        <div class="page-header">
            <h1>Prontuário Eletrônico</h1>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (empty($records)): ?>
            <div class="empty-state">
                <p>Nenhum registro médico encontrado.</p>
            </div>
        <?php else: ?>
            <div class="timeline">
                <?php foreach ($records as $record): ?>
                    <div class="timeline-item">
                        <div class="timeline-date">
                            <?php echo date('d/m/Y', strtotime($record['record_date'])); ?>
                        </div>
                        <div class="timeline-content card">
                            <div class="record-header">
                                <h3><?php echo htmlspecialchars($record['title']); ?></h3>
                                <span class="record-type type-<?php echo $record['record_type']; ?>">
                                    <?php echo ucfirst($record['record_type']); ?>
                                </span>
                            </div>
                            <p class="record-meta">
                                <?php if ($record['doctor_name']): ?>
                                    Dr(a). <?php echo htmlspecialchars($record['doctor_name']); ?>
                                <?php else: ?>
                                    Registrado por sistema
                                <?php endif; ?>
                            </p>
                            <div class="record-body">
                                <?php echo nl2br(htmlspecialchars($record['description'])); ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<style>
    .timeline {
        position: relative;
        max-width: 800px;
        margin: 0 auto;
    }

    .timeline::before {
        content: '';
        position: absolute;
        top: 0;
        bottom: 0;
        left: 20px;
        width: 2px;
        background: #ddd;
    }

    .timeline-item {
        position: relative;
        margin-bottom: 30px;
        padding-left: 50px;
    }

    .timeline-date {
        position: absolute;
        left: 0;
        top: 0;
        width: 40px;
        font-size: 0.8rem;
        font-weight: bold;
        color: #777;
        text-align: center;
        background: white;
        padding: 5px 0;
        border: 2px solid var(--primary-color);
        border-radius: 4px;
        z-index: 1;
    }

    .record-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 10px;
    }

    .record-header h3 {
        margin: 0;
        font-size: 1.2rem;
        color: #333;
    }

    .record-type {
        font-size: 0.8rem;
        padding: 2px 8px;
        border-radius: 12px;
        background: #eee;
        color: #555;
    }

    .type-diagnosis { background: #ffebee; color: #c62828; }
    .type-prescription { background: #e3f2fd; color: #1565c0; }
    .type-exam_result { background: #e8f5e9; color: #2e7d32; }

    .record-meta {
        font-size: 0.9rem;
        color: #777;
        margin-bottom: 10px;
        font-style: italic;
    }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
