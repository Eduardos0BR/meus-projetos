<?php
require_once '../config/db.php';
// Query para buscar filmes E calcular a média de avaliações e a contagem de favoritos
$query = "
    SELECT
        f.id,
        f.titulo,
        f.poster_url,
        f.data_lancamento,
        COALESCE(AVG(a.estrelas), 0) AS media_avaliacao,
        COUNT(a.id) AS total_avaliacoes,
        (SELECT COUNT(fav.id) FROM favoritos fav WHERE fav.filme_id = f.id) AS total_favoritos
    FROM
        filmes f
    LEFT JOIN
        avaliacoes a ON f.id = a.filme_id
    GROUP BY
        f.id
    ORDER BY
        f.id DESC
";
$stmt = $pdo->query($query);
$filmes = $stmt->fetchAll(PDO::FETCH_ASSOC);
$mensagem_status = '';
if (isset($_GET['status']) && $_GET['status'] == 'cadastro_sucesso') {
    $mensagem_status = "Filme cadastrado com sucesso!";
}
// Simulação de usuário para o botão Favoritar (Ajuste isso para seu sistema de login!)
$usuario_logado_id = 1;
// Buscar filmes favoritados pelo usuário logado para marcar na lista
$favoritos_stmt = $pdo->prepare("SELECT filme_id FROM favoritos WHERE usuario_id = ?");
$favoritos_stmt->execute([$usuario_logado_id]);
$favoritos = $favoritos_stmt->fetchAll(PDO::FETCH_COLUMN);
$filmes_favoritos = array_flip($favoritos); // Para busca rápida no loop
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Catálogo de Filmes</title>
    <style>
        .filme-card {
            border: 1px solid #ccc;
            padding: 10px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
        }
        .filme-card img {
            width: 100px;
            height: auto;
            margin-right: 15px;
        }
        .favorito { color: gold; font-weight: bold; }
    </style>
</head>
<body>
    <h1>Catálogo de Filmes</h1>
    <?php if ($mensagem_status): ?>
        <p style="color: green;"><?= htmlspecialchars($mensagem_status) ?></p>
    <?php endif; ?>
    <p><a href="cadastrar.php">:soma_forte: Cadastrar Novo Filme</a></p>
    <?php if (empty($filmes)): ?>
        <p>Nenhum filme cadastrado. Comece adicionando um!</p>
    <?php else: ?>
        <?php foreach ($filmes as $filme):
            $media = round($filme['media_avaliacao'], 1);
            $is_favorito = isset($filmes_favoritos[$filme['id']]);
        ?>
            <div class="filme-card">
                <img src="<?= htmlspecialchars($filme['poster_url']) ?>" alt="Poster do Filme">
                <div>
                    <h2><a href="filme.php?id=<?= $filme['id'] ?>"><?= htmlspecialchars($filme['titulo']) ?></a></h2>
                    <p>Lançamento: <?= htmlspecialchars($filme['data_lancamento']) ?></p>
                    <p>
                        **Avaliação Média:** **<?= $media ?>/5.0** (<?= $filme['total_avaliacoes'] ?> votos)
                    </p>
                    <p>
                        <?= $is_favorito ? '<span class="favorito">:estrela: Favoritado</span>' : ':estrela: ' ?>
                        (<?= $filme['total_favoritos'] ?> favoritos)
                    </p>
                    <p>
                        <a href="filme.php?id=<?= $filme['id'] ?>">Ver Detalhes, Comentar e Avaliar</a>
                    </p>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>