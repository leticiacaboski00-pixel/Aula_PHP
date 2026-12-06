
<?php

// ===============================
// CONEXÃO E FUNÇÕES AUXILIARES
// ===============================

require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../includes/funcoes.php';

$raiz = '../';
$titulo = 'Cursos';

// ===============================
// RECEBER FILTROS
// ===============================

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

// ===============================
// MONTAR FILTROS
// ===============================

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

$whereSql = $where
    ? 'WHERE ' . implode(' AND ', $where)
    : '';


// ===============================
// CONFIGURAÇÃO DA PAGINAÇÃO
// ===============================

$porPagina = 5;

$pagina = filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT);
$pagina = ($pagina && $pagina > 0) ? $pagina : 1;


// ===============================
// CONTAR TOTAL DE CURSOS
// ===============================

$sqlTotal = "
    SELECT COUNT(*)
    FROM cursos c
    $whereSql
";

$st = $pdo->prepare($sqlTotal);

foreach ($params as $k => $v) {

    $st->bindValue(
        $k,
        $v,
        $k === ':cat' ? PDO::PARAM_INT : PDO::PARAM_STR
    );

}

$st->execute();

$total = (int) $st->fetchColumn();

$totalPaginas = max(
    1,
    (int) ceil($total / $porPagina)
);

$pagina = min($pagina, $totalPaginas);


// ===============================
// BUSCAR CURSOS
// INCLUIR CATEGORIA E MATRÍCULAS
// ===============================

$sql = "
    SELECT
        c.id,
        c.nome,
        c.descricao,
        c.carga_horaria,
        c.categoria_id,

        cf.nome AS categoria,

        COUNT(a.id) AS total_alunas

    FROM cursos c

    INNER JOIN categorias_fada cf
        ON cf.id = c.categoria_id

    LEFT JOIN alunos a
        ON a.curso_id = c.id

    $whereSql

    GROUP BY
        c.id,
        c.nome,
        c.descricao,
        c.carga_horaria,
        c.categoria_id,
        cf.nome

    ORDER BY {$ordens[$ordem]}

    LIMIT :limite OFFSET :offset
";

$st = $pdo->prepare($sql);


// Vincular parâmetros dos filtros
foreach ($params as $k => $v) {

    $st->bindValue(
        $k,
        $v,
        $k === ':cat' ? PDO::PARAM_INT : PDO::PARAM_STR
    );

}


// Vincular paginação
$st->bindValue(
    ':limite',
    $porPagina,
    PDO::PARAM_INT
);

$st->bindValue(
    ':offset',
    ($pagina - 1) * $porPagina,
    PDO::PARAM_INT
);

$st->execute();

$cursos = $st->fetchAll(PDO::FETCH_ASSOC);


// ===============================
// BUSCAR CATEGORIAS DE FADAS
// ===============================

