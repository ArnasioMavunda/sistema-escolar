<?php
header('Content-Type: application/json');
require_once '../db.php';

$dataHoje = date('Y-m-d');
$tempo    = getTempoAtual();

$stmt = $pdo->prepare("INSERT INTO presencas 
    (aluno_id, data, tempo, status, registrado_por)
    SELECT id, ?, ?, 'ausente', 1 
    FROM alunos 
    WHERE turma_id = 1 AND ativo = 1
    ON DUPLICATE KEY UPDATE status = 'ausente'");

$stmt->execute([$dataHoje, $tempo]);

echo json_encode(['sucesso' => true, 'tempo' => $tempo]);
?>