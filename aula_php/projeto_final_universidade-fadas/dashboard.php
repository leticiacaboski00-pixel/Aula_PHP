
<?php

require_once __DIR__ . '/config/conexao.php';
require_once __DIR__ . '/includes/funcoes.php';

// ===============================
// INDICADORES DO DASHBOARD
// ===============================

// Total de alunas
$totalAlunas = $pdo->query("
    SELECT COUNT(*) FROM alunos
")->fetchColumn();

// Alunas ativas
$alunasAtivas = $pdo->query("
    SELECT COUNT(*) FROM alunos
    WHERE status = 'ativo'
")->fetchColumn();

// Alunas canceladas
$alunasCanceladas = $pdo->query("
    SELECT COUNT(*) FROM alunos
    WHERE status = 'cancelado'
")->fetchColumn();

// Total de cursos
$totalCursos = $pdo->query("
    SELECT COUNT(*) FROM cursos
")->fetchColumn();

// Total de categorias
$totalCategorias = $pdo->query("
    SELECT COUNT(*) FROM categorias_fada
")->fetchColumn();


// ===============================
// CURSOS POR CATEGORIA DE FADA
// ===============================

$sqlCursos = "
    SELECT
        cf.nome AS categoria,
        COUNT(c.id) AS quantidade
    FROM categorias_fada cf
    LEFT JOIN cursos c
        ON c.categoria_id = cf.id
    GROUP BY cf.id, cf.nome
    ORDER BY cf.nome
";

$cursosPorCategoria = $pdo->query($sqlCursos)
    ->fetchAll(PDO::FETCH_ASSOC);


// ===============================
// ALUNAS POR PERÍODO
// ===============================

$sqlPeriodos = "
    SELECT
        periodo,
        COUNT(*) AS quantidade
    FROM alunos
    WHERE status = 'ativo'
    GROUP BY periodo
    ORDER BY periodo
";

$alunasPorPeriodo = $pdo->query($sqlPeriodos)
    ->fetchAll(PDO::FETCH_ASSOC);


// ===============================
// ÚLTIMAS ALUNAS CADASTRADAS
// ===============================

$sqlUltimasAlunas = "
    SELECT
        a.id,
        a.nome,
        a.email,
        a.periodo,
        a.status,
        c.nome AS curso,
        cf.nome AS categoria
    FROM alunos a
    LEFT JOIN cursos c
        ON c.id = a.curso_id
    LEFT JOIN categorias_fada cf
        ON cf.id = a.categoria_id
    ORDER BY a.id DESC
    LIMIT 5
";

$ultimasAlunas = $pdo->query($sqlUltimasAlunas)
    ->fetchAll(PDO::FETCH_ASSOC);


// ===============================
// CONFIGURAÇÃO DA PÁGINA
// ===============================

$titulo = 'Painel Administrativo';
$raiz = '';

require_once __DIR__ . '/includes/header.php';

?>

<main class="container">

    <!-- TÍTULO -->
    <section class="pagina-titulo">

        <h1>✨ Painel Administrativo Lunaris</h1>

        <p>
            Bem-vinda ao painel de gerenciamento da
            Universidade de Magia e Fadas!
        </p>

    </section>


    <!-- ===============================
         INDICADORES
    ================================ -->

    <section class="dashboard-indicadores">

        <div class="card dashboard-card">

            <span class="dashboard-icone">🧚</span>

            <h3>Total de Alunas</h3>

            <strong><?= e($totalAlunas) ?></strong>

        </div>


        <div class="card dashboard-card">

            <span class="dashboard-icone">🌸</span>

            <h3>Alunas Ativas</h3>

            <strong><?= e($alunasAtivas) ?></strong>

        </div>


        <div class="card dashboard-card">

            <span class="dashboard-icone">🌙</span>

            <h3>Alunas Canceladas</h3>

            <strong><?= e($alunasCanceladas) ?></strong>

        </div>


        <div class="card dashboard-card">

            <span class="dashboard-icone">📚</span>

            <h3>Total de Cursos</h3>

            <strong><?= e($totalCursos) ?></strong>

        </div>


        <div class="card dashboard-card">

            <span class="dashboard-icone">🔮</span>

            <h3>Categorias de Fadas</h3>

            <strong><?= e($totalCategorias) ?></strong>

        </div>

    </section>


    <!-- ===============================
         ATALHOS
    ================================ -->

    <section class="dashboard-secao">

        <h2>✨ Acesso Rápido</h2>

        <div class="dashboard-atalhos">

            <a href="alunos/cadastrar.php" class="botao">
                🧚 Cadastrar Aluna
            </a>

            <a href="alunos/listar.php" class="botao">
                👥 Listar Alunas
            </a>

            <!-- CAMINHO CORRIGIDO -->
            <a href="cursos/cadastrar.php" class="botao">
                📚 Cadastrar Curso
            </a>

            <a href="cursos/listar.php" class="botao">
                🔮 Ver Cursos
            </a>

        </div>

    </section>


    <!-- ===============================
         CURSOS POR CATEGORIA
    ================================ -->

    <section class="dashboard-secao">

        <h2>🌷 Cursos por Categoria de Fada</h2>

        <div class="dashboard-lista">

            <?php if (count($cursosPorCategoria) > 0): ?>

                <?php foreach ($cursosPorCategoria as $item): ?>

                    <div class="dashboard-item">

                        <div>

                            <strong>
                                <?= e($item['categoria']) ?>
                            </strong>

                        </div>

                        <span class="dashboard-numero">

                            <?= e($item['quantidade']) ?>
                            curso(s)

                        </span>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <p>Nenhuma categoria cadastrada.</p>

            <?php endif; ?>

        </div>

    </section>


    <!-- ===============================
         ALUNAS POR PERÍODO
    ================================ -->

    <section class="dashboard-secao">

        <h2>🕰️ Alunas Ativas por Período</h2>

        <div class="dashboard-lista">

            <?php if (count($alunasPorPeriodo) > 0): ?>

                <?php foreach ($alunasPorPeriodo as $item): ?>

                    <div class="dashboard-item">

                        <strong>
                            <?= e($item['periodo']) ?>
                        </strong>

                        <span class="dashboard-numero">

                            <?= e($item['quantidade']) ?>
                            aluna(s)

                        </span>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <p>Nenhuma aluna ativa cadastrada.</p>

            <?php endif; ?>

        </div>

    </section>


    <!-- ===============================
         ÚLTIMAS ALUNAS CADASTRADAS
    ================================ -->

    <section class="dashboard-secao">

        <h2>🧚 Últimas Alunas Cadastradas</h2>

        <div class="tabela-responsiva">

            <table>

                <thead>

                    <tr>

                        <th>Nome</th>
                        <th>E-mail</th>
                        <th>Curso</th>
                        <th>Categoria</th>
                        <th>Período</th>
                        <th>Status</th>

                    </tr>

                </thead>


                <tbody>

                    <?php if (count($ultimasAlunas) > 0): ?>

                        <?php foreach ($ultimasAlunas as $aluna): ?>

                            <tr>

                                <td>
                                    <?= e($aluna['nome']) ?>
                                </td>

                                <td>
                                    <?= e($aluna['email']) ?>
                                </td>

                                <td>
                                    <?= e($aluna['curso'] ?? 'Não informado') ?>
                                </td>

                                <td>
                                    <?= e($aluna['categoria'] ?? 'Não informada') ?>
                                </td>

                                <td>
                                    <?= e($aluna['periodo']) ?>
                                </td>

                                <td>
                                    <?= e($aluna['status']) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="6">
                                Nenhuma aluna cadastrada até o momento.
                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

<?php

require_once __DIR__ . '/includes/footer.php';

?>
