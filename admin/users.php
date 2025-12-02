<?php
$pageTitle = "Gestão de Usuários";
require_once __DIR__ . '/../includes/header.php';
requireLogin('administrator');

// Handle Actions
if (isset($_POST['action']) && isset($_POST['user_id'])) {
    try {
        $userId = $_POST['user_id'];
        $action = $_POST['action'];
        
        if ($action === 'block') {
            $stmt = $pdo->prepare("UPDATE tbUser SET status = 'locked', locked_until = '2099-12-31 23:59:59' WHERE id = ?");
            $stmt->execute([$userId]);
            $success = "Usuário bloqueado.";
        } elseif ($action === 'unblock') {
            $stmt = $pdo->prepare("UPDATE tbUser SET status = 'active', locked_until = NULL, failed_login_attempts = 0 WHERE id = ?");
            $stmt->execute([$userId]);
            $success = "Usuário desbloqueado.";
        }
    } catch (PDOException $e) {
        $error = "Erro ao executar ação.";
    }
}

// Fetch Users
$search = $_GET['search'] ?? '';
try {
    $sql = "SELECT id, username, email, role, status, created_at FROM tbUser WHERE 1=1";
    $params = [];
    
    if (!empty($search)) {
        $sql .= " AND (username LIKE ? OR email LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    $sql .= " ORDER BY created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Erro ao carregar usuários.";
}
?>

<main>
    <div class="container">
        <div class="page-header">
            <h1>Gestão de Usuários</h1>
            <form class="search-form" method="GET">
                <input type="text" name="search" placeholder="Buscar usuário..." value="<?php echo htmlspecialchars($search); ?>" class="form-control">
                <button type="submit" class="btn btn-primary">Buscar</button>
            </form>
        </div>

        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <div class="card">
            <table class="table">
                <thead>
                    <tr>
                        <th>Usuário</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Cadastro</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($u['username']); ?></strong><br>
                                <small><?php echo htmlspecialchars($u['email']); ?></small>
                            </td>
                            <td><span class="badge badge-role"><?php echo ucfirst($u['role']); ?></span></td>
                            <td>
                                <span class="badge badge-<?php echo $u['status']; ?>">
                                    <?php echo ucfirst($u['status']); ?>
                                </span>
                            </td>
                            <td><?php echo date('d/m/Y', strtotime($u['created_at'])); ?></td>
                            <td>
                                <?php if ($u['id'] != $_SESSION['user_id']): // Prevent self-lock ?>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                        <?php if ($u['status'] === 'active'): ?>
                                            <input type="hidden" name="action" value="block">
                                            <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Bloquear usuário?')">Bloquear</button>
                                        <?php else: ?>
                                            <input type="hidden" name="action" value="unblock">
                                            <button type="submit" class="btn btn-sm btn-success">Desbloquear</button>
                                        <?php endif; ?>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<style>
    .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
    .search-form { display: flex; gap: 10px; }
    
    .table { width: 100%; border-collapse: collapse; }
    .table th, .table td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
    
    .badge { padding: 4px 8px; border-radius: 4px; font-size: 0.8rem; font-weight: bold; }
    .badge-role { background: #e3f2fd; color: #1565c0; }
    .badge-active { background: #e6f4ea; color: #1e7e34; }
    .badge-locked { background: #fbe9e7; color: #c62828; }
    
    .btn-sm { padding: 4px 8px; font-size: 0.8rem; }
    .btn-danger { background: #dc3545; color: white; border: none; }
    .btn-success { background: #28a745; color: white; border: none; }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
