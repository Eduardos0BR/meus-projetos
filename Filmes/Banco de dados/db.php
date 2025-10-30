<?php

define('DB_HOST', 'localhost');
define('DB_NAME', 'catalogo_filmes');
define('DB_USER', 'root');
define('DB_PASS', '123456');

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erro na conexão com o banco de dados: " . $e->getMessage());
}
?>