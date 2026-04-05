<?php
session_start();
require 'banco.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

$mensagemSucesso = '';
$mensagemErro = '';

$titulo = '';
$subtitulo = '';
$imagemPrincipal = '';
$lide = '';
$corpo = '';
$conclusao = '';
$galeriaImagens = '';
$videoUrl = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo = trim($_POST['titulo'] ?? '');
    $subtitulo = trim($_POST['subtitulo'] ?? '');
    $imagemPrincipal = trim($_POST['imagem_principal'] ?? '');
    $lide = trim($_POST['lide'] ?? '');
    $corpo = trim($_POST['corpo'] ?? '');
    $conclusao = trim($_POST['conclusao'] ?? '');
    $galeriaImagens = trim($_POST['galeria_imagens'] ?? '');
    $videoUrl = trim($_POST['video_url'] ?? '');

    if (
        $titulo === '' ||
        $subtitulo === '' ||
        $imagemPrincipal === '' ||
        $lide === '' ||
        $corpo === '' ||
        $conclusao === ''
    ) {
        $mensagemErro = 'Preencha todos os campos obrigatórios.';
    } else {
        try {
            $banco = new Banco();
            $conn = $banco->conectar();

            $sql = "INSERT INTO noticias 
            (titulo, subtitulo, imagem_principal, video_url, lide, corpo, conclusao, usuario_id)
            VALUES 
            (:titulo, :subtitulo, :imagem_principal, :video_url, :lide, :corpo, :conclusao, :usuario_id)";

            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':titulo' => $titulo,
                ':subtitulo' => $subtitulo,
                ':imagem_principal' => $imagemPrincipal,
                ':lide' => $lide,
                ':video_url' => $videoUrl,
                ':corpo' => $corpo,
                ':conclusao' => $conclusao,
                ':usuario_id' => $_SESSION['usuario_id'],
            ]);

            $noticiaId = (int) $conn->lastInsertId();

            if ($galeriaImagens !== '') {
                $listaImagens = array_filter(array_map('trim', explode(',', $galeriaImagens)));

                if (!empty($listaImagens)) {
                    $stmtGaleria = $conn->prepare("
                        INSERT INTO noticia_galeria (noticia_id, imagem_url) 
                        VALUES (:noticia_id, :imagem_url)
                    ");

                    foreach ($listaImagens as $imagemUrl) {
                        $stmtGaleria->execute([
                            ':noticia_id' => $noticiaId,
                            ':imagem_url' => $imagemUrl,
                        ]);
                    }
                }
            }

            $mensagemSucesso = 'Notícia cadastrada com sucesso!';

            $titulo = '';
            $subtitulo = '';
            $imagemPrincipal = '';
            $lide = '';
            $corpo = '';
            $conclusao = '';
            $galeriaImagens = '';
            $videoUrl = '';
        } catch (PDOException $erro) {
            $mensagemErro = 'Erro ao salvar notícia: ' . $erro->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Criar Notícia</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" href="assets/CCMPR.png">
</head>
<body>

<header class="topo">
    <div class="container-topo">
        <div class="marca">
            <h1>Portal de Notícias</h1>
            <p>Painel de criação de notícias</p>
        </div>

        <div class="acoes-topo">
            <a href="index.php" class="botao-topo botao-login">Ver Homepage</a>
        </div>
    </div>
</header>

<main class="pagina-formulario">
    <section class="cabecalho-formulario">
        <h2>Criar notícia</h2>
        <p>Preencha os campos abaixo na ordem da estrutura da notícia.</p>
    </section>

    <section class="caixa-formulario">
        <?php if (!empty($mensagemSucesso)): ?>
            <div class="mensagem-sucesso"><?= htmlspecialchars($mensagemSucesso) ?></div>
        <?php endif; ?>

        <?php if (!empty($mensagemErro)): ?>
            <div class="mensagem-erro"><?= htmlspecialchars($mensagemErro) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="grupo-formulario">
                <label for="titulo">Título *</label>
                <input type="text" id="titulo" name="titulo" placeholder="Digite o título da notícia" value="<?= htmlspecialchars($titulo) ?>" required>
            </div>

            <div class="grupo-formulario">
                <label for="subtitulo">Subtítulo *</label>
                <input type="text" id="subtitulo" name="subtitulo" placeholder="Digite o subtítulo da notícia" value="<?= htmlspecialchars($subtitulo) ?>" required>
            </div>

            <div class="grupo-formulario">
                <label for="imagem_principal">Imagem principal (URL) *</label>
                <input type="text" id="imagem_principal" name="imagem_principal" placeholder="Cole a URL da imagem principal" value="<?= htmlspecialchars($imagemPrincipal) ?>" required>
                <p class="observacao-campo">Essa imagem será exibida logo abaixo do subtítulo.</p>
            </div>

            <div class="grupo-formulario">
                <label for="video_url">Vídeo (URL opcional)</label>
                    <input
                        type="text"
                        id="video_url"
                        name="video_url"
                        placeholder="Cole a URL do vídeo"
                        value="<?= htmlspecialchars($videoUrl) ?>"
                        >
                        <p class="observacao-campo">
                        Pode ser link embed do YouTube ou link direto de vídeo.
                        </p>
            </div>

            <div class="grupo-formulario">
                <label for="lide">Lide *</label>
                <textarea id="lide" name="lide" class="campo-pequeno" placeholder="Escreva o lide da notícia" required><?= htmlspecialchars($lide) ?></textarea>
            </div>

            <div class="grupo-formulario">
                <label for="corpo">Corpo *</label>
                <textarea id="corpo" name="corpo" class="campo-grande" placeholder="Escreva o corpo da notícia" required><?= htmlspecialchars($corpo) ?></textarea>
            </div>

            <div class="grupo-formulario">
                <label for="conclusao">Conclusão *</label>
                <textarea id="conclusao" name="conclusao" class="campo-medio" placeholder="Escreva a conclusão da notícia" required><?= htmlspecialchars($conclusao) ?></textarea>
            </div>

            <div class="grupo-formulario">
                <label for="galeria_imagens">Leque / galeria de imagens (opcional)</label>
                <textarea id="galeria_imagens" name="galeria_imagens" class="campo-pequeno" placeholder="Cole as URLs das imagens separadas por vírgula"><?= htmlspecialchars($galeriaImagens) ?></textarea>
                <p class="observacao-campo">Exemplo: imagem1.jpg, imagem2.jpg, imagem3.jpg</p>
            </div>

            <div class="acoes-formulario">
                <button type="submit" class="botao-salvar">Salvar notícia</button>
                <a href="index.php" class="botao-voltar">Voltar para homepage</a>
            </div>
        </form>
    </section>
</main>

<footer class="rodape">
    <p>&copy; <?= date('Y') ?> Portal de Notícias Monteiro News - Projeto escolar</p>
</footer>

</body>
</html>