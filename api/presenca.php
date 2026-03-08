<?php
// =============================================
// API PRESENÇA - ESP32 → Banco (Versão 1.0)
// Turma: 12ª classe CFB
// Engenheiro de Sistemas - 08/03/2026
// =============================================

header('Content-Type: application/json');
require_once '../db.php';

// Recebe JSON do ESP32
$input = file_get_contents('php://input');
$data  = json_decode($input, true);

if (!isset($data['rfid']) || !isset($data['timestamp'])) {
    http_response_code(400);
    echo json_encode(['erro' => 'Dados inválidos']);
    exit;
}

$rfid      = strtoupper(trim($data['rfid']));
$timestamp = $data['timestamp'];  // YYYY-MM-DD HH:MM:SS

// =============================================
// 1. Busca aluno pelo RFID
// =============================================
$stmt = $pdo->prepare("SELECT id, nome FROM alunos WHERE rfid_uid = ? AND ativo = 1");
$stmt->execute([$rfid]);
$aluno = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$aluno) {
    registrarLog("RFID não encontrado: $rfid");
    echo json_encode(['erro' => 'Cartão não cadastrado']);
    exit;
}

// =============================================
// 2. Determina tempo atual (13h-18h com intervalos de 15min)
// =============================================
function determinarTempo($hora) {
    $h = strtotime($hora);
    if ($h >= strtotime('13:00:00') && $h <= strtotime('13:45:00')) return 1;
    if ($h >= strtotime('13:45:00') && $h <= strtotime('14:30:00')) return 2;
    if ($h >= strtotime('14:45:00') && $h <= strtotime('15:30:00')) return 3;
    if ($h >= strtotime('15:30:00') && $h <= strtotime('16:15:00')) return 4;
    if ($h >= strtotime('16:30:00') && $h <= strtotime('17:15:00')) return 5;
    if ($h >= strtotime('17:15:00') && $h <= strtotime('18:00:00')) return 6;
    return 0; // fora do horário
}

$dataAtual = date('Y-m-d', strtotime($timestamp));
$horaAtual = date('H:i:s', strtotime($timestamp));
$tempo     = determinarTempo($horaAtual);

if ($tempo === 0) {
    echo json_encode(['erro' => 'Fora do horário de aula']);
    exit;
}

// =============================================
// 3. Lógica de status + regras de presença
// =============================================
$status = 'ausente';
$horaEntrada = $timestamp;

if ($tempo === 1) {
    if ($horaAtual <= '13:05:00')      $status = 'presente_assiduo';
    elseif ($horaAtual <= '13:15:00')  $status = 'presente_atrasado';
    else                               $status = 'ausente';
}
elseif (in_array($tempo, [3,5])) {
    $status = 'presente';  // tempos após intervalo → exige nova leitura
}
elseif (in_array($tempo, [2,4,6])) {
    // Verifica se já estava presente no tempo anterior
    $stmtPrev = $pdo->prepare("SELECT status FROM presencas WHERE aluno_id = ? AND data = ? AND tempo = ?");
    $stmtPrev->execute([$aluno['id'], $dataAtual, $tempo-1]);
    $anterior = $stmtPrev->fetch();
    
    if ($anterior && in_array($anterior['status'], ['presente_assiduo','presente_atrasado','presente','presente_segundo_tempo'])) {
        $status = 'presente_segundo_tempo';
    } else {
        $status = 'presente';
    }
}
elseif ($horaAtual >= '18:00:00' && $horaAtual <= '18:10:00') {
    // Saída final
    $stmtSaida = $pdo->prepare("UPDATE presencas SET hora_saida = ?, status = 'saida_registrada' 
                                WHERE aluno_id = ? AND data = ? AND status != 'saida_registrada'");
    $stmtSaida->execute([$timestamp, $aluno['id'], $dataAtual]);
    
    registrarLog("Saída registada: {$aluno['nome']} - $timestamp");
    echo json_encode(['sucesso' => true, 'status' => 'saida_registrada', 'mensagem' => 'Saída registada com sucesso']);
    exit;
}

// =============================================
// 4. Insere ou actualiza presença
// =============================================
$stmt = $pdo->prepare("INSERT INTO presencas 
    (aluno_id, data, tempo, hora_entrada, status, registrado_por)
    VALUES (?, ?, ?, ?, ?, NULL)
    ON DUPLICATE KEY UPDATE 
    hora_entrada = VALUES(hora_entrada),
    status = VALUES(status)");

$stmt->execute([$aluno['id'], $dataAtual, $tempo, $horaEntrada, $status]);

registrarLog("Presença: {$aluno['nome']} | Tempo $tempo | Status: $status | Hora: $horaAtual");

// =============================================
// 5. Resposta para o ESP32
// =============================================
echo json_encode([
    'sucesso'   => true,
    'aluno'     => $aluno['nome'],
    'tempo'     => $tempo,
    'status'    => $status,
    'mensagem'  => 'Presença registada com sucesso'
]);

// Função de log (útil para debug)
function registrarLog($msg) {
    $log = date('Y-m-d H:i:s') . " | " . $msg . PHP_EOL;
    file_put_contents('../presenca_log.txt', $log, FILE_APPEND);
}
?>