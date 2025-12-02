<?php
$pageTitle = "Buscar";
require_once __DIR__ . '/../includes/header.php';

// Allow both doctors and patients to access this page
requireLogin();

$search = $_GET['search'] ?? '';
$loggedUserRole = getCurrentRole();

try {
    if ($loggedUserRole === 'doctor') {
        // DOCTORS see only PATIENTS
        $stmt = $pdo->prepare("SELECT id, full_name FROM tbDoctor WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $doctor = $stmt->fetch();
        $doctorId = $doctor['id'];

        $sql = "SELECT 
                    p.*, 
                    u.email,
                    a.id as access_id,
                    a.is_active
                FROM tbPatient p 
                JOIN tbUser u ON p.user_id = u.id 
                LEFT JOIN tbAuthorizedAccess a ON p.id = a.patient_id AND a.doctor_id = ?
                WHERE u.role = 'patient' 
                AND u.id != ?
                -- Explicitly exclude anyone who is in tbDoctor, just in case
                AND u.id NOT IN (SELECT user_id FROM tbDoctor)";
        
        $params = [$doctorId, $_SESSION['user_id']];
        if (!empty($search)) {
            $sql .= " AND (p.full_name LIKE ? OR u.email LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        
        $sql .= " ORDER BY p.full_name ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $results = $stmt->fetchAll();
        
    } else {
        // PATIENTS see only DOCTORS
        $stmt = $pdo->prepare("SELECT id FROM tbPatient WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $patient = $stmt->fetch();
        $patientId = $patient['id'] ?? null;

        $sql = "SELECT 
                    d.id,
                    d.full_name,
                    d.license_number,
                    d.specialty,
                    u.email,
                    a.id as access_id,
                    a.is_active
                FROM tbDoctor d
                JOIN tbUser u ON d.user_id = u.id 
                LEFT JOIN tbAuthorizedAccess a ON ? IS NOT NULL AND a.patient_id = ? AND a.doctor_id = d.id
                WHERE u.role = 'doctor'
                AND u.id != ?
                AND NOT EXISTS (SELECT 1 FROM tbPatient p WHERE p.user_id = u.id)";
        
        $params = [$patientId, $patientId, $_SESSION['user_id']];
        if (!empty($search)) {
            $sql .= " AND (d.full_name LIKE ? OR u.email LIKE ? OR d.specialty LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        
        $sql .= " ORDER BY d.full_name ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $results = $stmt->fetchAll();
    }
    
} catch (PDOException $e) {
    $error = "Erro: " . $e->getMessage();
}
?>

<main>
    <div class="container">
        <div class="page-header">
            <h1><?php echo $loggedUserRole === 'doctor' ? 'Buscar Pacientes' : 'Buscar Médicos'; ?></h1>
            <a href="<?php echo $loggedUserRole === 'doctor' ? 'patients_approved.php' : 'dashboard.php'; ?>" class="btn btn-secondary">
                <?php echo $loggedUserRole === 'doctor' ? 'Meus Pacientes' : 'Voltar'; ?>
            </a>
        </div>
        
        <form class="search-form" method="GET">
            <input type="text" name="search" placeholder="<?php echo $loggedUserRole === 'doctor' ? 'Nome ou email do paciente...' : 'Nome, email ou especialidade...'; ?>" value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="btn btn-primary">Buscar</button>
        </form>

        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="info-banner">
            <p>ℹ️ Você está visualizando apenas <strong><?php echo $loggedUserRole === 'doctor' ? 'pacientes' : 'médicos'; ?></strong>. 
            <?php echo $loggedUserRole === 'doctor' ? 'Médicos não podem se vincular a outros médicos.' : 'Pacientes não podem se vincular a outros pacientes.'; ?></p>
        </div>

        <?php if ($loggedUserRole === 'doctor'): ?>
            <!-- DOCTOR VIEW -->
            <?php if (empty($results)): ?>
                <div class="empty-state"><p>Nenhum paciente encontrado.</p></div>
            <?php else: ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th>Email</th>
                            <th>Idade</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($results as $p): ?>
                            <?php
                            $age = (new DateTime($p['date_of_birth']))->diff(new DateTime())->y;
                            if ($p['access_id'] && $p['is_active'] == 1) {
                                $status = '<span class="badge badge-success">✓ Aprovado</span>';
                                $action = '<a href="patient_details.php?id=' . $p['id'] . '" class="btn btn-sm btn-primary">Ver Prontuário</a>';
                            } elseif ($p['access_id']) {
                                $status = '<span class="badge badge-warning">⏳ Pendente</span>';
                                $action = '<button class="btn btn-sm btn-secondary" disabled>Aguardando...</button>';
                            } else {
                                $status = '<span class="badge badge-default">Sem Acesso</span>';
                                $action = '<a href="link_patient.php?patient_id=' . $p['id'] . '" class="btn btn-sm btn-success">Solicitar Acesso</a>';
                            }
                            ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($p['full_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($p['email']); ?></td>
                                <td><?php echo $age; ?> anos</td>
                                <td><?php echo $status; ?></td>
                                <td><?php echo $action; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>

        <?php else: ?>
            <!-- PATIENT VIEW -->
            <?php if (empty($results)): ?>
                <div class="empty-state"><p>Nenhum médico encontrado.</p></div>
            <?php else: ?>
                <div class="doctors-grid">
                    <?php foreach ($results as $d): ?>
                        <div class="doctor-card <?php echo $d['access_id'] && $d['is_active'] ? 'approved' : ($d['access_id'] ? 'pending' : ''); ?>">
                            <div class="doctor-avatar"><?php echo strtoupper(substr($d['full_name'], 0, 1)); ?></div>
                            <h3><?php echo htmlspecialchars($d['full_name']); ?></h3>
                            <p class="specialty"><?php echo htmlspecialchars($d['specialty'] ?? 'Medicina Geral'); ?></p>
                            <p class="crm">CRM: <?php echo htmlspecialchars($d['license_number']); ?></p>
                            <p class="email">📧 <?php echo htmlspecialchars($d['email']); ?></p>
                            <div class="status">
                                <?php
                                if ($d['access_id'] && $d['is_active']) {
                                    echo '<span class="badge badge-success">✓ Acesso Concedido</span>';
                                } elseif ($d['access_id']) {
                                    echo '<span class="badge badge-warning">⏳ Pendente</span>';
                                } else {
                                    echo '<span class="badge badge-default">Sem Vínculo</span>';
                                }
                                ?>
                            </div>
                            <div class="actions">
                                <?php if (!$d['access_id']): ?>
                                    <a href="link_patient.php?doctor_id=<?php echo $d['id']; ?>" class="btn btn-primary">Solicitar Acesso</a>
                                <?php elseif (!$d['is_active']): ?>
                                    <button class="btn btn-secondary" disabled>Aguardando</button>
                                <?php else: ?>
                                    <span class="text-success">✓ Médico autorizado</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</main>

<style>
    .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
    .search-form { display: flex; gap: 10px; margin-bottom: 20px; }
    .search-form input { flex: 1; padding: 12px; border: 2px solid #e5e7eb; border-radius: 8px; }
    .info-banner { background: #e7f3ff; border-left: 4px solid #0d6efd; padding: 15px 20px; margin-bottom: 20px; border-radius: 4px; }
    .info-banner p { margin: 0; color: #004085; }
    .table { width: 100%; background: white; border-collapse: collapse; box-shadow: 0 2px 8px rgba(0,0,0,0.1); border-radius: 8px; overflow: hidden; }
    .table th, .table td { padding: 15px; text-align: left; border-bottom: 1px solid #eee; }
    .table th { background: #f8f9fa; font-weight: 600; }
    .badge { padding: 4px 10px; border-radius: 12px; font-size: 0.85rem; font-weight: 600; }
    .badge-success { background: #d1fae5; color: #065f46; }
    .badge-warning { background: #fef3c7; color: #92400e; }
    .badge-default { background: #e5e7eb; color: #6b7280; }
    .btn-sm { padding: 6px 12px; font-size: 0.875rem; margin-right: 5px; }
    .doctors-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; }
    .doctor-card { background: white; border-radius: 12px; padding: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); border: 2px solid #e5e7eb; transition: all 0.3s; }
    .doctor-card:hover { transform: translateY(-4px); box-shadow: 0 4px 16px rgba(0,0,0,0.15); }
    .doctor-card.approved { border-color: #10b981; }
    .doctor-card.pending { border-color: #f59e0b; }
    .doctor-avatar { width: 60px; height: 60px; background: linear-gradient(135deg, var(--primary-color), #667eea); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; font-weight: bold; margin-bottom: 15px; }
    .doctor-card h3 { margin: 0 0 8px 0; color: #333; }
    .specialty { color: var(--primary-color) !important; font-weight: 600; margin: 5px 0; }
    .crm, .email { font-size: 0.85rem; color: #888; margin: 5px 0; }
    .doctor-card .status { margin: 15px 0; }
    .doctor-card .actions { margin-top: 15px; }
    .empty-state { text-align: center; padding: 60px 20px; background: #f9fafb; border-radius: 8px; color: #9ca3af; }
    .text-success { color: #10b981; font-weight: 600; }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
