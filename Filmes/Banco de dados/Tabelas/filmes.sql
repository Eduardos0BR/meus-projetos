CREATE TABLE filmes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(255) NOT NULL,
    descricao TEXT,
    data_lancamento DATE,
    tmdb_id INT UNIQUE COMMENT 'ID do filme na base de dados TMDB',
);