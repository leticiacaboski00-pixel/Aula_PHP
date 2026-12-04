<?php
require '../config/conexao.php';
require '../includes/funcoes.php';
$raiz = '../'; $titulo = 'Editar aluno';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) { flash('Aluno inválido.', 'erro'); redirecionar('listar.php'); }

$st = $pdo->prepare('SELECT * FROM alunos WHERE id = :id');
$st->bindValue(':id', $id, PDO::PARAM_INT); $st->execute();
$aluno = $st->fetch();
if (!$aluno) { flash('Aluno não encontrado.', 'erro'); redirecionar('listar.php'); }

$cursos = $pdo->query('SELECT id, nome FROM cursos ORDER BY nome')->fetchAll();
$categorias = $pdo->query('SELECT id, nome FROM categorias_fada ORDER BY nome')->fetchAll();
$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['nome','email','telefone','rua','numero','categoria_id','curso_id','periodo'] as $campo)
        $aluno[$campo] = limpar($_POST[$campo] ?? '');
    $erros = validarAluno($pdo, $aluno, $id);
    if (!$erros) {
        try {
            $sql = 'UPDATE alunos SET nome=:nome, email=:email, telefone=:telefone, rua=:rua, numero=:numero,
                    categoria_id=:categoria_id, curso_id=:curso_id, periodo=:periodo WHERE id=:id';
            $st = $pdo->prepare($sql);
            $st->bindValue(':nome', $aluno['nome']);
            $st->bindValue(':email', $aluno['email']);
            $st->bindValue(':telefone', preg_replace('/\D/', '', $aluno['telefone']));
            $st->bindValue(':rua', $aluno['rua']);
            $st->bindValue(':numero', (int)$aluno['numero'], PDO::PARAM_INT);
            $st->bindValue(':categoria_id', (int)$aluno['categoria_id'], PDO::PARAM_INT);
            $st->bindValue(':curso_id', (int)$aluno['curso_id'], PDO::PARAM_INT);
            $st->bindValue(':periodo', $aluno['periodo']);
            $st->bindValue(':id', $id, PDO::PARAM_INT);
            $st->execute();
            flash('Dados do aluno atualizados! ✨');
            redirecionar('listar.php');
        } catch (PDOException $ex) {
            $erros[] = $ex->getCode() == 23000 ? 'Cadastro duplicado: este e-mail ou aluno/curso já existe.' : 'Erro ao atualizar.';
        }
    }
}
$textoBotao = 'Salvar alterações';
include '../includes/header.php';
?>
<h1 class="titulo-pagina">✏️ Editar aluno</h1>
<?php mostrarErros($erros); include '_form.php'; include '../includes/footer.php'; ?>
