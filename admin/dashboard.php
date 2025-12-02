<?php
$pageTitle = "Painel Administrativo";
require_once __DIR__ . '/../includes/header.php';
requireLogin('administrator');

// Fetch Stats
$stats = [];
try {
    $stats['users'] = $pdo->query("SELECT COUNT(*) FROM tbUser")->fetchColumn();
    $stats['patients'] = $pdo->query("SELECT COUNT(*) FROM tbPatient")->fetchColumn();
    $stats['doctors'] = $pdo->query("SELECT COUNT(*) FROM tbDoctor")->fetchColumn();
    $stats['appointments'] = $pdo->query("SELECT COUNT(*) FROM tbAppointment")->fetchColumn();
} catch (PDOException $e) {
    $error = "Erro ao carregar estatísticas.";
}
?>

<main>
    <div class="container" style="padding: 40px 0;">
        <h1>Painel Administrativo</h1>
        
        <div class="stats-grid">
            <div class="card stat-card">
                <h3>Usuários</h3>
                <p class="number"><?php echo $stats['users']; ?></p>
            </div>
            <div class="card stat-card">
                <h3>Pacientes</h3>
                <p class="number"><?php echo $stats['patients']; ?></p>
            </div>
            <div class="card stat-card">
                <h3>Médicos</h3>
                <p class="number"><?php echo $stats['doctors']; ?></p>
            </div>
            <div class="card stat-card">
                <h3>Consultas</h3>
                <p class="number"><?php echo $stats['appointments']; ?></p>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-md-8">
                <div class="card h-100">
                    <div class="card-body">
                        <h5 class="card-title">Consultas (Últimos 7 dias)</h5>
                        <canvas id="appointmentsChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100">
                    <div class="card-body">
                        <h5 class="card-title">Demografia (Gênero)</h5>
                        <canvas id="demographicsChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="dashboard-actions">
            <div class="card">
                <h3>Gestão de Usuários</h3>
                <p>Gerencie contas, bloqueie acessos e verifique permissões.</p>
                <a href="users.php" class="btn btn-primary">Gerenciar Usuários</a>
            </div>
            
            <div class="card">
                <h3>Logs do Sistema</h3>
                <p>Visualize logs de acesso e alterações.</p>
                <a href="logs.php" class="btn btn-secondary">Ver Logs</a>
            </div>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    fetch('api/stats.php')
        .then(response => response.json())
        .then(data => {
            // Appointments Chart
            new Chart(document.getElementById('appointmentsChart'), {
                type: 'line',
                data: {
                    labels: data.appointments.map(item => item.date),
                    datasets: [{
                        label: 'Consultas',
                        data: data.appointments.map(item => item.count),
                        borderColor: '#0d6efd',
                        tension: 0.1
                    }]
                }
            });

            // Demographics Chart
            new Chart(document.getElementById('demographicsChart'), {
                type: 'doughnut',
                data: {
                    labels: data.demographics.map(item => item.gender),
                    datasets: [{
                        data: data.demographics.map(item => item.count),
                        backgroundColor: ['#36a2eb', '#ff6384', '#ffcd56', '#4bc0c0']
                    }]
                }
            });
        });
});
</script>

<style>
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 40px;
    }

    .stat-card { text-align: center; padding: 20px; }
    .stat-card h3 { margin: 0; color: #666; font-size: 1rem; }
    .stat-card .number { font-size: 2.5rem; font-weight: bold; color: var(--primary-color); margin: 10px 0 0 0; }

    .dashboard-actions {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 20px;
    }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
