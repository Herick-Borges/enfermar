<?php
$pageTitle = "Verificação 2FA";
require_once __DIR__ . '/includes/header.php'; // Includes auth.php and session start
require_once __DIR__ . '/includes/totp_helper.php';

// Check if we are in a pending 2FA state
if (!isset($_SESSION['2fa_pending_user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = $_POST['code'];
    $userId = $_SESSION['2fa_pending_user_id'];
    
    // Fetch secret
    $stmt = $pdo->prepare("SELECT two_factor_secret, role, username FROM tbUser WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if ($user && TOTP::verify($user['two_factor_secret'], $code)) {
        // Success - Complete Login
        $_SESSION['user_id'] = $userId;
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_name'] = $user['username'];
        
        unset($_SESSION['2fa_pending_user_id']);
        
        switch ($user['role']) {
            case 'patient': header('Location: patient/dashboard.php'); break;
            case 'doctor': header('Location: doctor/dashboard.php'); break;
            case 'administrator': header('Location: admin/dashboard.php'); break;
            default: header('Location: index.php');
        }
        exit;
    } else {
        $error = "Código incorreto.";
    }
}
?>

<main class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="card shadow">
                    <div class="card-body p-4 text-center">
                        <h2 class="mb-3">Verificação de Segurança</h2>
                        <p>Digite o código do seu aplicativo autenticador.</p>
                        
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>

                        <form method="POST">
                            <div class="mb-3">
                                <input type="text" name="code" class="form-control text-center fs-3" maxlength="6" required autofocus placeholder="000000">
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Verificar</button>
                        </form>
                        
                        <div class="mt-3">
                            <a href="login.php" class="text-muted small">Voltar para Login</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
