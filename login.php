<?php
$pageTitle = "Login";
require_once __DIR__ . '/includes/header.php';

// Handle Login Logic
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        $error = "Preencha todos os campos.";
    } else {
        $user = authenticateUser($pdo, $email, $password);
        
        if ($user && !isset($user['error'])) {
            if ($user['two_factor_enabled']) {
                $_SESSION['2fa_pending_user_id'] = $user['id'];
                header('Location: 2fa_verify.php');
                exit;
            }

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_name'] = $user['username'];
            
            switch ($user['role']) {
                case 'patient': header('Location: patient/dashboard.php'); break;
                case 'doctor': header('Location: doctor/dashboard.php'); break;
                case 'administrator': header('Location: admin/dashboard.php'); break;
                default: header('Location: index.php');
            }
            exit;
        } elseif (isset($user['error'])) {
            $error = $user['error'];
        } else {
            $error = "E-mail ou senha incorretos.";
        }
    }
}
?>

<main class="d-flex align-items-center min-vh-100 py-5" style="background-color: #f0f2f5;">
    <div class="container">
        <div class="row justify-content-center box-shadow-lg rounded-4 overflow-hidden bg-white" style="box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
            <!-- Image Side -->
            <div class="col-md-6 d-none d-md-block p-0" style="background-image: url('https://images.unsplash.com/photo-1505751172876-fa1923c5c528?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80'); background-size: cover; background-position: center;">
                <div class="h-100 w-100" style="background: rgba(13, 110, 253, 0.4);"></div>
            </div>
            
            <!-- Form Side -->
            <div class="col-md-6 p-5">
                <div class="text-center mb-4">
                    <h2 class="fw-bold text-primary">Bem-vindo de volta</h2>
                    <p class="text-muted">Acesse sua conta Enfermar</p>
                </div>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <form action="login.php" method="POST">
                    <div class="mb-3">
                        <label for="email" class="form-label">E-mail</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-envelope"></i></span>
                            <input type="email" name="email" id="email" class="form-control" placeholder="seu@email.com" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Senha</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-lock"></i></span>
                            <input type="password" name="password" id="password" class="form-control" placeholder="Sua senha" required>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="remember">
                            <label class="form-check-label small" for="remember">Lembrar-me</label>
                        </div>
                        <a href="forgot_password.php" class="small text-decoration-none">Esqueceu a senha?</a>
                    </div>

                    <div class="d-grid mb-4">
                        <button type="submit" class="btn btn-primary btn-lg">Entrar</button>
                    </div>

                    <div class="text-center">
                        <p class="mb-0 text-muted">Não tem uma conta? <a href="public/cadastro.php" class="fw-bold text-decoration-none">Cadastre-se</a></p>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
