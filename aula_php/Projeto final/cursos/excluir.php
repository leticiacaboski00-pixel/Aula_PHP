<?php
require '../config/conexao.php';
require '../includes/funcoes.php';
$raiz = '../'; $titulo = 'Excluir curso';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) { flash('Curso inválido.', 'erro'); redirecionar('listar.php'); }

$st = $pdo->prepare('SELECT * FROM cursos WHERE id = :id');
$st->bindValue(':id', $id, PDO::PARAM_INT); $st->execute();
$curso = $st->fetch();
if (!$curso) { flash('Curso não encontrado.', 'erro'); redirecionar('listar.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $st = $pdo->prepare('DELETE FROM cursos WHERE id = :id');
        $st->bindValue(':id', $id, PDO::PARAM_INT); $st->execute();
        flash('Curso excluído.');
    } catch (PDOException $ex) {
        flash('Não é possível excluir: existem alunos matriculados neste curso.', 'erro');
    }
    redirecionar('listar.php');
}
include '../includes/header.php';
?>
<h1 class="titulo-pagina">🗑️ Excluir curso</h1>
<div class="confirmacao">
  <p>Tem certeza que deseja excluir o curso <strong><?= e($curso['nome']) ?></strong>?</p>
  <form method="post">
    <input type="hidden" name="id" value="<?= (int)$curso['id'] ?>">
    <button class="botao perigo" type="submit">Sim, excluir</button>
    <a class="botao secundario" href="listar.php">Não, voltar</a>
  </form>
</div>
<?php include '../includes/footer.php'; ?>
