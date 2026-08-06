USE biblioteca_db;

-- Atualizar a tabela de recursos para livros
ALTER TABLE recursos 
ADD COLUMN autor VARCHAR(100),
ADD COLUMN editora VARCHAR(100),
ADD COLUMN ano_publicacao YEAR,
ADD COLUMN isbn VARCHAR(20),
ADD COLUMN num_paginas INT,
ADD COLUMN sinopse TEXT,
ADD COLUMN categoria_id INT,
ADD COLUMN quantidade INT DEFAULT 1;

-- Criar tabela de categorias
CREATE TABLE IF NOT EXISTS categorias (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nome VARCHAR(100) NOT NULL,
    descricao TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Inserir categorias de livros
INSERT INTO categorias (nome, descricao) VALUES
('Ficção Científica', 'Livros de ficção científica e fantasia'),
('Romance', 'Livros de romance e drama'),
('Suspense', 'Livros de suspense e mistério'),
('Autoajuda', 'Livros de desenvolvimento pessoal'),
('Infantil', 'Livros infantis e juvenis'),
('Biografia', 'Biografias e memórias'),
('História', 'Livros de história e geografia'),
('Tecnologia', 'Livros de tecnologia e programação'),
('Saúde', 'Livros de saúde e bem-estar'),
('Religião', 'Livros religiosos e espiritualidade');

-- Renomear recursos para livros
ALTER TABLE recursos RENAME TO livros;

-- Adicionar índice para categoria
ALTER TABLE livros ADD INDEX idx_categoria (categoria_id);

-- Adicionar categoria para os livros existentes
UPDATE livros SET 
    categoria_id = 1,
    autor = 'Autor Desconhecido',
    editora = 'Editora Padrão',
    ano_publicacao = 2020,
    isbn = '0000000000000',
    num_paginas = 100,
    sinopse = 'Sinopse do livro',
    quantidade = 1
WHERE categoria_id IS NULL;

-- Adicionar foreign key
ALTER TABLE livros ADD CONSTRAINT fk_livro_categoria 
FOREIGN KEY (categoria_id) REFERENCES categorias(id);

-- Atualizar a tabela de agendamentos para empréstimos
ALTER TABLE agendamentos 
ADD COLUMN data_devolucao DATE,
ADD COLUMN data_entrega DATE,
ADD COLUMN renovacoes INT DEFAULT 0;
