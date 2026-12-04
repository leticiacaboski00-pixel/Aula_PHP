<?php
require '../config/conexao.php';
require '../includes/funcoes.php';
$raiz = '../'; $titulo = 'Excluir aluno';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) { flash('Aluno inválido.', 'erro'); redirecionar('listar.php'); }

$st = $pdo->prepare('SELECT * FROM alunos WHERE id = :id');
$st->bindValue(':id', $id, PDO::PARAM_INT); $st->execute();
$aluno = $st->fetch();
if (!$aluno) { flash('Aluno não encontrado.', 'erro'); redirecionar('listar.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $st = $pdo->prepare('DELETE FROM alunos WHERE id = :id');
    $st->bindValue(':id', $id, PDO::PARAM_INT); $st->execute();
    flash('Cadastro e dados do aluno excluídos definitivamente.');
    redirecionar('listar.php');
}
include '../includes/header.php';
?>
<h1 class="titulo-pagina">🗑️ Excluir cadastro</h1>
<div class="confirmacao">
  <p>Tem certeza que deseja <strong>excluir definitivamente</strong> o cadastro e todos os dados de
     <strong><?= e($aluno['nome']) ?></strong> (<?= e($aluno['email']) ?>)? Esta ação não pode ser desfeita.</p>
  <form method="post">
    <input type="hidden" name="id" value="<?= (int)$aluno['id'] ?>">
    <button class="botao perigo" type="submit">Sim, excluir</button>
    <a class="botao secundario" href="listar.php">Não, voltar</a>
  </form>
</div>
<?php include '../includes/footer.php'; ?>
