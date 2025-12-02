<?php
require_once __DIR__ . '/auth.php';
initSession();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?>Enfermar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/css/estilos.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&family=Open+Sans:wght@400;600&display=swap" rel="stylesheet">
    <style>
        /* Custom Overrides */
        body { font-family: 'Open Sans', sans-serif; background-color: #f8f9fa; }
        h1, h2, h3, h4, h5, h6 { font-family: 'Roboto', sans-serif; }
        .main-header { background: white; box-shadow: 0 2px 4px rgba(0,0,0,0.1); padding: 15px 0; }
        .nav-link { color: #333; font-weight: 500; }
        .nav-link:hover { color: var(--bs-primary); }
        .badge-count { position: absolute; top: 0; right: 0; transform: translate(50%, -50%); }
    </style>
</head>
<body>
    <header class="main-header sticky-top">
        <nav class="navbar navbar-expand-lg navbar-light">
            <div class="container">
                <a class="navbar-brand fw-bold text-primary" href="<?php echo APP_URL; ?>/index.php" style="font-size: 1.5rem;">
                    <i class="bi bi-heart-pulse-fill"></i> Enfermar
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
                    <ul class="navbar-nav align-items-center">
                        <?php if (isLoggedIn()): ?>
                            <?php 
                            $role = getCurrentRole();
                            $dashboardLink = APP_URL . "/$role/dashboard.php";
                            
                            // Get unread count
                            require_once __DIR__ . '/system_helper.php';
                            $unread = count(getUnreadNotifications($_SESSION['user_id']));
                            ?>
                            <li class="nav-item"><a class="nav-link" href="<?php echo $dashboardLink; ?>">Dashboard</a></li>
                            <li class="nav-item position-relative">
                                <a class="nav-link" href="<?php echo APP_URL; ?>/notifications.php">
                                    <i class="bi bi-bell"></i>
                                    <?php if ($unread > 0): ?>
                                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                            <?php echo $unread; ?>
                                        </span>
                                    <?php endif; ?>
                                </a>
                            </li>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                                    <?php
                                    // Fetch profile picture
                                    $stmt = $pdo->prepare("SELECT profile_picture FROM tbUser WHERE id = ?");
                                    $stmt->execute([$_SESSION['user_id']]);
                                    $userPic = $stmt->fetchColumn();
                                    
                                    if ($userPic && file_exists(__DIR__ . '/../uploads/avatars/' . $userPic)) {
                                        echo '<img src="' . APP_URL . '/uploads/avatars/' . $userPic . '" alt="Profile" class="rounded-circle me-2" style="width: 30px; height: 30px; object-fit: cover;">';
                                    } else {
                                        echo '<i class="bi bi-person-circle me-2" style="font-size: 1.5rem;"></i>';
                                    }
                                    ?>
                                    <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Usuário'); ?>
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><a class="dropdown-item" href="<?php echo APP_URL; ?>/<?php echo $role; ?>/edit_profile.php">Meu Perfil</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item text-danger" href="<?php echo APP_URL; ?>/logout.php">Sair</a></li>
                                </ul>
                            </li>
                        <?php else: ?>
                            <li class="nav-item"><a class="nav-link" href="<?php echo APP_URL; ?>/index.php#features">Recursos</a></li>
                            <li class="nav-item"><a class="nav-link" href="<?php echo APP_URL; ?>/login.php">Entrar</a></li>
                            <li class="nav-item ms-2"><a class="btn btn-primary rounded-pill px-4" href="<?php echo APP_URL; ?>/public/cadastro.php">Cadastre-se</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </nav>
    </header>

    <?php if (isset($_SESSION['flash_message'])): ?>
        <div class="container mt-3">
            <div class="alert alert-<?php echo $_SESSION['flash_type'] ?? 'info'; ?>">
                <?php 
                echo $_SESSION['flash_message']; 
                unset($_SESSION['flash_message']);
                unset($_SESSION['flash_type']);
                ?>
            </div>
        </div>
    <?php endif; ?>
