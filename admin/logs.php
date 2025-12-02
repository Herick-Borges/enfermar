<?php
$pageTitle = "Logs de Auditoria";
require_once __DIR__ . '/../includes/header.php';
requireLogin('administrator');

try {
    $stmt = $pdo->query("
        SELECT l.*, u.username, p.full_name as patient_name 
        FROM tbAccessLog l
        JOIN tbUser u ON l.user_id = u.id
        JOIN tbPatient p ON l.patient_id = p.id
        ORDER BY l.accessed_at DESC
        LIMIT 100
    ");
    $logs = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Erro ao carregar logs.";
}
?>

<main>
    <div class="container">
        <div class="page-header">
            <h1>Logs de Auditoria</h1>
        </div>

        <div class="card">
            <table class="table">
                <thead>
                    <tr>
                        <th>Data/Hora</th>
                        <th>Usuário</th>
                        <th>Ação</th>
                        <th>Recurso</th>
                        <th>Paciente Afetado</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><?php echo date('d/m/Y H:i:s', strtotime($log['accessed_at'])); ?></td>
                            <td><?php echo htmlspecialchars($log['username']); ?></td>
                            <td><span class="badge"><?php echo strtoupper($log['action']); ?></span></td>
                            <td><?php echo $log['resource_type'] . " #" . $log['resource_id']; ?></td>
                            <td><?php echo htmlspecialchars($log['patient_name']); ?></td>
                            <td><?php echo htmlspecialchars($log['ip_address']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<style>
    .table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
    .table th, .table td { padding: 10px; text-align: left; border-bottom: 1px solid #eee; }
    .badge { background: #eee; padding: 2px 6px; border-radius: 4px; font-weight: bold; }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
