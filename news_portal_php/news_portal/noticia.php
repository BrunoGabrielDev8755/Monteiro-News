<?php
session_start();
require 'banco.php';

$banco = new Banco();
$conn = $banco->conectar();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$noticiaAtual = null;
$galeriaImagens = [];

if ($id > 0) {
    $stmt = $conn->prepare("SELECT * FROM noticias WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $noticiaAtual = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($noticiaAtual) {
        $stmtGaleria = $conn->prepare("
            SELECT imagem_url
            FROM noticia_galeria
            WHERE noticia_id = :noticia_id
            ORDER BY id ASC
        ");
        $stmtGaleria->execute([':noticia_id' => $id]);
        $galeriaImagens = $stmtGaleria->fetchAll(PDO::FETCH_COLUMN);
    }
}

if (!$noticiaAtual) {
    http_response_code(404);
}

$usuarioEhDono = false;
if ($noticiaAtual && isset($_SESSION['usuario_id'])) {
    $usuarioEhDono = (int) $noticiaAtual['usuario_id'] === (int) $_SESSION['usuario_id'];
}

/*
|--------------------------------------------------------------------------
| Ajuste simples para links do YouTube
|--------------------------------------------------------------------------
| Se vier:
| https://www.youtube.com/watch?v=ABC123
| ou:
| https://youtu.be/ABC123
| converte para:
| https://www.youtube.com/embed/ABC123
*/
$videoUrlFinal = '';

if ($noticiaAtual && !empty($noticiaAtual['video_url'])) {
    $videoUrlFinal = trim($noticiaAtual['video_url']);

    if (str_contains($videoUrlFinal, 'watch?v=')) {
        $videoUrlFinal = str_replace('watch?v=', 'embed/', $videoUrlFinal);
    }

    if (str_contains($videoUrlFinal, 'youtu.be/')) {
        $videoId = substr($videoUrlFinal, strrpos($videoUrlFinal, 'youtu.be/') + 9);
        $videoId = strtok($videoId, '?');
        $videoUrlFinal = 'https://www.youtube.com/embed/' . $videoId;
    }
}

$ehYoutube = $videoUrlFinal !== '' && str_contains($videoUrlFinal, 'youtube.com/embed/');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?= $noticiaAtual
            ? htmlspecialchars($noticiaAtual['titulo']) . ' - Portal de Notícias'
            : 'Notícia não encontrada - Portal de Notícias' ?>
    </title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" href="assets/CCMPR.png">
</head>
<body>

<header class="topo">
    <div class="container-topo">
        <div class="marca">
            <h1>Portal de Notícias</h1>
            <p>Leitura da notícia</p>
        </div>

        <div class="acoes-topo">
            <a href="index.php" class="botao-topo botao-login">Homepage</a>
            <?php if (isset($_SESSION['usuario_id'])): ?>
                <a href="criar.php" class="botao-topo botao-secundario">Criar notícia</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<main class="pagina-noticia">
    <?php if ($noticiaAtual): ?>
        <article class="caixa-noticia">
            <div class="imagem-principal-noticia">
                <img
                    src="<?= htmlspecialchars($noticiaAtual['imagem_principal'] ?: 'https://via.placeholder.com/900x500?text=Sem+Imagem') ?>"
                    alt="<?= htmlspecialchars($noticiaAtual['titulo']) ?>">
            </div>

            <div class="conteudo-noticia-completa">
                <h1 class="titulo-pagina-noticia"><?= htmlspecialchars($noticiaAtual['titulo']) ?></h1>
                <p class="subtitulo-pagina-noticia"><?= htmlspecialchars($noticiaAtual['subtitulo']) ?></p>

                <div class="bloco-texto-noticia">
                    
                    <p><?= htmlspecialchars($noticiaAtual['lide']) ?></p>
                </div>

                <div class="bloco-texto-noticia">
                    
                    <p><?= nl2br(htmlspecialchars($noticiaAtual['corpo'])) ?></p>
                </div>

                <div class="bloco-texto-noticia">
                    
                    <p><?= nl2br(htmlspecialchars($noticiaAtual['conclusao'])) ?></p>
                </div>

                <?php if (!empty($videoUrlFinal)): ?>
                    <section class="galeria-noticia">
                        <h2>Vídeo</h2>
                        <div class="video-noticia">
                            <?php if ($ehYoutube): ?>
                                <iframe
                                    src="<?= htmlspecialchars($videoUrlFinal) ?>"
                                    title="Vídeo da notícia"
                                    frameborder="0"
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                    allowfullscreen>
                                </iframe>
                            <?php else: ?>
                                <video controls>
                                    <source src="<?= htmlspecialchars($videoUrlFinal) ?>" type="video/mp4">
                                    Seu navegador não suporta vídeo.
                                </video>
                            <?php endif; ?>
                        </div>
                    </section>
                <?php endif; ?>

                <?php if (!empty($galeriaImagens)): ?>
                    <section class="galeria-noticia">
                        <h2>Galeria de imagens</h2>
                        <div class="grade-galeria">
                            <?php foreach ($galeriaImagens as $imagemGaleria): ?>
                                <div class="item-galeria">
                                    <img src="<?= htmlspecialchars($imagemGaleria) ?>" alt="Imagem da galeria da notícia">
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>

                <div class="acoes-noticia">
                    <a href="index.php" class="botao-voltar-noticia">Voltar para homepage</a>

                    <?php if (!isset($_SESSION['usuario_id'])): ?>
                        <a href="login.php" class="botao-ir-login">Área de login</a>
                    <?php endif; ?>

                    <?php if ($usuarioEhDono): ?>
                        <a href="editar.php?id=<?= (int) $noticiaAtual['id'] ?>" class="botao-editar">Editar</a>
                        <a href="excluir.php?id=<?= (int) $noticiaAtual['id'] ?>"
                           class="botao-excluir"
                           onclick="return confirm('Tem certeza que deseja excluir esta notícia?');">
                            Excluir
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </article>
    <?php else: ?>
        <section class="caixa-erro-noticia">
            <h2>Notícia não encontrada</h2>
            <p>A notícia que você tentou acessar não existe ou não está disponível.</p>

            <div class="acoes-noticia">
                <a href="index.php" class="botao-voltar-noticia">Voltar para homepage</a>
                <a href="login.php" class="botao-ir-login">Ir para login</a>
            </div>
        </section>
    <?php endif; ?>
</main>

<footer class="rodape">
    <p>&copy; <?= date('Y') ?> Portal de Notícias Monteiro News - Projeto escolar</p>
</footer>

</body>
</html>