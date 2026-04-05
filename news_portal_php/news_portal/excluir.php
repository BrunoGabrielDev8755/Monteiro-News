<?php
session_start();
require 'banco.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    header('Location: index.php');
    exit;
}

try {
    $banco = new Banco();
    $conn = $banco->conectar();

    $stmt = $conn->prepare("SELECT id, usuario_id FROM noticias WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $noticia = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$noticia || (int) $noticia['usuario_id'] !== (int) $_SESSION['usuario_id']) {
        die('Você não tem permissão para excluir esta notícia.');
    }

    $stmtGaleria = $conn->prepare("DELETE FROM noticia_galeria WHERE noticia_id = :noticia_id");
    $stmtGaleria->execute([':noticia_id' => $id]);

    $stmtExcluir = $conn->prepare("DELETE FROM noticias WHERE id = :id");
    $stmtExcluir->execute([':id' => $id]);

    header('Location: index.php');
    exit;
} catch (PDOException $e) {
    die('Erro ao excluir notícia: ' . $e->getMessage());
}