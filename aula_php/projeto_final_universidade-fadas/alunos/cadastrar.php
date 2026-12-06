
<?php

require '../config/conexao.php';
require '../includes/funcoes.php';

$raiz = '../';
$titulo = 'Nova matrícula';

// Buscar cursos com suas respectivas categorias
$cursos = $pdo->query(
    'SELECT id, nome, categoria_id
     FROM cursos
     ORDER BY nome'
)->fetchAll();

// Buscar categorias das fadas
$categorias = $pdo->query(
    'SELECT id, nome
     FROM categorias_fada
     ORDER BY nome'
)->fetchAll();

// Dados iniciais da aluna
$aluno = [
    'nome' => '',
    'email' => '',
    'telefone' => '',
    'rua' => '',
    'numero' => '',
    'categoria_id' => '',
    'curso_id' => '',
    'periodo' => ''
];

$erros = [];

// Verificar envio do formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    foreach ($aluno as $campo => $_) {
        $aluno[$campo] = limpar($_POST[$campo] ?? '');
    }

    // Validar informações
    $erros = validarAluno($pdo, $aluno);

    // Verificar se o curso pertence à categoria escolhida
    if (empty($erros)) {

        $sql = 'SELECT COUNT(*)
                FROM cursos
                WHERE id = :curso_id
                AND categoria_id = :categoria_id';

        $verificar = $pdo->prepare($sql);

        $verificar->bindValue(
            ':curso_id',
            (int) $aluno['curso_id'],
            PDO::PARAM_INT
        );

        $verificar->bindValue(
            ':categoria_id',
            (int) $aluno['categoria_id'],
            PDO::PARAM_INT
        );

        $verificar->execute();

        if ((int) $verificar->fetchColumn() === 0) {
            $erros[] = 'O curso selecionado não pertence à categoria escolhida.';
        }
    }

    // Salvar matrícula
    if (empty($erros)) {

        try {

            $sql = 'INSERT INTO alunos
                (
                    nome,
                    email,
                    telefone,
                    rua,
                    numero,
                    categoria_id,
                    curso_id,
                    periodo
                )
                VALUES
                (
                    :nome,
                    :email,
                    :telefone,
                    :rua,
                    :numero,
                    :categoria_id,
                    :curso_id,
                    :periodo
                )';

            $st = $pdo->prepare($sql);

            $st->bindValue(':nome', $aluno['nome']);
            $st->bindValue(':email', $aluno['email']);

            $st->bindValue(
                ':telefone',
                preg_replace('/\D/', '', $aluno['telefone'])
            );

            $st->bindValue(':rua', $aluno['rua']);

            $st->bindValue(
                ':numero',
                (int) $aluno['numero'],
                PDO::PARAM_INT
            );

            $st->bindValue(
                ':categoria_id',
                (int) $aluno['categoria_id'],
                PDO::PARAM_INT
            );

            $st->bindValue(
                ':curso_id',
                (int) $aluno['curso_id'],
                PDO::PARAM_INT
            );

            $st->bindValue(':periodo', $aluno['periodo']);

            $st->execute();

            flash('Matrícula realizada com sucesso! ✨');

            redirecionar('listar.php');

        } catch (PDOException $ex) {

            if ($ex->getCode() == '23000') {

                $erros[] = 'Cadastro duplicado: este e-mail já existe ou esta aluna já está matriculada neste curso.';

            } else {

                $erros[] = 'Erro ao salvar a matrícula. Verifique os dados e tente novamente.';

            }
        }
    }
}

// Texto do botão
$textoBotao = 'Matricular';

// Carregar cabeçalho
include '../includes/header.php';

?>

<h1 class="titulo-pagina">🧚 Nova matrícula</h1>

<?php
mostrarErros($erros);

include '_form.php';

include '../includes/footer.php';
?>
