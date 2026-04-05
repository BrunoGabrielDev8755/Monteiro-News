<?php
session_start();
require 'banco.php';

$banco = new Banco();
$conn = $banco->conectar();

$noticiasPorPagina = 4;
$paginaAtual = isset($_GET['pagina']) ? (int) $_GET['pagina'] : 1;
$paginaAtual = max(1, $paginaAtual);

$busca = trim($_GET['busca'] ?? '');
$temBusca = $busca !== '';

if ($temBusca) {
    $sqlTotal = "SELECT COUNT(*) FROM noticias 
                 WHERE titulo LIKE :busca OR subtitulo LIKE :busca";
    $stmtTotal = $conn->prepare($sqlTotal);
    $stmtTotal->execute([':busca' => '%' . $busca . '%']);
    $totalNoticias = (int) $stmtTotal->fetchColumn();
} else {
    $totalNoticias = (int) $conn->query("SELECT COUNT(*) FROM noticias")->fetchColumn();
}

$totalPaginas = max(1, (int) ceil($totalNoticias / $noticiasPorPagina));

if ($paginaAtual > $totalPaginas) {
    $paginaAtual = $totalPaginas;
}

$offset = ($paginaAtual - 1) * $noticiasPorPagina;

if ($temBusca) {
    $sql = "SELECT id, usuario_id, titulo, subtitulo, imagem_principal
            FROM noticias
            WHERE titulo LIKE :busca OR subtitulo LIKE :busca
            ORDER BY id DESC
            LIMIT :limite OFFSET :offset";

    $stmt = $conn->prepare($sql);
    $stmt->bindValue(':busca', '%' . $busca . '%', PDO::PARAM_STR);
    $stmt->bindValue(':limite', $noticiasPorPagina, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
} else {
    $sql = "SELECT id, usuario_id, titulo, subtitulo, imagem_principal
            FROM noticias
            ORDER BY id DESC
            LIMIT :limite OFFSET :offset";

    $stmt = $conn->prepare($sql);
    $stmt->bindValue(':limite', $noticiasPorPagina, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
}

$noticias = $stmt->fetchAll(PDO::FETCH_ASSOC);
$logado = isset($_SESSION['usuario_id']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Homepage - Portal de Monteiro News</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" href="assets/CCMPR.png">
</head>
<body>

<header class="topo">
    <div class="container-topo">
        <div class="marca">
            <h1>Portal de Notícias Monteiro News</h1>
            <p>Fique por dentro das principais manchetes</p>
        </div>

        <div class="acoes-topo">
            <?php if ($logado): ?>
                <a href="criar.php" class="botao-topo botao-secundario">Criar notícia</a>
                <a href="logout.php" class="botao-topo botao-login">Sair</a>
            <?php else: ?>
                <a href="login.php" class="botao-topo botao-login">Entrar</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<main class="conteudo">
    <section class="cabecalho-secao">
        <h2>Últimas notícias</h2>
        <p>Acompanhe as manchetes mais recentes do portal.</p>
    </section>

    <section class="barra-pesquisa">
        <form method="GET" action="">
            <div class="grupo-barra-pesquisa">
                <input
                    type="text"
                    name="busca"
                    placeholder="Pesquisar por título ou subtítulo..."
                    value="<?= htmlspecialchars($busca) ?>"
                >
                <button type="submit">Pesquisar</button>
            </div>
        </form>
    </section>

    <?php if ($temBusca): ?>
        <section class="resultado-busca">
            <p>
                Resultado da busca por:
                <strong><?= htmlspecialchars($busca) ?></strong>
            </p>
        </section>
    <?php endif; ?>

    <?php if (!empty($noticias)): ?>
        <section class="lista-noticias">
            <?php foreach ($noticias as $noticia): ?>
                <article class="card-noticia">
                    <div class="imagem-noticia">
                        <img
                            src="<?= htmlspecialchars($noticia['imagem_principal'] ?: 'https://via.placeholder.com/600x400?text=Sem+Imagem') ?>"
                            alt="<?= htmlspecialchars($noticia['titulo']) ?>">
                    </div>

                    <div class="conteudo-noticia">
                        <h3 class="titulo-noticia">
                            <a href="noticia.php?id=<?= (int) $noticia['id'] ?>">
                                <?= htmlspecialchars($noticia['titulo']) ?>
                            </a>
                        </h3>

                        <p class="subtitulo-noticia">
                            <?= htmlspecialchars($noticia['subtitulo']) ?>
                        </p>

                        <div class="acoes-card-noticia">
                            <a class="link-ler" href="noticia.php?id=<?= (int) $noticia['id'] ?>">Ler notícia</a>

                            <?php if ($logado && (int) $noticia['usuario_id'] === (int) $_SESSION['usuario_id']): ?>
                                <a class="botao-editar" href="editar.php?id=<?= (int) $noticia['id'] ?>">Editar</a>
                                <a
                                    class="botao-excluir"
                                    href="excluir.php?id=<?= (int) $noticia['id'] ?>"
                                    onclick="return confirm('Tem certeza que deseja excluir esta notícia?');">
                                    Excluir
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
    <?php else: ?>
        <section class="aviso-vazio">
            <?php if ($temBusca): ?>
                <p>Nenhuma notícia encontrada para essa pesquisa.</p>
            <?php else: ?>
                <p>Nenhuma notícia cadastrada ainda.</p>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <nav class="paginacao">
        <?php if ($paginaAtual > 1): ?>
            <a href="?pagina=<?= $paginaAtual - 1 ?>&busca=<?= urlencode($busca) ?>">&laquo;</a>
        <?php endif; ?>

        <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
            <?php if ($i === $paginaAtual): ?>
                <span class="ativo"><?= $i ?></span>
            <?php else: ?>
                <a href="?pagina=<?= $i ?>&busca=<?= urlencode($busca) ?>"><?= $i ?></a>
            <?php endif; ?>
        <?php endfor; ?>

        <?php if ($paginaAtual < $totalPaginas): ?>
            <a href="?pagina=<?= $paginaAtual + 1 ?>&busca=<?= urlencode($busca) ?>">&raquo;</a>
        <?php endif; ?>
    </nav>
    <footer class="rodape">
             <p>&copy; <?= date('Y') ?>Portal de Notícias Monteiro News - Projeto escolar</p>
    </footer>
</main>
</body>
</html>