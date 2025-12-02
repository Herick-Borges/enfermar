<?php
$pageTitle = "Meus Pacientes Aprovados";
require_once __DIR__ . '/../includes/header.php';
requireLogin('doctor');

$search = $_GET['search'] ?? '';

try {
    // Get Doctor ID
    $stmt = $pdo->prepare("SELECT id FROM tbDoctor WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $doctorId = $stmt->fetchColumn();

    // Get only APPROVED patients
    $sql = "SELECT p.*, u.email, a.granted_at
            FROM tbPatient p 
            JOIN tbUser u ON p.user_id = u.id 
            JOIN tbAuthorizedAccess a ON p.id = a.patient_id
            WHERE a.doctor_id = ? AND a.is_active = 1";
    
    $params = [$doctorId];
    if (!empty($search)) {
        $sql .= " AND (p.full_name LIKE ? OR u.email LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    $sql .= " ORDER BY p.full_name ASC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $patients = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $error = "Erro ao buscar pacientes.";
}
?>

<main>
    <div class="container">
        <div class="page-header">
            <h1>Meus Pacientes Aprovados</h1>
            <a href="patients.php" class="btn btn-secondary">Buscar Todos os Pacientes</a>
        </div>
        
        <form class="search-form mb-4" method="GET">
            <input type="text" name="search" placeholder="Buscar por nome ou email..." value="<?php echo htmlspecialchars($search); ?>" class="form-control">
            <button type="submit" class="btn btn-primary">Buscar</button>
        </form>

        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="patient-list">
            <?php if (empty($patients)): ?>
                <div class="empty-state">
                    <p>Você ainda não tem pacientes aprovados.</p>
                    <a href="patients.php" class="btn btn-primary">Buscar Pacientes</a>
                </div>
            <?php else: ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th>Idade</th>
                            <th>Gênero</th>
                            <th>Acesso desde</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($patients as $p): ?>
                            <?php
                            $dob = new DateTime($p['date_of_birth']);
                            $now = new DateTime();
                            $age = $now->diff($dob)->y;
                            ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($p['full_name']); ?></strong><br>
                                    <small><?php echo htmlspecialchars($p['email']); ?></small>
                                </td>
                                <td><?php echo $age; ?> anos</td>
                                <td><?php echo ucfirst($p['gender']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($p['granted_at'])); ?></td>
                                <td>
                                    <a href="patient_details.php?id=<?php echo $p['id']; ?>" class="btn btn-sm btn-primary">Ver Prontuário</a>
                                    <a href="create_record.php?patient_id=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline">Novo Registro</a>
                                    <a href="create_prescription.php?patient_id=<?php echo $p['id']; ?>" class="btn btn-sm btn-success">Nova Prescrição</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</main>

<style>
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
    }

    .search-form {
        display: flex;
        gap: 10px;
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

    .btn-sm {
        padding: 5px 10px;
        font-size: 0.85rem;
        margin-right: 5px;
    }

    .empty-state {
        text-align: center;
        padding: 60px 20px;
        background: #f8f9fa;
        border-radius: 8px;
    }

    .empty-state p {
        font-size: 1.1rem;
        color: #6c757d;
        margin-bottom: 20px;
    }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
