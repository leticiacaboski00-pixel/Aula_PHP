
<?php

require '../config/conexao.php';
require '../includes/funcoes.php';

// ===============================
// CONFIGURAÇÕES
// ===============================

$raiz = '../';
$titulo = 'Excluir curso';

// ===============================
// RECEBER ID DO CURSO
// ===============================

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
}

if (!$id) {
    flash('Curso inválido.', 'erro');
    redirecionar('listar.php');
}

// ===============================
// BUSCAR CURSO
// ===============================

$st = $pdo->prepare("
    SELECT *
    FROM cursos
    WHERE id = :id
");

$st->bindValue(':id', $id, PDO::PARAM_INT);
$st->execute();

$curso = $st->fetch(PDO::FETCH_ASSOC);

if (!$curso) {
    flash('Curso não encontrado.', 'erro');
    redirecionar('listar.php');
}

// ===============================
// VERIFICAR ALUNAS MATRICULADAS
// ===============================

$st = $pdo->prepare("
    SELECT COUNT(*)
    FROM alunos
    WHERE curso_id = :id
");

$st->bindValue(':id', $id, PDO::PARAM_INT);
$st->execute();

$totalAlunas = (int) $st->fetchColumn();

// ===============================
// PROCESSAR EXCLUSÃO
// ===============================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Impedir exclusão se houver alunas vinculadas
    if ($totalAlunas > 0) {

        flash(
            'Este curso não pode ser excluído, pois possui '
            . $totalAlunas
            . ' aluna(s) matriculada(s).',
            'erro'
        );

        redirecionar('listar.php');
    }

    try {

        $pdo->beginTransaction();

        // Verificar novamente antes de excluir
        $st = $pdo->prepare("
            SELECT COUNT(*)
            FROM alunos
            WHERE curso_id = :id
        ");

        $st->bindValue(':id', $id, PDO::PARAM_INT);
        $st->execute();

        $totalAlunas = (int) $st->fetchColumn();

        if ($totalAlunas > 0) {

            $pdo->rollBack();

            flash(
                'Não foi possível excluir: existem alunas vinculadas a este curso.',
                'erro'
            );

            redirecionar('listar.php');
        }

        // Excluir curso
        $st = $pdo->prepare("
            DELETE FROM cursos
            WHERE id = :id
        ");

        $st->bindValue(':id', $id, PDO::PARAM_INT);
        $st->execute();

        $pdo->commit();

        flash('Curso excluído com sucesso.');

    } catch (PDOException $ex) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        flash(
            'Não foi possível excluir o curso. Verifique se existem alunas vinculadas.',
            'erro'
        );
    }

    redirecionar('listar.php');
}

// ===============================
// EXIBIR PÁGINA
// ===============================

include '../includes/header.php';

?>

<main class="container">

    <h1 class="titulo-pagina">
        🗑️ Excluir curso
    </h1>

    <div class="confirmacao">

        <p>
            Curso selecionado:
            <strong><?= e($curso['nome']) ?></strong>
        </p>

        <?php if ($totalAlunas > 0): ?>

            <!-- CURSO COM ALUNAS MATRICULADAS -->

            <div class="alerta erro">

                <h3>🔒 Exclusão bloqueada!</h3>

                <p>
                    Este curso possui
                    <strong><?= $totalAlunas ?></strong>
                    aluna(s) matriculada(s).
                </p>

                <p>
                    Por segurança, não é permitido excluir
                    cursos que possuem alunas vinculadas.
                </p>

                <p>
                    As matrículas precisam ser tratadas antes
                    que o curso possa ser excluído.
                </p>

            </div>

            <a href="listar.php" class="botao secundario">
                ↩ Voltar para os cursos
            </a>

        <?php else: ?>

            <!-- CURSO SEM ALUNAS MATRICULADAS -->

            <div class="alerta sucesso">

                <p>
                    Este curso não possui alunas matriculadas.
                </p>

                <p>
                    A exclusão poderá ser realizada.
                </p>

            </div>

            <p>
                Tem certeza que deseja excluir este curso?
            </p>

            <form method="post">

                <input
                    type="hidden"
                    name="id"
                    value="<?= (int) $curso['id'] ?>"
                >

                <button
                    class="botao perigo"
                    type="submit"
                >
                    🗑️ Sim, excluir
                </button>

                <a
                    class="botao secundario"
                    href="listar.php"
                >
                    Não, voltar
                </a>

            </form>

        <?php endif; ?>

    </div>

</main>

<?php

include '../includes/footer.php';

?>
