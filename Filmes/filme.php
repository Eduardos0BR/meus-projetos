<?php
require_once '../config/db.php';
$filme_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$usuario_logado_id = 1;
$mensagem = '';
if (!$filme_id) {
    header("Location: index.php");
    exit();
}
// Comentar
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'comentar') {
    $conteudo = filter_input(INPUT_POST, 'conteudo', FILTER_SANITIZE_SPECIAL_CHARS);
    if (!empty($conteudo)) {
        $stmt = $pdo->prepare("INSERT INTO comentarios (filme_id, usuario_id, conteudo) VALUES (?, ?, ?)");
        $stmt->execute([$filme_id, $usuario_logado_id, $conteudo]);
        $mensagem = "Comentário enviado!";
    }
}
// Avaliar
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'avaliar') {
    $filme_id = $_POST['filme_id'];
    $estrelas = $_POST['estrelas'];

    if ($estrelas < 1 || $estrelas > 5) {
        echo json_encode(['status' => 'erro', 'mensagem' => 'Avaliação inválida.']);
        exit;
    }

    // Verifica se o usuário já avaliou o filme
    $stmt = $pdo->prepare("SELECT * FROM avaliacoes WHERE filme_id = ? AND usuario_id = ?");
    $stmt->execute([$filme_id, $usuario_id]);
    $avaliacao_existente = $stmt->fetch();

    if ($avaliacao_existente) {
        // Atualiza a avaliação existente
        $stmt = $pdo->prepare("UPDATE avaliacoes SET nota = ? WHERE filme_id = ? AND usuario_id = ?");
        $stmt->execute([$nota, $filme_id, $usuario_id]);
        echo json_encode(['status' => 'atualizado']);
    } else {
        // Insere nova avaliação
        $stmt = $pdo->prepare("INSERT INTO avaliacoes (filme_id, usuario_id, nota) VALUES (?, ?, ?)");
        $stmt->execute([$filme_id, $usuario_id, $nota]);
        echo json_encode(['status' => 'inserido']);
    }
}

// Favoritar
$usuario_id = 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'favoritar') {
    $filme_id = $_POST['filme_id'];

    // Verifica se o filme já está favoritado
    $stmt = $pdo->prepare("SELECT * FROM favoritos WHERE filme_id = ? AND usuario_id = ?");
    $stmt->execute([$filme_id, $usuario_id]);
    $is_favorited = $stmt->fetchColumn() > 0;

    if ($is_favorited) {
        // Remove dos favoritos
        $stmt = $pdo->prepare("DELETE FROM favoritos WHERE filme_id = ? AND usuario_id = ?");
        $stmt->execute([$filme_id, $usuario_id]);
        echo json_encode(['status' => 'removido']);
    } else {
        // Adiciona aos favoritos
        $stmt = $pdo->prepare("INSERT INTO favoritos (filme_id, usuario_id) VALUES (?, ?)");
        $stmt->execute([$filme_id, $usuario_id]);
        echo json_encode(['status' => 'adicionado']);
    }
}

