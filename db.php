<?php
$host = 'localhost';
$db   = 'escola_controle_presenca';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die(json_encode(['erro' => 'Erro de conexão']));
}

// =============================================
// FUNÇÃO CENTRAL: Tempo Actual (1 a 6)
// =============================================
function getTempoAtual() {
    $hora = date('H:i:s');
    if ($hora >= '13:00:00' && $hora <= '13:45:00') return 1;
    if ($hora >= '13:45:00' && $hora <= '14:30:00') return 2;
    if ($hora >= '14:45:00' && $hora <= '15:30:00') return 3;
    if ($hora >= '15:30:00' && $hora <= '16:15:00') return 4;
    if ($hora >= '16:30:00' && $hora <= '17:15:00') return 5;
    if ($hora >= '17:15:00' && $hora <= '18:00:00') return 6;
    return 0; // fora do horário
}
?>