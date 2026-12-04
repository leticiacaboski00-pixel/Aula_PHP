
<?php

// Conexão e funções auxiliares
require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../includes/funcoes.php';

$raiz = '../';
$titulo = 'Cursos';

// Receber filtros
$q = limpar($_GET['q'] ?? '');

$categF = filter_input(INPUT_GET, 'categoria', FILTER_VALIDATE_INT);
$categF = ($categF && $categF > 0) ? $categF : 0;

$ordem = $_GET['ordem'] ?? 'nome_asc';

// Opções de ordenação permitidas
$ordens = [
    'nome_asc'  => 'c.nome ASC',
    'nome_desc' => 'c.nome DESC',
    'recente'   => 'c.id DESC',
    'antigo'    => 'c.id ASC'
];

if (!isset($ordens[$ordem])) {
    $ordem = 'nome_asc';
}

// Montar filtros da consulta
$where = [];
$params = [];

if ($q !== '') {
    $where[] = 'c.nome LIKE :q';
    $params[':q'] = '%' . $q . '%';
}

if ($categF > 0) {
    $where[] = 'c.categoria_id = :cat';
    $params[':cat'] = $categF;
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Configuração da paginação
$porPagina = 5;

$pagina = filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT);
$pagina = ($pagina && $pagina > 0) ? $pagina : 1;

// Contar total de cursos
$sqlTotal = "SELECT COUNT(*)
             FROM cursos c
             $whereSql";

$st = $pdo->prepare($sqlTotal);

foreach ($params as $k => $v) {
    $st->bindValue($k, $v, $k === ':cat' ? PDO::PARAM_INT : PDO::PARAM_STR);
}

$st->execute();

$total = (int) $st->fetchColumn();

$totalPaginas = max(1, (int) ceil($total / $porPagina));

$pagina = min($pagina, $totalPaginas);

// Buscar cursos e suas categorias
$sql = "SELECT
            c.id,
            c.nome,
            c.descricao,
            c.carga_horaria,
            c.categoria_id,
            cat.nome AS categoria

        FROM cursos c

        INNER JOIN categorias cat
            ON cat.id = c.categoria_id

        $whereSql

        ORDER BY {$ordens[$ordem]}

        LIMIT :limite OFFSET :offset";

$st = $pdo->prepare($sql);

// Vincular parâmetros dos filtros
foreach ($params as $k => $v) {
    $st->bindValue($k, $v, $k === ':cat' ? PDO::PARAM_INT : PDO::PARAM_STR);
}

// Vincular paginação
$st->bindValue(':limite', $porPagina, PDO::PARAM_INT);

$st->bindValue(
    ':offset',
    ($pagina - 1) * $porPagina,
    PDO::PARAM_INT
);

$st->execute();

$cursos = $st->fetchAll(PDO::FETCH_ASSOC);

// Buscar categorias de fadas
$stCategorias = $pdo->prepare(
    'SELECT id, nome FROM categorias ORDER BY nome ASC'
);

$stCategorias->execute();

$categorias = $stCategorias->fetchAll(PDO::FETCH_ASSOC);

// Preservar filtros na paginação
$mantem = [
    'q' => $q,
    'categoria' => $categF,
    'ordem' => $ordem
];

// Exibir página
include __DIR__ . '/../includes/header.php';

?>

<h1 class="titulo-pagina">🧪 Cursos de Magia e Poções</h1>

<?php mostrarFlash(); ?>

<p>
    <a class="botao" href="cadastrar.php">
        + Novo curso
    </a>
</p>

<!-- Formulário de pesquisa e filtros -->
<form method="get" class="filtros">

    <input
        type="text"
        name="q"
        placeholder="Buscar curso pelo nome..."
        value="<?= e($q) ?>"
    >

    <select name="categoria">

        <option value="">Todas as categorias</option>

        <?php foreach ($categorias as $c): ?>

            <option
                value="<?= (int) $c['id'] ?>"
                <?= $categF == $c['id'] ? 'selected' : '' ?>
            >
                <?= e($c['nome']) ?>
            </option>

        <?php endforeach; ?>

    </select>

    <select name="ordem">

        <option value="nome_asc"
            <?= $ordem === 'nome_asc' ? 'selected' : '' ?>>
            Nome A-Z
        </option>

        <option value="nome_desc"
            <?= $ordem === 'nome_desc' ? 'selected' : '' ?>>
            Nome Z-A
        </option>

        <option value="recente"
            <?= $ordem === 'recente' ? 'selected' : '' ?>>
            Mais recente
        </option>

        <option value="antigo"
            <?= $ordem === 'antigo' ? 'selected' : '' ?>>
            Mais antigo
        </option>

    </select>

    <button class="botao" type="submit">
        Filtrar
    </button>

    <a class="botao secundario" href="listar.php">
        Limpar
    </a>

</form>

<!-- Resultado da pesquisa -->
<p class="info">
    <?= $total ?> curso(s) encontrado(s).
</p>

<div class="tabela-wrap">

    <table class="tabela">

        <thead>
            <tr>
                <th>Curso</th>
                <th>Descrição</th>
                <th>Carga horária</th>
                <th>Categoria de fada</th>
                <th>Ações</th>
            </tr>
        </thead>

        <tbody>

            <?php if (empty($cursos)): ?>

                <tr>
                    <td colspan="5" class="centro">
                        Nenhum curso encontrado.
                    </td>
                </tr>

            <?php endif; ?>

            <?php foreach ($cursos as $c): ?>

                <tr>

                    <td>
                        <?= e($c['nome']) ?>
                    </td>

                    <td>
                        <?= e($c['descricao']) ?>
                    </td>

                    <td>
                        <?= (int) $c['carga_horaria'] ?>h
                    </td>

                    <td>
                        <?= e($c['categoria']) ?>
                    </td>

                    <td class="acoes">

                        <a href="editar.php?id=<?= (int) $c['id'] ?>">
                            Editar
                        </a>

                        <a
                            class="excluir"
                            href="excluir.php?id=<?= (int) $c['id'] ?>"
                        >
                            Excluir
                        </a>

                    </td>

                </tr>

            <?php endforeach; ?>

        </tbody>

    </table>

</div>

<!-- Paginação -->
<?php

paginacao($pagina, $totalPaginas, $mantem);

include __DIR__ . '/../includes/footer.php';

?>
