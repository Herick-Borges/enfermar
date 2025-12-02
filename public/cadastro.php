<?php
$pageTitle = "Cadastro";
require_once __DIR__ . '/../includes/header.php';
?>

<main>
    <section class="auth-section">
        <div class="container">
            <div class="auth-card">
                <h2>Crie sua conta</h2>
                <p>Junte-se à Enfermar e cuide da sua saúde.</p>

                <?php if (isset($_GET['error'])): ?>
                    <div class="alert alert-error">
                        <?php echo htmlspecialchars($_GET['error']); ?>
                    </div>
                <?php endif; ?>

                <form action="processa_cadastro.php" method="POST" id="registrationForm">
                    <!-- Role Selection -->
                    <div class="form-group">
                        <label for="role">Eu sou:</label>
                        <select name="role" id="role" class="form-control" required onchange="toggleRoleFields()">
                            <option value="patient">Paciente</option>
                            <option value="doctor">Médico</option>
                        </select>
                    </div>

                    <!-- Common Fields -->
                    <div class="form-group">
                        <label for="full_name">Nome Completo</label>
                        <input type="text" name="full_name" id="full_name" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="email">E-mail</label>
                        <input type="email" name="email" id="email" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="password">Senha</label>
                        <input type="password" name="password" id="password" class="form-control" required minlength="8">
                        <small>Mínimo de 8 caracteres.</small>
                    </div>

                    <div class="form-group">
                        <label for="phone">Telefone</label>
                        <input type="tel" name="phone" id="phone" class="form-control">
                    </div>

                    <!-- Patient Specific Fields -->
                    <div id="patientFields">
                        <div class="form-group">
                            <label for="date_of_birth">Data de Nascimento</label>
                            <input type="date" name="date_of_birth" id="date_of_birth" class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="gender">Gênero</label>
                            <select name="gender" id="gender" class="form-control">
                                <option value="">Selecione...</option>
                                <option value="male">Masculino</option>
                                <option value="female">Feminino</option>
                                <option value="other">Outro</option>
                                <option value="prefer_not_to_say">Prefiro não dizer</option>
                            </select>
                        </div>
                    </div>

                    <!-- Doctor Specific Fields -->
                    <div id="doctorFields" style="display: none;">
                        <div class="form-group">
                            <label for="license_number">CRM (Número do Conselho)</label>
                            <input type="text" name="license_number" id="license_number" class="form-control">
                        </div>

                        <div class="form-group">
                            <label for="specialty">Especialidade</label>
                            <input type="text" name="specialty" id="specialty" class="form-control">
                        </div>
                    </div>

                    <!-- LGPD Consent -->
                    <div class="form-group checkbox-group">
                        <input type="checkbox" name="lgpd_consent" id="lgpd_consent" required>
                        <label for="lgpd_consent">Concordo com os <a href="terms.php" target="_blank">Termos de Uso</a> e a <a href="privacy.php" target="_blank">Política de Privacidade</a>.</label>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Cadastrar</button>
                </form>

                <div class="auth-footer">
                    <p>Já tem uma conta? <a href="../login.php">Faça login</a></p>
                </div>
            </div>
        </div>
    </section>
</main>

<script>
function toggleRoleFields() {
    const role = document.getElementById('role').value;
    const patientFields = document.getElementById('patientFields');
    const doctorFields = document.getElementById('doctorFields');

    if (role === 'patient') {
        patientFields.style.display = 'block';
        doctorFields.style.display = 'none';
        
        // Toggle required attributes
        document.getElementById('date_of_birth').required = true;
        document.getElementById('license_number').required = false;
    } else if (role === 'doctor') {
        patientFields.style.display = 'none';
        doctorFields.style.display = 'block';
        
        // Toggle required attributes
        document.getElementById('date_of_birth').required = false;
        document.getElementById('license_number').required = true;
    }
}

// Initialize fields
document.addEventListener('DOMContentLoaded', toggleRoleFields);
</script>

<style>
.auth-section {
    padding: 60px 0;
    min-height: calc(100vh - 200px);
    display: flex;
    align-items: center;
    justify-content: center;
}

.auth-card {
    background: white;
    padding: 40px;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    width: 100%;
    max-width: 500px;
    margin: 0 auto;
}

.auth-card h2 {
    text-align: center;
    margin-bottom: 10px;
    color: var(--primary-color);
}

.auth-card p {
    text-align: center;
    margin-bottom: 30px;
    color: #666;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
}

.form-control {
    width: 100%;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 16px;
    transition: border-color 0.3s;
}

.form-control:focus {
    border-color: var(--primary-color);
    outline: none;
}

.checkbox-group {
    display: flex;
    align-items: flex-start;
    gap: 10px;
}

.checkbox-group input {
    margin-top: 5px;
}

.btn-block {
    width: 100%;
    padding: 14px;
    font-size: 16px;
}

.auth-footer {
    text-align: center;
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid #eee;
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
