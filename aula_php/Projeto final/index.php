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
    <h1>Sejam bem-vindos à nossa universidade de magias e fadas!</h1>
</section>