$stCategorias = $pdo->prepare("
    SELECT id, nome
    FROM categorias_fada
    ORDER BY nome ASC
");

$stCategorias->execute();

$categorias = $stCategorias->fetchAll(PDO::FETCH_ASSOC);


// ===============================
// PRESERVAR FILTROS
// NA PAGINAÇÃO
// ===============================

$mantem = [
    'q' => $q,
    'categoria' => $categF,
    'ordem' => $ordem
];


// ===============================
// EXIBIR PÁGINA
// ===============================

include __DIR__ . '/../includes/header.php';

?>

<main class="container">

    <h1 class="titulo-pagina">
        🧪 Cursos de Magia e Poções
    </h1>

    <?php mostrarFlash(); ?>


    <!-- ===============================
         NOVO CURSO
    ================================ -->

    <p>
        <a class="botao" href="cadastrar.php">
            + Novo curso
        </a>
    </p>


    <!-- ===============================
         PESQUISA E FILTROS
    ================================ -->

    <form method="get" class="filtros">

        <input
            type="text"
            name="q"
            placeholder="Buscar curso pelo nome..."
            value="<?= e($q) ?>"
        >

        <select name="categoria">

            <option value="">
                Todas as categorias
            </option>

            <?php foreach ($categorias as $categoria): ?>

                <option
                    value="<?= (int) $categoria['id'] ?>"
                    <?= $categF == $categoria['id'] ? 'selected' : '' ?>
                >
                    <?= e($categoria['nome']) ?>
                </option>

            <?php endforeach; ?>

        </select>


        <select name="ordem">

            <option
                value="nome_asc"
                <?= $ordem === 'nome_asc' ? 'selected' : '' ?>
            >
                Nome A-Z
            </option>

            <option
                value="nome_desc"
                <?= $ordem === 'nome_desc' ? 'selected' : '' ?>
            >
                Nome Z-A
            </option>

            <option
                value="recente"
                <?= $ordem === 'recente' ? 'selected' : '' ?>
            >
                Mais recente
            </option>

            <option
                value="antigo"
                <?= $ordem === 'antigo' ? 'selected' : '' ?>
            >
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


    <!-- ===============================
         RESULTADOS
    ================================ -->

    <p class="info">

        <?= $total ?> curso(s) encontrado(s).

    </p>


    <!-- ===============================
         TABELA DE CURSOS
    ================================ -->

    <div class="tabela-wrap">

        <table class="tabela">

            <thead>

                <tr>

                    <th>Curso</th>
                    <th>Descrição</th>
                    <th>Carga horária</th>
                    <th>Categoria de fada</th>
                    <th>Alunas matriculadas</th>
                    <th>Ações</th>

                </tr>

            </thead>


            <tbody>

                <?php if (empty($cursos)): ?>

                    <tr>

                        <td colspan="6" class="centro">

                            Nenhum curso encontrado.

                        </td>

                    </tr>

                <?php endif; ?>


                <?php foreach ($cursos as $c): ?>

                    <?php

                    $totalAlunas = (int) $c['total_alunas'];

                    ?>


                    <tr>

                        <!-- NOME -->
                        <td>
                            <?= e($c['nome']) ?>
                        </td>


                        <!-- DESCRIÇÃO -->
                        <td>
                            <?= e($c['descricao']) ?>
                        </td>


                        <!-- CARGA HORÁRIA -->
                        <td>
                            <?= (int) $c['carga_horaria'] ?>h
                        </td>


                        <!-- CATEGORIA -->
                        <td>
                            <?= e($c['categoria']) ?>
                        </td>


                        <!-- TOTAL DE ALUNAS -->
                        <td>

                            <?php if ($totalAlunas > 0): ?>

                                <strong>
                                    🧚 <?= $totalAlunas ?>
                                </strong>

                            <?php else: ?>

                                <span>
                                    0 alunas
                                </span>

                            <?php endif; ?>

                        </td>


                        <!-- AÇÕES -->
                        <td class="acoes">

                            <a href="editar.php?id=<?= (int) $c['id'] ?>">
                                Editar
                            </a>


                            <?php if ($totalAlunas === 0): ?>

                                <!-- CURSO SEM ALUNAS: PODE EXCLUIR -->

                                <a
                                    class="excluir"
                                    href="excluir.php?id=<?= (int) $c['id'] ?>"
                                >
                                    Excluir
                                </a>

                            <?php else: ?>

                                <!-- CURSO COM ALUNAS: EXCLUSÃO BLOQUEADA -->

                                <span
                                    class="excluir"
                                    title="Este curso possui alunas matriculadas e não pode ser excluído."
                                    style="opacity: 0.45; cursor: not-allowed;"
                                >
                                    🔒 Excluir bloqueado
                                </span>

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>


    <!-- ===============================
         PAGINAÇÃO
    ================================ -->

    <?php

    paginacao(
        $pagina,
        $totalPaginas,
        $mantem
    );

    ?>

</main>


<?php

include __DIR__ . '/../includes/footer.php';

?>
