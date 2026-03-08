<?php
// professor/relatorio_dia.php
session_start();
require_once '../db.php';
if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../login.php'); exit;
}

$dataHoje = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Relatório Completo do Dia - <?= date('d/m/Y') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        table { font-size: 14px; }
        th { background: #343a40; color: white; }
        @media print {
            .no-print { display: none; }
            body { padding: 10px; }
        }
    </style>
</head>
<body>
    <div class="text-center mb-4">
        <h2>Relatório Completo de Presenças</h2>
        <h4>12ª Classe CFB – <?= date('d/m/Y') ?></h4>
    </div>

    <table class="table table-bordered table-striped">
        <thead class="table-dark">
            <tr>
                <th>Nº Processo</th>
                <th>Aluno</th>
                <th>Tempo</th>
                <th>Disciplina</th>
                <th>Hora de Entrada</th>
                <th>Status</th>
                <th>Observação</th>
            </tr>
        </thead>
        <tbody>
        <?php
        // Query detalhada: junta presenças + horário + disciplina
        $stmt = $pdo->prepare("
            SELECT 
                a.numero_processo,
                a.nome AS aluno,
                p.tempo,
                d.nome AS disciplina,
                DATE_FORMAT(p.hora_entrada, '%H:%i') AS hora_entrada,
                p.status,
                p.observacao
            FROM presencas p
            JOIN alunos a ON p.aluno_id = a.id
            JOIN horarios h ON h.turma_id = a.turma_id AND h.tempo = p.tempo
            JOIN disciplinas d ON h.disciplina_id = d.id
            WHERE p.data = ?
            ORDER BY a.nome, p.tempo
        ");
        $stmt->execute([$dataHoje]);
        $linhas = $stmt->fetchAll();

        if (empty($linhas)) {
            echo "<tr><td colspan='7' class='text-center text-warning'>Nenhuma presença registada hoje</td></tr>";
        } else {
            foreach ($linhas as $l) {
                $statusTexto = match($l['status']) {
                    'presente_assiduo'     => 'Presente Assíduo',
                    'presente_atrasado'    => 'Presente Atrasado',
                    'ausente'              => 'Ausente',
                    'presente_segundo_tempo'=> 'Presente (2º tempo)',
                    'saida_registrada'     => 'Saída Registada',
                    default => $l['status']
                };
                echo "<tr>
                    <td>{$l['numero_processo']}</td>
                    <td><strong>{$l['aluno']}</strong></td>
                    <td><strong>Tempo {$l['tempo']}</strong></td>
                    <td>{$l['disciplina']}</td>
                    <td>{$l['hora_entrada']}</td>
                    <td>{$statusTexto}</td>
                    <td>" . htmlspecialchars($l['observacao'] ?? '-') . "</td>
                </tr>";
            }
        }
        ?>
        </tbody>
    </table>

    <div class="text-center no-print mt-4">
        <button onclick="window.print()" class="btn btn-success btn-lg">
            🖨️ Imprimir / Salvar como PDF
        </button>
    </div>
</body>
</html>