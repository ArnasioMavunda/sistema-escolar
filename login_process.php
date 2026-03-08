<?php
// login_process.php
session_start();
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $senha    = $_POST['senha'];

    // Busca o hash real da base de dados
    $stmt = $pdo->prepare("SELECT id, nome, tipo, senha_hash FROM usuarios WHERE username = ? AND ativo = 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($senha, $user['senha_hash'])) {
        $_SESSION['usuario_id'] = $user['id'];
        $_SESSION['nome']       = $user['nome'];
        $_SESSION['tipo']       = $user['tipo'];

        header('Location: professor/index.php');
        exit;
    } else {
        // Redireciona com erro visível
        header('Location: login.php?erro=1');
        exit;
    }
}
?>