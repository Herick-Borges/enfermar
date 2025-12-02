<?php
$pageTitle = "Recuperar Senha";
require_once __DIR__ . '/includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
    
    $stmt = $pdo->prepare("SELECT id FROM tbUser WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user) {
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', time() + 3600); // 1 hour
        
        $stmt = $pdo->prepare("UPDATE tbUser SET reset_token = ?, reset_expires = ? WHERE id = ?");
        $stmt->execute([$token, $expires, $user['id']]);
        
        // Send Email
        require_once __DIR__ . '/includes/mail_helper.php';
        
        $resetLink = APP_URL . "/reset_password.php?token=" . $token;
        $subject = "Recuperação de Senha - Enfermar";
        $body = "
            <h2>Recuperação de Senha</h2>
            <p>Você solicitou a redefinição de sua senha.</p>
            <p>Clique no link abaixo para criar uma nova senha:</p>
            <p><a href='$resetLink'>$resetLink</a></p>
            <p>Este link expira em 1 hora.</p>
        ";
        
        if (MailHelper::send($email, $subject, $body)) {
            $success = "Um link de recuperação foi enviado para seu email.";
        } else {
            $error = "Erro ao enviar email. Tente novamente mais tarde.";
            // Fallback for dev environment: show link if email fails
            if (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false) {
                 $success .= " <br><small>(Dev Mode: <a href='$resetLink'>Link</a>)</small>";
            }
        }
    } else {
        $error = "Email não encontrado.";
    }
}
?>

<main class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <h2 class="text-center mb-4">Recuperar Senha</h2>
                        
                        <?php if (isset($success)): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php endif; ?>
                        
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" required>
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">Enviar Link</button>
                            </div>
                        </form>
                        <div class="text-center mt-3">
                            <a href="login.php">Voltar para Login</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
