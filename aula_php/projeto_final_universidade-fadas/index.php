<?php

require_once __DIR__ . '/config/conexao.php';
require_once __DIR__ . '/includes/funcoes.php';

$raiz = '';
$titulo = 'Início';

// Buscar todas as categorias e seus respectivos cursos
$sql = "SELECT
            f.id AS categoria_id,
            f.nome AS categoria,
            f.descricao AS descricao_categoria,
            c.id AS curso_id,
            c.nome AS curso,
            c.descricao,
            c.carga_horaria
        FROM categorias_fada f
        LEFT JOIN cursos c
            ON c.categoria_id = f.id
        ORDER BY f.id ASC, c.id ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute();

$resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Organizar os cursos por categoria
$categorias = [];

foreach ($resultados as $linha) {

    $id = $linha['categoria_id'];

    if (!isset($categorias[$id])) {
        $categorias[$id] = [
            'nome' => $linha['categoria'],
            'descricao' => $linha['descricao_categoria'],
            'cursos' => []
        ];
    }

    if ($linha['curso_id'] !== null) {
        $categorias[$id]['cursos'][] = [
            'nome' => $linha['curso'],
            'descricao' => $linha['descricao'],
            'carga_horaria' => $linha['carga_horaria']
        ];
    }
}

include __DIR__ . '/includes/header.php';

?>

<section class="banner-inicial">
    <div class="banner-conteudo">
        <h1>Sejam bem-vindos à nossa universidade de magias e fadas!</h1>

        <!-- Botão grande, centralizado, embaixo do texto -->
        <a href="instituicao.php" class="botao-historia">✨ Conheça nossa história</a>
    </div>
</section>

<h2 class="titulo-secao">🧪 Cursos por categoria de fada</h2>

<?php foreach ($categorias as $categoria): ?>
    <section class="bloco-categoria">
        <h3><?= e($categoria['nome']) ?></h3>
        <p class="info"><?= e($categoria['descricao']) ?></p>

        <?php if (empty($categoria['cursos'])): ?>
            <p class="info">Nenhum curso cadastrado nesta categoria ainda.</p>
        <?php else: ?>
            <div class="cards">
                <?php foreach ($categoria['cursos'] as $curso): ?>
                    <article class="card">
                        <h3><?= e($curso['nome']) ?></h3>
                        <p><?= e($curso['descricao']) ?></p>
                        <span class="selo claro"><?= (int)$curso['carga_horaria'] ?>h</span>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
<?php endforeach; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>