<?php
$pageTitle = "Configurar 2FA";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/totp_helper.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['user_id'];
$secret = $_SESSION['2fa_secret_temp'] ?? TOTP::generateSecret();
$_SESSION['2fa_secret_temp'] = $secret;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = $_POST['code'];
    if (TOTP::verify($secret, $code)) {
        // Save secret and enable 2FA
        $stmt = $pdo->prepare("UPDATE tbUser SET two_factor_secret = ?, two_factor_enabled = 1 WHERE id = ?");
        $stmt->execute([$secret, $userId]);
        
        unset($_SESSION['2fa_secret_temp']);
        $_SESSION['flash_message'] = "Autenticação de dois fatores ativada com sucesso!";
        $_SESSION['flash_type'] = "success";
        
        // Redirect based on role
        $role = getCurrentRole();
        header("Location: $role/dashboard.php");
        exit;
    } else {
        $error = "Código inválido. Tente novamente.";
    }
}

$qrCodeUrl = TOTP::getQRCodeUrl($_SESSION['user_name'], $secret);
?>

<main class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow">
                    <div class="card-body text-center">
                        <h2 class="mb-4">Configurar Autenticação de Dois Fatores</h2>
                        <p>Escaneie o QR Code abaixo com seu aplicativo autenticador (Google Authenticator, Authy, etc).</p>
                        
                        <img src="<?php echo $qrCodeUrl; ?>" alt="QR Code" class="img-fluid mb-4 border p-2">
                        
                        <p class="text-muted">Ou digite o código manualmente: <strong><?php echo $secret; ?></strong></p>
                        
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>

                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Digite o código de 6 dígitos gerado pelo app:</label>
                                <input type="text" name="code" class="form-control text-center fs-4" maxlength="6" required autocomplete="off">
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Verificar e Ativar</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
