
<?php

require '../config/conexao.php';
require '../includes/funcoes.php';

$raiz = '../';
$titulo = 'Cancelar matrícula';

// Receber e validar o ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
}

// Verificar se o ID é válido
if (!$id || $id <= 0) {
    flash('Aluno inválido.', 'erro');
    redirecionar('listar.php');
}

// Buscar os dados da matrícula
$sql = 'SELECT
            a.*,
            c.nome AS curso
        FROM alunos a
        INNER JOIN cursos c ON c.id = a.curso_id
        WHERE a.id = :id';

$st = $pdo->prepare($sql);
$st->bindValue(':id', $id, PDO::PARAM_INT);
$st->execute();

$aluno = $st->fetch();

// Verificar se o aluno existe
if (!$aluno) {
    flash('Aluno não encontrado.', 'erro');
    redirecionar('listar.php');
}

// Processar cancelamento ou reativação
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $novoStatus = $aluno['status'] === 'ativo'
        ? 'cancelado'
        : 'ativo';

    try {

        $sql = 'UPDATE alunos
                SET status = :status
                WHERE id = :id';

        $st = $pdo->prepare($sql);

        $st->bindValue(':status', $novoStatus);
        $st->bindValue(':id', $id, PDO::PARAM_INT);

        $st->execute();

        if ($novoStatus === 'cancelado') {
            flash('Matrícula cancelada com sucesso.');
        } else {
            flash('Matrícula reativada com sucesso! ✨');
        }

        redirecionar('listar.php');

    } catch (PDOException $ex) {

        flash('Não foi possível atualizar a matrícula.', 'erro');
        redirecionar('listar.php');

    }
}

// Verificar a ação que será realizada
$cancelando = $aluno['status'] === 'ativo';

// Carregar cabeçalho
include '../includes/header.php';

?>

<h1 class="titulo-pagina">
    <?= $cancelando ? '🚫 Cancelar matrícula' : '♻️ Reativar matrícula' ?>
</h1>

<div class="confirmacao">

    <p>
        Deseja realmente
        <strong>
            <?= $cancelando ? 'cancelar' : 'reativar' ?>
        </strong>
        a matrícula de

        <strong><?= e($aluno['nome']) ?></strong>

        no curso

        <strong><?= e($aluno['curso']) ?></strong>?
    </p>

    <form method="post">

        <input
            type="hidden"
            name="id"
            value="<?= (int) $aluno['id'] ?>"
        >

        <button
            class="botao <?= $cancelando ? 'perigo' : '' ?>"
            type="submit"
        >
            Sim, confirmar
        </button>

        <a class="botao secundario" href="listar.php">
            Não, voltar
        </a>

    </form>

</div>

<?php include '../includes/footer.php'; ?>
