<?php
require_once '../config/db.php';

$mensagem = '';
$usuario_logado_id = 1;
// --- LÓGICA DE PROCESSAMENTO DO FORMULÁRIO ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo = filter_input(INPUT_POST, 'titulo', FILTER_SANITIZE_SPECIAL_CHARS);
    $descricao = filter_input(INPUT_POST, 'descricao', FILTER_SANITIZE_SPECIAL_CHARS);
    $data_lancamento = filter_input(INPUT_POST, 'data_lancamento', FILTER_SANITIZE_STRING);
    $poster_url = '';
    // Processamento do Upload da Imagem
    if (isset($_FILES["poster"]) && $_FILES["poster"]["error"] == UPLOAD_ERR_OK) {
        $target_dir = "uploads/"; // Diretório dentro de 'public/'
        $file_name = basename($_FILES["poster"]["name"]);
        $imageFileType = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $new_file_name = uniqid('poster_') . "." . $imageFileType;
        $target_file = $target_dir . $new_file_name;
        // Verifica se é imagem real
        $check = getimagesize($_FILES["poster"]["tmp_name"]);
        if($check !== false) {
            // Tenta mover o arquivo
            if (move_uploaded_file($_FILES["poster"]["tmp_name"], $target_file)) {
                $poster_url = $target_file; // Caminho relativo para o DB
            } else {
                $mensagem = "Erro ao mover o arquivo de poster.";
            }
        } else {
            $mensagem = "O arquivo enviado não é uma imagem válida.";
        }
    }
    // Se o upload ou a URL TMDB (se implementado) for bem-sucedido
    if (!empty($titulo) && !empty($poster_url)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO filmes (titulo, descricao, poster_url, data_lancamento) VALUES (?, ?, ?, ?)");
            $stmt->execute([$titulo, $descricao, $poster_url, $data_lancamento]);
            $mensagem = "Filme '{$titulo}' cadastrado com sucesso!";
            // Redireciona após sucesso para evitar reenvio
            header("Location: index.php?status=cadastro_sucesso");
            exit();
        } catch (PDOException $e) {
            $mensagem = "Erro ao salvar no banco de dados: " . $e->getMessage();
        }
    } else if (empty($mensagem)) {
        $mensagem = "Título e Poster são obrigatórios.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Cadastrar Novo Filme</title>
</head>
<body>
    <h1>Cadastrar Novo Filme</h1>
    <p><a href="index.php">← Voltar para a Lista</a></p>
    <?php if ($mensagem): ?>
        <p style="color: red;"><?= $mensagem ?></p>
    <?php endif; ?>
    <form action="cadastrar.php" method="POST" enctype="multipart/form-data">
        <div>
            <label for="titulo">Título:</label>
            <input type="text" id="titulo" name="titulo" required>
        </div>
        <div>
            <label for="descricao">Descrição:</label>
            <textarea id="descricao" name="descricao"></textarea>
        </div>
        <div>
            <label for="data_lancamento">Data de Lançamento:</label>
            <input type="date" id="data_lancamento" name="data_lancamento">
        </div>
        <div>
            <label for="poster">Poster (Upload de Imagem):</label>
            <input type="file" id="poster" name="poster" accept="image/*" required>
        </div>
        <button type="submit">Cadastrar Filme</button>
    </form>
</body>
</html>