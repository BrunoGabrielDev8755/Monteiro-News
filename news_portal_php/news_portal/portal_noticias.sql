CREATE DATABASE IF NOT EXISTS portal_noticias CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE portal_noticias;

CREATE TABLE IF NOT EXISTS noticias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(255) NOT NULL,
    subtitulo VARCHAR(255) NOT NULL,
    imagem_principal TEXT NOT NULL,
    lide TEXT NOT NULL,
    corpo LONGTEXT NOT NULL,
    conclusao TEXT NOT NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS noticia_galeria (
    id INT AUTO_INCREMENT PRIMARY KEY,
    noticia_id INT NOT NULL,
    imagem_url TEXT NOT NULL,
    FOREIGN KEY (noticia_id) REFERENCES noticias(id) ON DELETE CASCADE
);

INSERT INTO noticias (titulo, subtitulo, imagem_principal, lide, corpo, conclusao)
VALUES
('Portal pronto para receber notícias', 'Projeto escolar em PHP já pode receber e listar notícias cadastradas.', 'https://images.unsplash.com/photo-1495020689067-958852a7765e?auto=format&fit=crop&w=1200&q=80', 'O portal de notícias foi configurado para receber novas publicações por meio de um formulário simples e funcional.', 'A estrutura do sistema permite cadastrar título, subtítulo, imagem principal, lide, corpo e conclusão. Depois do cadastro, a notícia aparece automaticamente na homepage e pode ser aberta em uma página exclusiva. O projeto foi pensado para ser direto, visualmente organizado e fácil de demonstrar em apresentação escolar.', 'Com a base pronta, agora basta cadastrar notícias reais, revisar os textos e fazer o deploy.');