// Buscar detalhes do filme e média de avaliação
$stmt = $pdo->prepare("
    SELECT
        f.*,
        COALESCE(AVG(a.estrelas), 0) AS media_avaliacao,
        COUNT(a.id) AS total_avaliacoes
    FROM
        filmes f
    LEFT JOIN
        avaliacoes a ON f.id = a.filme_id
    WHERE
        f.id = ?
    GROUP BY
        f.id
");
$stmt->execute([$filme_id]);
$filme = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$filme) {
    echo "Filme não encontrado.";
    exit();
}
// Buscar comentários
$comentarios_stmt = $pdo->prepare("
    SELECT
        c.*,
        u.nome AS nome_usuario
    FROM
        comentarios c
    LEFT JOIN
        usuarios u ON c.usuario_id = u.id
    WHERE
        c.filme_id = ?
    ORDER BY c.data_comentario DESC
");
$comentarios_stmt->execute([$filme_id]);
$comentarios = $comentarios_stmt->fetchAll(PDO::FETCH_ASSOC);
// Verificar se o filme está favoritado pelo usuário logado
$favorito_stmt = $pdo->prepare("SELECT COUNT(*) FROM favoritos WHERE filme_id = ? AND usuario_id = ?");
$favorito_stmt->execute([$filme_id, $usuario_logado_id]);
$is_favorito = $favorito_stmt->fetchColumn() > 0;
$media = round($filme['media_avaliacao'], 1);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($filme['titulo']) ?></title>
    <style>
        .poster { float: left; margin-right: 20px; }
        .poster img { width: 200px; }
        .comentarios { clear: both; margin-top: 20px; }
        .comentario-item { border-left: 3px solid #007bff; padding: 10px; margin-bottom: 10px; background: #f8f9fa; }
    </style>
</head>
<body>
    <p><a href="index.php">← Voltar para a Lista</a></p>
    <h1><?= htmlspecialchars($filme['titulo']) ?></h1>
    <?php if ($mensagem): ?>
        <p style="color: green;"><?= $mensagem ?></p>
    <?php endif; ?>
    <div class="poster">
        <img src="<?= htmlspecialchars($filme['poster_url']) ?>" alt="Poster">
    </div>
    <div>
        <p><strong>Descrição:</strong> <?= nl2br(htmlspecialchars($filme['descricao'])) ?></p>
        <p><strong>Lançamento:</strong> <?= htmlspecialchars($filme['data_lancamento']) ?></p>
        <p>
            **Avaliação Média:** <strong style="font-size: 1.2em;"><?= $media ?>/5.0</strong>
            (<?= $filme['total_avaliacoes'] ?> votos)
        </p>
        <form action="filme.php?id=<?= $filme_id ?>" method="POST" style="display: inline;">
            <input type="hidden" name="acao" value="favoritar">
            <input type="hidden" name="filme_id" value="<?= $filme_id ?>">
            <button type="submit" style="padding: 10px; background: <?= $is_favorito ? 'red' : 'green' ?>; color: white; border: none; cursor: pointer;">
                <?= $is_favorito ? '⭐ Desfavoritar' : '⭐ Favoritar' ?>
            </button>
        </form>
        <form action="filme.php?id=<?= $filme_id ?>" method="POST" style="margin-top: 15px;">
            <input type="hidden" name="acao" value="avaliar">
            <input type="hidden" name="filme_id" value="<?= $filme_id ?>">
            <label for="estrelas">Avaliar (1-5 Estrelas):</label>
            <select name="estrelas" id="estrelas" required>
                <option value="1">1 Estrela</option>
                <option value="2">2 Estrelas</option>
                <option value="3">3 Estrelas</option>
                <option value="4">4 Estrelas</option>
                <option value="5">5 Estrelas</option>
            </select>
            <button type="submit">Avaliar</button>
        </form>
    </div>
    <div class="comentarios">
        <h2>Comentários</h2>
        <form action="filme.php?id=<?= $filme_id ?>" method="POST" style="margin-bottom: 20px;">
            <input type="hidden" name="acao" value="comentar">
            <label for="conteudo">Deixe seu Comentário (Como Usuário ID: <?= $usuario_logado_id ?>):</label>
            <textarea id="conteudo" name="conteudo" rows="3" required style="width: 100%;"></textarea>
            <button type="submit">Enviar Comentário</button>
        </form>
        <?php if (empty($comentarios)): ?>
            <p>Seja o primeiro a comentar!</p>
        <?php else: ?>
            <?php foreach ($comentarios as $comentario): ?>
                <div class="comentario-item">
                    <p><strong>Usuário:</strong> <?= htmlspecialchars($comentario['nome_usuario'] ?? 'Anônimo') ?></p>
                    <p><?= nl2br(htmlspecialchars($comentario['conteudo'])) ?></p>
                    <small>Postado em: <?= date('d/m/Y H:i', strtotime($comentario['data_comentario'])) ?></small>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html>