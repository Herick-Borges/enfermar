<?php
$pageTitle = "Solicitações de Acesso";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/notification_helper.php';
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

// Handle approval/denial
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $accessId = $_POST['access_id'] ?? '';
    
    if ($action && $accessId) {
        try {
            // Get doctor info before updating
            $stmt = $pdo->prepare("
                SELECT d.full_name, d.user_id, a.doctor_id
                FROM tbAuthorizedAccess a
                JOIN tbDoctor d ON a.doctor_id = d.id
                WHERE a.id = ? AND a.patient_id = ?
            ");
            $stmt->execute([$accessId, $patientId]);
            $doctor = $stmt->fetch();
            
            if ($doctor) {
                if ($action === 'approve') {
                    // Approve access
                    $stmt = $pdo->prepare("UPDATE tbAuthorizedAccess SET is_active = 1, granted_at = NOW() WHERE id = ?");
                    $stmt->execute([$accessId]);
                    
                    // Notify doctor
                    notifyAccessApproved($pdo, $doctor['user_id'], $_SESSION['user_name']);
                    
                    $success = "Acesso aprovado para Dr(a). " . htmlspecialchars($doctor['full_name']);
                } elseif ($action === 'deny') {
                    // Deny and delete access request
                    $stmt = $pdo->prepare("DELETE FROM tbAuthorizedAccess WHERE id = ?");
                    $stmt->execute([$accessId]);
                    
                    // Notify doctor
                    notifyAccessDenied($pdo, $doctor['user_id'], $_SESSION['user_name']);
                    
                    $success = "Acesso negado para Dr(a). " . htmlspecialchars($doctor['full_name']);
                }
                
                // Mark notification as read
                $stmt = $pdo->prepare("
                    UPDATE tbNotification 
                    SET status = 'read', read_at = NOW() 
                    WHERE user_id = ? 
                    AND notification_type = 'access_request' 
                    AND JSON_EXTRACT(metadata, '$.doctor_id') = ?
                ");
                $stmt->execute([$_SESSION['user_id'], $doctor['doctor_id']]);
            }
        } catch (PDOException $e) {
            $error = "Erro ao processar solicitação: " . $e->getMessage();
        }
    }
}

// Get pending access requests
try {
    $stmt = $pdo->prepare("
        SELECT 
            a.id as access_id,
            a.created_at,
            d.full_name as doctor_name,
            d.license_number,
            d.specialty,
            u.email as doctor_email
        FROM tbAuthorizedAccess a
        JOIN tbDoctor d ON a.doctor_id = d.id
        JOIN tbUser u ON d.user_id = u.id
        WHERE a.patient_id = ? AND a.is_active = 0
        ORDER BY a.created_at DESC
    ");
    $stmt->execute([$patientId]);
    $requests = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Erro ao carregar solicitações.";
    $requests = [];
}

// Get approved accesses
try {
    $stmt = $pdo->prepare("
        SELECT 
            a.id as access_id,
            a.granted_at,
            a.access_level,
            d.full_name as doctor_name,
            d.license_number,
            d.specialty
        FROM tbAuthorizedAccess a
        JOIN tbDoctor d ON a.doctor_id = d.id
        WHERE a.patient_id = ? AND a.is_active = 1
        ORDER BY a.granted_at DESC
    ");
    $stmt->execute([$patientId]);
    $approved = $stmt->fetchAll();
} catch (PDOException $e) {
    $approved = [];
}
?>

<main>
    <div class="container">
        <h1>Gerenciar Acesso ao Prontuário</h1>
        
        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <!-- Pending Requests -->
        <div class="section">
            <h2>Solicitações Pendentes</h2>
            
            <?php if (empty($requests)): ?>
                <p class="empty-state">Nenhuma solicitação pendente.</p>
            <?php else: ?>
                <div class="requests-grid">
                    <?php foreach ($requests as $req): ?>
                        <div class="request-card">
                            <div class="card-header">
                                <h3><?php echo htmlspecialchars($req['doctor_name']); ?></h3>
                                <span class="badge badge-warning">Pendente</span>
                            </div>
                            <div class="card-body">
                                <p><strong>CRM:</strong> <?php echo htmlspecialchars($req['license_number']); ?></p>
                                <p><strong>Especialidade:</strong> <?php echo htmlspecialchars($req['specialty'] ?? 'Não especificada'); ?></p>
                                <p><strong>Email:</strong> <?php echo htmlspecialchars($req['doctor_email']); ?></p>
                                <p><strong>Solicitado em:</strong> <?php echo date('d/m/Y H:i', strtotime($req['created_at'])); ?></p>
                            </div>
                            <div class="card-footer">
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="access_id" value="<?php echo $req['access_id']; ?>">
                                    <input type="hidden" name="action" value="approve">
                                    <button type="submit" class="btn btn-success">✓ Aprovar</button>
                                </form>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="access_id" value="<?php echo $req['access_id']; ?>">
                                    <input type="hidden" name="action" value="deny">
                                    <button type="submit" class="btn btn-danger" onclick="return confirm('Tem certeza que deseja negar o acesso?')">✗ Negar</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Approved Accesses -->
        <div class="section mt-5">
            <h2>Médicos com Acesso Aprovado</h2>
            
            <?php if (empty($approved)): ?>
                <p class="empty-state">Nenhum médico tem acesso ao seu prontuário.</p>
            <?php else: ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Médico</th>
                            <th>CRM</th>
                            <th>Especialidade</th>
                            <th>Nível de Acesso</th>
                            <th>Aprovado em</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($approved as $app): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($app['doctor_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($app['license_number']); ?></td>
                                <td><?php echo htmlspecialchars($app['specialty'] ?? 'Não especificada'); ?></td>
                                <td>
                                    <span class="badge badge-info">
                                        <?php echo $app['access_level'] === 'write' ? 'Leitura e Escrita' : 'Somente Leitura'; ?>
                                    </span>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($app['granted_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</main>

<style>
    .section {
        margin-bottom: 40px;
    }

    .requests-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
        gap: 20px;
    }

    .request-card {
        background: white;
        border: 2px solid #ffc107;
        border-radius: 8px;
        overflow: hidden;
    }

    .card-header {
        background: #fff3cd;
        padding: 15px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .card-header h3 {
        margin: 0;
        font-size: 1.1rem;
    }

    .card-body {
        padding: 15px;
    }

    .card-body p {
        margin-bottom: 8px;
    }

    .card-footer {
        padding: 15px;
        background: #f8f9fa;
        display: flex;
        gap: 10px;
    }

    .badge {
        padding: 4px 8px;
        border-radius: 12px;
        font-size: 0.8rem;
        font-weight: bold;
    }

    .badge-warning {
        background-color: #ffc107;
        color: #000;
    }

    .badge-info {
        background-color: #17a2b8;
        color: white;
    }

    .btn-success {
        background-color: #28a745;
        color: white;
    }

    .btn-danger {
        background-color: #dc3545;
        color: white;
    }

    .table {
        width: 100%;
        border-collapse: collapse;
        background: white;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    }

    .table th, .table td {
        padding: 15px;
        text-align: left;
        border-bottom: 1px solid #eee;
    }

    .table th {
        background-color: #f8f9fa;
        font-weight: 600;
    }

    .empty-state {
        text-align: center;
        padding: 40px;
        background: #f8f9fa;
        border-radius: 8px;
        color: #6c757d;
    }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
