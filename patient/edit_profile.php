<?php
$pageTitle = "Editar Perfil";
require_once __DIR__ . '/../includes/header.php';
requireLogin('patient');

$userId = $_SESSION['user_id'];
$success = false;
$error = null;

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Sanitize and validate input
        $fullName = filter_input(INPUT_POST, 'full_name', FILTER_SANITIZE_SPECIAL_CHARS);
        $dob = $_POST['date_of_birth'];
        $gender = $_POST['gender'];
        $phone = filter_input(INPUT_POST, 'phone', FILTER_SANITIZE_SPECIAL_CHARS);
        $address = filter_input(INPUT_POST, 'address', FILTER_SANITIZE_SPECIAL_CHARS);
        $bloodType = filter_input(INPUT_POST, 'blood_type', FILTER_SANITIZE_SPECIAL_CHARS);
        $allergies = filter_input(INPUT_POST, 'allergies', FILTER_SANITIZE_SPECIAL_CHARS);
        $chronicConditions = filter_input(INPUT_POST, 'chronic_conditions', FILTER_SANITIZE_SPECIAL_CHARS);
        $emergencyName = filter_input(INPUT_POST, 'emergency_contact_name', FILTER_SANITIZE_SPECIAL_CHARS);
        $emergencyPhone = filter_input(INPUT_POST, 'emergency_contact_phone', FILTER_SANITIZE_SPECIAL_CHARS);
        $healthPreferences = filter_input(INPUT_POST, 'health_preferences', FILTER_SANITIZE_SPECIAL_CHARS);

        // Check if patient record exists
        $stmt = $pdo->prepare("SELECT id FROM tbPatient WHERE user_id = ?");
        $stmt->execute([$userId]);
        $exists = $stmt->fetch();

        // Handle Profile Picture Upload
        if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['profile_picture'];
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
            
            if (in_array($file['type'], $allowedTypes)) {
                $uploadDir = __DIR__ . '/../uploads/avatars/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                
                $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = 'avatar_' . $userId . '_' . uniqid() . '.' . $ext;
                $targetPath = $uploadDir . $filename;
                
                if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                    // Update tbUser
                    $stmt = $pdo->prepare("UPDATE tbUser SET profile_picture = ? WHERE id = ?");
                    $stmt->execute([$filename, $userId]);
                }
            }
        }

        if ($exists) {
            // Update
            $sql = "UPDATE tbPatient SET 
                full_name = ?, date_of_birth = ?, gender = ?, phone = ?, address = ?, 
                blood_type = ?, allergies = ?, chronic_conditions = ?, 
                emergency_contact_name = ?, emergency_contact_phone = ?, health_preferences = ?
                WHERE user_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $fullName, $dob, $gender, $phone, $address, 
                $bloodType, $allergies, $chronicConditions, 
                $emergencyName, $emergencyPhone, $healthPreferences, 
                $userId
            ]);
        } else {
            // Insert (First time completion)
            $sql = "INSERT INTO tbPatient (
                full_name, date_of_birth, gender, phone, address, 
                blood_type, allergies, chronic_conditions, 
                emergency_contact_name, emergency_contact_phone, health_preferences, 
                user_id
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $fullName, $dob, $gender, $phone, $address, 
                $bloodType, $allergies, $chronicConditions, 
                $emergencyName, $emergencyPhone, $healthPreferences, 
                $userId
            ]);
        }

        header('Location: profile.php?msg=updated');
        exit;

    } catch (PDOException $e) {
        error_log("Error updating profile: " . $e->getMessage());
        $error = "Erro ao atualizar perfil. Verifique os dados e tente novamente.";
    }
}

// Fetch current data
try {
    $stmt = $pdo->prepare("SELECT * FROM tbPatient WHERE user_id = ?");
    $stmt->execute([$userId]);
    $patient = $stmt->fetch();
} catch (PDOException $e) {
    $error = "Erro ao carregar dados.";
}
?>

