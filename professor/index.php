<?php
session_start();
require_once '../db.php';

if (!isset($_SESSION['usuario_id']) || $_SESSION['tipo'] !== 'professor') {
    header('Location: ../login.php'); exit;
}

$tempoAtual = getTempoAtual();
$nomeTempo  = $tempoAtual ? "Tempo $tempoAtual" : "Fora de horário";
$nomeProfessor = $_SESSION['nome'];

// Busca alunos e presenças (igual ao anterior)
$alunos = [];
$stmt = $pdo->prepare("SELECT id, numero_processo, nome, rfid_uid FROM alunos WHERE turma_id = 1 AND ativo = 1 ORDER BY nome");
$stmt->execute();
$alunos = $stmt->fetchAll(PDO::FETCH_ASSOC);

$dataHoje = date('Y-m-d');
$stmtP = $pdo->prepare("SELECT status FROM presencas WHERE data = ?");
$stmtP->execute([$dataHoje]);
$presencas = $stmtP->fetchAll(PDO::FETCH_COLUMN);

// Contadores para o gráfico
$presentes = 0; $atrasados = 0; $ausentes = 0;
foreach ($presencas as $s) {
    if (in_array($s, ['presente_assiduo','presente','presente_segundo_tempo'])) $presentes++;
    elseif ($s === 'presente_atrasado') $atrasados++;
    else $ausentes++;
}
$total = count($presencas) ?: 7;
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Professor - 12ª CFB</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { background: #f8f9fa; }
        .card-hover:hover { transform: translateY(-5px); transition: 0.3s; }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <!-- Sidebar (igual) -->
        <div class="col-md-3 bg-dark text-white min-vh-100 p-3">
            <h4 class="text-center mb-4"><i class="bi bi-person-circle"></i> <?= htmlspecialchars($nomeProfessor) ?></h4>
            <hr>
            <h5>12ª Classe CFB</h5>
            <p><strong>Data:</strong> <?= date('d/m/Y') ?></p>
            <p><strong>Tempo actual:</strong> <span class="badge bg-primary fs-5"><?= $nomeTempo ?></span></p>
            <hr>
            <button onclick="marcarTodosAusentes()" class="btn btn-danger w-100 mb-3"><i class="bi bi-power"></i> Sem energia</button>
            <a href="../logout.php" class="btn btn-outline-light w-100 mb-2">Sair</a>
            <a href="relatorio_dia.php" class="btn btn-success w-100"><i class="bi bi-file-earmark-pdf"></i> Exportar PDF do Dia</a>
        </div>

        <!-- Conteúdo -->
        <div class="col-md-9 p-4">
            <h2>Presenças do Dia + Estatísticas</h2>

            <!-- Gráfico -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="card card-hover">
                        <div class="card-body">
                            <canvas id="graficoPresencas" height="200"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="row">
                        <div class="col-4"><div class="card text-center card-hover"><div class="card-body"><h5>Presentes</h5><h3 class="text-success"><?= $presentes ?></h3></div></div></div>
                        <div class="col-4"><div class="card text-center card-hover"><div class="card-body"><h5>Atrasados</h5><h3 class="text-warning"><?= $atrasados ?></h3></div></div></div>
                        <div class="col-4"><div class="card text-center card-hover"><div class="card-body"><h5>Ausentes</h5><h3 class="text-danger"><?= $ausentes ?></h3></div></div></div>
                    </div>
                </div>
            </div>

            <!-- Tabela de alunos (igual à versão anterior) -->
            <!-- ... (mantém a tabela completa que já tinhas) ... -->
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Gráfico de Pizza
const ctx = document.getElementById('graficoPresencas');
new Chart(ctx, {
    type: 'pie',
    data: {
        labels: ['Presentes', 'Atrasados', 'Ausentes'],
        datasets: [{
            data: [<?= $presentes ?>, <?= $atrasados ?>, <?= $ausentes ?>],
            backgroundColor: ['#28a745', '#ffc107', '#dc3545']
        }]
    },
    options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
});
</script>
</body>
</html>