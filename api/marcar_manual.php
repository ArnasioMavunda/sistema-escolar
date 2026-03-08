<?php
header('Content-Type: application/json');
require_once '../db.php';

$input = json_decode(file_get_contents('php://input'), true);

$aluno_id    = (int)$input['aluno_id'];
$status      = $input['status'];
$obs         = trim($input['observacao'] ?? '');
$disciplinar = $input['disciplinar'] ? 'disciplinar' : null;
$tempo       = (int)$input['tempo'] ?: getTempoAtual();

$dataHoje = date('Y-m-d');

$stmt = $pdo->prepare("INSERT INTO presencas 
    (aluno_id, data, tempo, status, observacao, tipo_falta, registrado_por)
    VALUES (?, ?, ?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE 
    status = VALUES(status),
    observacao = VALUES(observacao),
    tipo_falta = VALUES(tipo_falta)");

$stmt->execute([$aluno_id, $dataHoje, $tempo, $status, $obs, $disciplinar, 1]);

echo json_encode(['sucesso' => true]);
?>