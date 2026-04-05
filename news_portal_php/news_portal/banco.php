<?php
class Banco
{
    private string $host = 'localhost';
    private string $nomeBanco = 'portal_noticias';
    private string $usuario = 'root';
    private string $senha = "";

    private ?PDO $conexao = null;

    public function conectar(): PDO
    {
        if ($this->conexao === null) {
            $dsn = "mysql:host={$this->host};dbname={$this->nomeBanco};charset=utf8mb4";

            try {
                $this->conexao = new PDO($dsn, $this->usuario, $this->senha);
                $this->conexao->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                $this->conexao->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            } catch (PDOException $erro) {
                die('Erro ao conectar com o banco de dados: ' . $erro->getMessage());
            }
        }

        return $this->conexao;
    }
}