<main>
    <div class="container">
        <div class="profile-header">
            <h1>Editar Perfil</h1>
            <a href="profile.php" class="btn btn-secondary">Cancelar</a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (isset($_GET['msg']) && $_GET['msg'] === 'complete_profile'): ?>
            <div class="alert alert-warning">Por favor, complete seu perfil para continuar.</div>
        <?php endif; ?>

        <form action="edit_profile.php" method="POST" class="edit-form" enctype="multipart/form-data">
            <div class="card">
                <h3>Dados Pessoais</h3>
                <div class="form-group mb-3">
                    <label for="profile_picture">Foto de Perfil</label>
                    <input type="file" name="profile_picture" id="profile_picture" class="form-control" accept="image/*">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="full_name">Nome Completo *</label>
                        <input type="text" name="full_name" id="full_name" class="form-control" 
                               value="<?php echo htmlspecialchars($patient['full_name'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="date_of_birth">Data de Nascimento *</label>
                        <input type="date" name="date_of_birth" id="date_of_birth" class="form-control" 
                               value="<?php echo htmlspecialchars($patient['date_of_birth'] ?? ''); ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="gender">Gênero</label>
                        <select name="gender" id="gender" class="form-control">
                            <option value="male" <?php echo ($patient['gender'] ?? '') === 'male' ? 'selected' : ''; ?>>Masculino</option>
                            <option value="female" <?php echo ($patient['gender'] ?? '') === 'female' ? 'selected' : ''; ?>>Feminino</option>
                            <option value="other" <?php echo ($patient['gender'] ?? '') === 'other' ? 'selected' : ''; ?>>Outro</option>
                            <option value="prefer_not_to_say" <?php echo ($patient['gender'] ?? '') === 'prefer_not_to_say' ? 'selected' : ''; ?>>Prefiro não dizer</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="phone">Telefone</label>
                        <input type="tel" name="phone" id="phone" class="form-control" 
                               value="<?php echo htmlspecialchars($patient['phone'] ?? ''); ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="address">Endereço</label>
                    <textarea name="address" id="address" class="form-control" rows="2"><?php echo htmlspecialchars($patient['address'] ?? ''); ?></textarea>
                </div>
            </div>

            <div class="card">
                <h3>Dados de Saúde</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label for="blood_type">Tipo Sanguíneo</label>
                        <select name="blood_type" id="blood_type" class="form-control">
                            <option value="">Selecione...</option>
                            <?php 
                            $types = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
                            foreach ($types as $type) {
                                $selected = ($patient['blood_type'] ?? '') === $type ? 'selected' : '';
                                echo "<option value='$type' $selected>$type</option>";
                            }
                            ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="allergies">Alergias</label>
                    <textarea name="allergies" id="allergies" class="form-control" rows="2" placeholder="Liste suas alergias, se houver"><?php echo htmlspecialchars($patient['allergies'] ?? ''); ?></textarea>
                </div>

                <div class="form-group">
                    <label for="chronic_conditions">Condições Crônicas</label>
                    <textarea name="chronic_conditions" id="chronic_conditions" class="form-control" rows="2" placeholder="Diabetes, Hipertensão, etc."><?php echo htmlspecialchars($patient['chronic_conditions'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="health_preferences">Preferências de Saúde</label>
                    <textarea name="health_preferences" id="health_preferences" class="form-control" rows="2" placeholder="Preferências de tratamento, restrições, etc."><?php echo htmlspecialchars($patient['health_preferences'] ?? ''); ?></textarea>
                </div>
            </div>

            <div class="card">
                <h3>Contato de Emergência</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label for="emergency_contact_name">Nome do Contato</label>
                        <input type="text" name="emergency_contact_name" id="emergency_contact_name" class="form-control" 
                               value="<?php echo htmlspecialchars($patient['emergency_contact_name'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="emergency_contact_phone">Telefone do Contato</label>
                        <input type="tel" name="emergency_contact_phone" id="emergency_contact_phone" class="form-control" 
                               value="<?php echo htmlspecialchars($patient['emergency_contact_phone'] ?? ''); ?>">
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-large">Salvar Alterações</button>
            </div>
        </form>
    </div>
</main>

<style>
    .edit-form {
        max-width: 800px;
        margin: 0 auto;
    }

    .card {
        background: white;
        padding: 25px;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        margin-bottom: 20px;
    }

    .card h3 {
        color: var(--primary-color);
        border-bottom: 1px solid #eee;
        padding-bottom: 10px;
        margin-bottom: 20px;
    }

    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }

    @media (max-width: 600px) {
        .form-row {
            grid-template-columns: 1fr;
        }
    }

    .form-actions {
        text-align: right;
        margin-top: 20px;
    }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
