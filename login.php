<?php
session_start();
if (isset($_SESSION['usuario_id'])) {
    header('Location: professor/index.php');
    exit;
}
$erro = isset($_GET['erro']) ? true : false;
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Controlo de Presença</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #667eea, #764ba2); height: 100vh; display: flex; align-items: center; }
        .card { border: none; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.3); }
    </style>
</head>
<body>
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card p-4">
                <div class="text-center mb-4">
                    <h3>Controlo de Presença</h3>
                    <h5 class="text-muted">12ª Classe CFB</h5>
                </div>

                <?php if ($erro): ?>
                    <div class="alert alert-danger text-center">
                        ❌ Utilizador ou senha incorrectos!
                    </div>
                <?php endif; ?>

                <form action="login_process.php" method="POST">
                    <div class="mb-3">
                        <label class="form-label">Utilizador</label>
                        <input type="text" name="username" class="form-control" required autocomplete="username" value="">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Senha</label>
                        <input type="password" name="senha" class="form-control" required autocomplete="current-password">
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2">Entrar</button>
                </form>

                <div class="text-center mt-3 text-muted small">
                    Teste: <strong>professor1</strong> / <strong>123456</strong>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>