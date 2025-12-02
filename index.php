<?php
$pageTitle = "Bem-vindo";
require_once __DIR__ . '/includes/header.php';
?>

<main>
    <!-- Hero Section -->
    <section class="hero bg-primary text-white py-5 mb-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h1 class="display-4 fw-bold mb-3">Sua Saúde, Simplificada.</h1>
                    <p class="lead mb-4">A plataforma completa para pacientes e médicos. Gerencie consultas, prontuários e medicamentos em um só lugar.</p>
                    <div class="d-grid gap-2 d-md-flex justify-content-md-start">
                        <a href="public/cadastro.php" class="btn btn-light btn-lg px-4 me-md-2 fw-bold text-primary">Começar Agora</a>
                        <a href="#features" class="btn btn-outline-light btn-lg px-4">Saiba Mais</a>
                    </div>
                </div>
                <div class="col-lg-6 d-none d-lg-block text-center">
                    <img src="https://images.unsplash.com/photo-1576091160399-112ba8d25d1d?ixlib=rb-4.0.3&auto=format&fit=crop&w=1000&q=80" alt="Equipe Médica Enfermar" class="img-fluid rounded-3 shadow-lg">
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="py-5">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="fw-bold">Recursos Principais</h2>
                <p class="text-muted">Tudo o que você precisa para cuidar da saúde.</p>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm text-center p-4">
                        <div class="text-primary mb-3"><i class="bi bi-calendar-check fs-1"></i></div>
                        <h3 class="h5 fw-bold">Agendamento Online</h3>
                        <p class="text-muted">Marque consultas com facilidade e receba lembretes automáticos.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm text-center p-4">
                        <div class="text-primary mb-3"><i class="bi bi-file-earmark-medical fs-1"></i></div>
                        <h3 class="h5 fw-bold">Prontuário Digital</h3>
                        <p class="text-muted">Histórico médico completo, acessível para médicos e pacientes.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm text-center p-4">
                        <div class="text-primary mb-3"><i class="bi bi-capsule fs-1"></i></div>
                        <h3 class="h5 fw-bold">Controle de Medicamentos</h3>
                        <p class="text-muted">Nunca mais esqueça de tomar seus remédios com nossos alertas.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-5 bg-light">
        <div class="container text-center">
            <h2 class="fw-bold mb-3">Pronto para transformar sua gestão de saúde?</h2>
            <p class="lead text-muted mb-4">Junte-se a milhares de usuários satisfeitos.</p>
            <a href="public/cadastro.php" class="btn btn-primary btn-lg rounded-pill px-5">Criar Conta Grátis</a>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
