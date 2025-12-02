<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../conexao/conexao.php';

initSession();
requireLogin('doctor');

$recordId = $_GET['id'] ?? null;
if (!$recordId) die("Registro não especificado.");

// Fetch record details
$stmt = $pdo->prepare("
    SELECT r.*, p.full_name as patient_name, p.date_of_birth, p.gender, d.full_name as doctor_name, d.crm
    FROM tbHealthRecord r
    JOIN tbPatient p ON r.patient_id = p.id
    JOIN tbDoctor d ON r.doctor_id = d.id
    WHERE r.id = ?
");
$stmt->execute([$recordId]);
$record = $stmt->fetch();

if (!$record) die("Registro não encontrado.");

// Check access
if (!checkPatientAccess($pdo, $record['doctor_id'], $record['patient_id'])) {
    die("Acesso não autorizado.");
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Receita Médica - <?php echo htmlspecialchars($record['patient_name']); ?></title>
    <style>
        body { font-family: 'Times New Roman', serif; margin: 0; padding: 40px; color: #000; }
        .header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 20px; margin-bottom: 40px; }
        .header h1 { margin: 0; font-size: 24px; text-transform: uppercase; }
        .header p { margin: 5px 0; font-size: 14px; }
        
        .info { margin-bottom: 30px; }
        .info p { margin: 5px 0; }
        
        .content { min-height: 400px; font-size: 16px; line-height: 1.6; }
        .content h3 { border-bottom: 1px solid #ccc; padding-bottom: 5px; }
        
        .footer { text-align: center; margin-top: 50px; border-top: 1px solid #ccc; padding-top: 20px; }
        .signature { margin-top: 60px; border-top: 1px solid #000; width: 300px; margin-left: auto; margin-right: auto; padding-top: 10px; }
        
        @media print {
            body { padding: 0; }
            .no-print { display: none; }
        }
        
        .btn-print {
            position: fixed; top: 20px; right: 20px; 
            padding: 10px 20px; background: #0d6efd; color: white; 
            border: none; border-radius: 5px; cursor: pointer; text-decoration: none;
            font-family: sans-serif;
        }
    </style>
</head>
<body>
    <a href="#" onclick="window.print()" class="btn-print no-print">Imprimir / Salvar PDF</a>

    <div class="header">
        <h1>Clínica Enfermar</h1>
        <p>Gestão de Saúde Integrada</p>
        <p>Rua Exemplo, 123 - Cidade/UF</p>
        <p>Tel: (11) 9999-9999</p>
    </div>

    <div class="info">
        <p><strong>Paciente:</strong> <?php echo htmlspecialchars($record['patient_name']); ?></p>
        <p><strong>Data:</strong> <?php echo date('d/m/Y', strtotime($record['created_at'])); ?></p>
    </div>

    <div class="content">
        <h3>Prescrição / Evolução</h3>
        <p><?php echo nl2br(htmlspecialchars($record['notes'])); ?></p>
        
        <?php if (!empty($record['prescription'])): ?>
            <h3>Receituário</h3>
            <p><?php echo nl2br(htmlspecialchars($record['prescription'])); ?></p>
        <?php endif; ?>
    </div>

    <div class="footer">
        <div class="signature">
            <p><strong>Dr(a). <?php echo htmlspecialchars($record['doctor_name']); ?></strong></p>
            <p>CRM: <?php echo htmlspecialchars($record['crm']); ?></p>
        </div>
        <p style="font-size: 12px; color: #666; margin-top: 20px;">Documento gerado eletronicamente em <?php echo date('d/m/Y H:i'); ?></p>
    </div>
</body>
</html>
