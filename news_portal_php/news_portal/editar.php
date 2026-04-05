<?php
session_start();
require 'banco.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

$banco = new Banco();
$conn = $banco->conectar();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$erro = '';

if ($id <= 0) {
    header('Location: index.php');
    exit;
}

$stmt = $conn->prepare("SELECT * FROM noticias WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $id]);
$noticia = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$noticia) {
    die('Notícia não encontrada.');
}

if ((int) $noticia['usuario_id'] !== (int) $_SESSION['usuario_id']) {
    die('Você não tem permissão para editar esta notícia.');
}

/* carrega galeria atual */
$stmtGaleria = $conn->prepare("
    SELECT imagem_url
    FROM noticia_galeria
    WHERE noticia_id = :id
    ORDER BY id ASC
");
$stmtGaleria->execute([':id' => $id]);
$imagensGaleria = $stmtGaleria->fetchAll(PDO::FETCH_COLUMN);

$galeriaString = implode(', ', $imagensGaleria);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo = trim($_POST['titulo'] ?? '');
    $subtitulo = trim($_POST['subtitulo'] ?? '');
    $imagem = trim($_POST['imagem_principal'] ?? '');
    $videoUrl = trim($_POST['video_url'] ?? '');
    $lide = trim($_POST['lide'] ?? '');
    $corpo = trim($_POST['corpo'] ?? '');
    $conclusao = trim($_POST['conclusao'] ?? '');
    $galeriaImagens = trim($_POST['galeria_imagens'] ?? '');

    if (
        $titulo === '' ||
        $subtitulo === '' ||
        $imagem === '' ||
        $lide === '' ||
        $corpo === '' ||
        $conclusao === ''
    ) {
        $erro = 'Preencha todos os campos obrigatórios.';
    } else {
        try {
            $conn->beginTransaction();

            $stmtUpdate = $conn->prepare("
                UPDATE noticias
                SET
                    titulo = :titulo,
                    subtitulo = :subtitulo,
                    imagem_principal = :imagem_principal,
                    video_url = :video_url,
                    lide = :lide,
                    corpo = :corpo,
                    conclusao = :conclusao
                WHERE id = :id
            ");

            $stmtUpdate->execute([
                ':titulo' => $titulo,
                ':subtitulo' => $subtitulo,
                ':imagem_principal' => $imagem,
                ':video_url' => $videoUrl,
                ':lide' => $lide,
                ':corpo' => $corpo,
                ':conclusao' => $conclusao,
                ':id' => $id
            ]);

            /* limpa galeria antiga */
            $stmtDeleteGaleria = $conn->prepare("
                DELETE FROM noticia_galeria
                WHERE noticia_id = :id
            ");
            $stmtDeleteGaleria->execute([':id' => $id]);

            /* reinsere galeria nova, se houver */
            if ($galeriaImagens !== '') {
                $listaImagens = array_filter(array_map('trim', explode(',', $galeriaImagens)));

                if (!empty($listaImagens)) {
                    $stmtInsertGaleria = $conn->prepare("
                        INSERT INTO noticia_galeria (noticia_id, imagem_url)
                        VALUES (:noticia_id, :imagem_url)
                    ");

                    foreach ($listaImagens as $imagemUrl) {
                        $stmtInsertGaleria->execute([
                            ':noticia_id' => $id,
                            ':imagem_url' => $imagemUrl
                        ]);
                    }
                }
            }

            $conn->commit();

            header('Location: noticia.php?id=' . $id);
            exit;
        } catch (PDOException $e) {
            $conn->rollBack();
            $erro = 'Erro ao editar notícia: ' . $e->getMessage();
        }
    }

    /* mantém os valores no form se der erro */
    $noticia['titulo'] = $titulo;
    $noticia['subtitulo'] = $subtitulo;
    $noticia['imagem_principal'] = $imagem;
    $noticia['video_url'] = $videoUrl;
    $noticia['lide'] = $lide;
    $noticia['corpo'] = $corpo;
    $noticia['conclusao'] = $conclusao;
    $galeriaString = $galeriaImagens;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar notícia - Portal de Notícias</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" href="assets/CCMPR.png">
</head>
<body>

<header class="topo">
    <div class="container-topo">
        <div class="marca">
            <h1>Portal de Notícias</h1>
            <p>Editar notícia</p>
        </div>

        <div class="acoes-topo">
            <a href="index.php" class="botao-topo botao-login">Homepage</a>
        </div>
    </div>
</header>

<main class="pagina-formulario">
    <section class="caixa-formulario">
        <div class="cabecalho-formulario">
            <h2>Editar notícia</h2>
            <p>Atualize as informações da notícia.</p>
        </div>

        <?php if ($erro): ?>
            <div class="mensagem-erro"><?= htmlspecialchars($erro) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="grupo-formulario">
                <label for="titulo">Título</label>
                <input
                    type="text"
                    id="titulo"
                    name="titulo"
                    required
                    value="<?= htmlspecialchars($noticia['titulo']) ?>">
            </div>

            <div class="grupo-formulario">
                <label for="subtitulo">Subtítulo</label>
                <input
                    type="text"
                    id="subtitulo"
                    name="subtitulo"
                    required
                    value="<?= htmlspecialchars($noticia['subtitulo']) ?>">
            </div>

            <div class="grupo-formulario">
                <label for="imagem_principal">URL da imagem principal</label>
                <input
                    type="text"
                    id="imagem_principal"
                    name="imagem_principal"
                    required
                    value="<?= htmlspecialchars($noticia['imagem_principal']) ?>">
            </div>

            <div class="grupo-formulario">
                <label for="video_url">Vídeo (URL opcional)</label>
                <input
                    type="text"
                    id="video_url"
                    name="video_url"
                    value="<?= htmlspecialchars($noticia['video_url'] ?? '') ?>">
                <p class="observacao-campo">
                    Pode ser link embed do YouTube ou link direto de vídeo.
                </p>
            </div>

            <div class="grupo-formulario">
                <label for="lide">Lide</label>
                <textarea
                    id="lide"
                    name="lide"
                    class="campo-pequeno"
                    required><?= htmlspecialchars($noticia['lide']) ?></textarea>
            </div>

            <div class="grupo-formulario">
                <label for="corpo">Corpo da notícia</label>
                <textarea
                    id="corpo"
                    name="corpo"
                    class="campo-grande"
                    required><?= htmlspecialchars($noticia['corpo']) ?></textarea>
            </div>

            <div class="grupo-formulario">
                <label for="conclusao">Conclusão</label>
                <textarea
                    id="conclusao"
                    name="conclusao"
                    class="campo-medio"
                    required><?= htmlspecialchars($noticia['conclusao']) ?></textarea>
            </div>

            <div class="grupo-formulario">
                <label for="galeria_imagens">Galeria de imagens (URLs separadas por vírgula)</label>
                <textarea
                    id="galeria_imagens"
                    name="galeria_imagens"
                    class="campo-medio"><?= htmlspecialchars($galeriaString) ?></textarea>
                <p class="observacao-campo">
                    Exemplo: imagem1.jpg, imagem2.jpg, imagem3.jpg
                </p>
            </div>

            <div class="acoes-formulario">
                <button type="submit" class="botao-salvar">Salvar alterações</button>
                <a href="noticia.php?id=<?= (int) $id ?>" class="botao-voltar">Cancelar</a>
            </div>
        </form>
    </section>
</main>

<footer class="rodape">
    <p>&copy; <?= date('Y') ?> Portal de Notícias Monteiro News - Projeto escolar</p>
</footer>

</body>
</html>