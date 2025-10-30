CRIATE TABLE Avaliacao (
    id INT AUTO_INCREMENT PRIMARY KEY,
    filme_id INT NOT NULL,
    usuario_id INT NOT NULL,
    estrelas INT CHECK (estrelas >= 1 AND estrelas <= 5),
    data_avaliacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (filme_id) REFERENCES filmes(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
);