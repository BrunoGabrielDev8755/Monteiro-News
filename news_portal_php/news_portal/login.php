<?php
session_start();
require 'banco.php';

if (isset($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}

$mensagemErro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim($_POST['usuario'] ?? '');
    $senha = trim($_POST['senha'] ?? '');

    if ($usuario === '' || $senha === '') {
        $mensagemErro = 'Preencha usuário e senha.';
    } else {
        try {
            $banco = new Banco();
            $conn = $banco->conectar();

            $sql = "SELECT * FROM usuarios WHERE usuario = :usuario AND senha = :senha LIMIT 1";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':usuario' => $usuario,
                ':senha' => $senha
            ]);

            $usuarioEncontrado = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($usuarioEncontrado) {
                $_SESSION['usuario'] = $usuarioEncontrado['usuario'];
                $_SESSION['usuario_id'] = $usuarioEncontrado['id'];

                header('Location: index.php');
                exit;
            } else {
                $mensagemErro = 'Usuário ou senha inválidos.';
            }
        } catch (PDOException $e) {
            $mensagemErro = 'Erro ao fazer login: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Portal de Notícias</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" href="assets/CCMPR.png">
</head>
<body>

<div class="caixa-login">
    <h1 class="titulo">Portal de Notícias</h1>
    <p class="subtitulo">Entre com seu usuário e senha</p>

    <?php if (!empty($mensagemErro)): ?>
        <div class="mensagem-erro">
            <?= htmlspecialchars($mensagemErro) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="grupo-campo">
            <label for="usuario">Usuário</label>
            <input
                type="text"
                id="usuario"
                name="usuario"
                placeholder="Digite seu usuário"
                required
            >
        </div>

        <div class="grupo-campo">
            <label for="senha">Senha</label>
            <input
                type="password"
                id="senha"
                name="senha"
                placeholder="Digite sua senha"
                required
            >
        </div>

        <button type="submit" class="botao-login-form">Entrar</button>
    </form>

    <div class="rodape-login">
        <a href="index.php">Voltar para a homepage</a>
    </div>
</div>

</body>
</html>