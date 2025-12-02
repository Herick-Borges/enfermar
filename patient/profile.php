<?php
$pageTitle = "Meu Perfil";
require_once __DIR__ . '/../includes/header.php';
requireLogin('patient');

// Fetch patient data
try {
    $stmt = $pdo->prepare("
        SELECT p.*, u.email, u.username 
        FROM tbPatient p 
        JOIN tbUser u ON p.user_id = u.id 
        WHERE p.user_id = :user_id
    ");
    $stmt->execute([':user_id' => $_SESSION['user_id']]);
    $patient = $stmt->fetch();

    if (!$patient) {
        // First time login or data missing, redirect to edit profile to complete registration
        header('Location: edit_profile.php?msg=complete_profile');
        exit;
    }
} catch (PDOException $e) {
    error_log("Error fetching profile: " . $e->getMessage());
    $error = "Erro ao carregar perfil.";
}
?>

<main>
    <div class="container">
        <div class="profile-header">
            <h1>Meu Perfil</h1>
            <a href="edit_profile.php" class="btn btn-primary">Editar Perfil</a>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (isset($_GET['msg']) && $_GET['msg'] === 'updated'): ?>
            <div class="alert alert-success">Perfil atualizado com sucesso!</div>
        <?php endif; ?>

        <div class="profile-grid">
            <!-- Personal Info -->
            <div class="card">
                <h3>Informações Pessoais</h3>
                <div class="info-group">
                    <label>Nome Completo:</label>
                    <p><?php echo htmlspecialchars($patient['full_name']); ?></p>
                </div>
                <div class="info-group">
                    <label>Data de Nascimento:</label>
                    <p><?php echo date('d/m/Y', strtotime($patient['date_of_birth'])); ?></p>
                </div>
                <div class="info-group">
                    <label>Gênero:</label>
                    <p><?php echo ucfirst(htmlspecialchars($patient['gender'])); ?></p>
                </div>
                <div class="info-group">
                    <label>Telefone:</label>
                    <p><?php echo htmlspecialchars($patient['phone'] ?? 'Não informado'); ?></p>
                </div>
                <div class="info-group">
                    <label>Endereço:</label>
                    <p><?php echo nl2br(htmlspecialchars($patient['address'] ?? 'Não informado')); ?></p>
                </div>
            </div>

            <!-- Health Info -->
            <div class="card">
                <h3>Informações de Saúde</h3>
                <div class="info-group">
                    <label>Tipo Sanguíneo:</label>
                    <p class="highlight"><?php echo htmlspecialchars($patient['blood_type'] ?? 'Não informado'); ?></p>
                </div>
                <div class="info-group">
                    <label>Alergias:</label>
                    <p><?php echo nl2br(htmlspecialchars($patient['allergies'] ?? 'Nenhuma registrada')); ?></p>
                </div>
                <div class="info-group">
                    <label>Condições Crônicas:</label>
                    <p><?php echo nl2br(htmlspecialchars($patient['chronic_conditions'] ?? 'Nenhuma registrada')); ?></p>
                </div>
                <div class="info-group">
                    <label>Preferências de Saúde:</label>
                    <p><?php echo nl2br(htmlspecialchars($patient['health_preferences'] ?? 'Nenhuma registrada')); ?></p>
                </div>
            </div>

            <!-- Emergency Contact -->
            <div class="card">
                <h3>Contato de Emergência</h3>
                <div class="info-group">
                    <label>Nome:</label>
                    <p><?php echo htmlspecialchars($patient['emergency_contact_name'] ?? 'Não informado'); ?></p>
                </div>
                <div class="info-group">
                    <label>Telefone:</label>
                    <p><?php echo htmlspecialchars($patient['emergency_contact_phone'] ?? 'Não informado'); ?></p>
                </div>
            </div>

            <!-- Account Info -->
            <div class="card">
                <h3>Dados da Conta</h3>
                <div class="info-group">
                    <label>Usuário:</label>
                    <p><?php echo htmlspecialchars($patient['username']); ?></p>
                </div>
                <div class="info-group">
                    <label>E-mail:</label>
                    <p><?php echo htmlspecialchars($patient['email']); ?></p>
                </div>
            </div>
        </div>
    </div>
</main>

<style>
    .profile-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
    }
    
    .profile-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 20px;
    }

    .card {
        background: white;
        padding: 20px;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .card h3 {
        color: var(--primary-color);
        border-bottom: 1px solid #eee;
        padding-bottom: 10px;
        margin-bottom: 15px;
    }

    .info-group {
        margin-bottom: 15px;
    }

    .info-group label {
        font-weight: 600;
        color: #555;
        display: block;
        margin-bottom: 4px;
    }

    .info-group p {
        margin: 0;
        color: #333;
    }

    .highlight {
        font-weight: bold;
        color: var(--secondary-color);
    }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
