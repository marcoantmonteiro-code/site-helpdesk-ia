<?php
session_start();

$senha_correta = "admin123";
$erro = "";

if (isset($_POST['password'])) {
    $password = $_POST['password'];

    if ($password === $senha_correta) {
        $_SESSION['admin_autenticado'] = true;
        header('Location: painel-faq.php');
        exit;
    } else {
        $erro = "Palavra-passe incorreta.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administração - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/estilo.css">
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#4b5563">
    <style>
        .login-wrapper {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 15px;
            background: linear-gradient(135deg, #2b3035, #6c757d);
        }
        .login-card {
            width: 100%;
            max-width: 460px;
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 16px 35px rgba(0,0,0,0.18);
            padding: 35px;
        }
        .login-title {
            color: #2b3035;
        }
    </style>
</head>
<body>
    <div class="login-wrapper">
        <div class="login-card">
            <h1 class="h2 login-title mb-3 text-center">Área Administrativa</h1>
            <p class="text-muted text-center mb-4">Introduza a palavra-passe para entrar no painel de administração.</p>

            <?php if (!empty($erro)): ?>
                <div class="alert alert-danger" role="alert"><?php echo $erro; ?></div>
            <?php endif; ?>

            <form method="post" action="">
                <div class="mb-3">
                    <label for="password" class="form-label">Palavra-passe</label>
                    <input type="password" class="form-control" id="password" name="password" required>
                </div>
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-tech">Entrar</button>
                    <a href="../index.html" class="btn btn-outline-secondary">Voltar ao site</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
