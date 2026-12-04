
<?php

// Conexão e funções auxiliares
require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../includes/funcoes.php';

$raiz = '../';
$titulo = 'Editar curso';

// Validar ID recebido pela URL
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    flash('Curso inválido.', 'erro');
    redirecionar('listar.php');
}

// Buscar curso pelo ID
$st = $pdo->prepare(
    'SELECT * FROM cursos WHERE id = :id'
);

$st->bindValue(':id', $id, PDO::PARAM_INT);
$st->execute();

$curso = $st->fetch(PDO::FETCH_ASSOC);

if (!$curso) {
    flash('Curso não encontrado.', 'erro');
    redirecionar('listar.php');
}

// Buscar categorias de fadas cadastradas
$stCategorias = $pdo->prepare(
    'SELECT id, nome FROM categorias ORDER BY nome ASC'
);

$stCategorias->execute();

$categorias = $stCategorias->fetchAll(PDO::FETCH_ASSOC);

$erros = [];

// Processar formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Atualizar dados recebidos
    foreach (['nome', 'descricao', 'carga_horaria', 'categoria_id'] as $campo) {
        $curso[$campo] = limpar($_POST[$campo] ?? '');
    }

    // Validar informações
    $erros = validarCurso($pdo, $curso, $id);

    if (empty($erros)) {

        try {

            // Atualizar curso e categoria
            $sql = "UPDATE cursos
                    SET nome = :nome,
                        descricao = :descricao,
                        carga_horaria = :carga_horaria,
                        categoria_id = :categoria_id
                    WHERE id = :id";

            $st = $pdo->prepare($sql);

            $st->bindValue(
                ':nome',
                $curso['nome'],
                PDO::PARAM_STR
            );

            $st->bindValue(
                ':descricao',
                $curso['descricao'],
                PDO::PARAM_STR
            );

            $st->bindValue(
                ':carga_horaria',
                (int) $curso['carga_horaria'],
                PDO::PARAM_INT
            );

            $st->bindValue(
                ':categoria_id',
                (int) $curso['categoria_id'],
                PDO::PARAM_INT
            );

            $st->bindValue(
                ':id',
                $id,
                PDO::PARAM_INT
            );

            $st->execute();

            // Mensagem de sucesso
            flash('Curso atualizado com sucesso! ✨');

            // Redirecionar para listagem
            redirecionar('listar.php');

        } catch (PDOException $ex) {

            if ($ex->getCode() == '23000') {

                $erros[] = 'Já existe um curso com este nome ou a categoria selecionada é inválida.';

            } else {

                $erros[] = 'Erro ao atualizar o curso. Tente novamente.';

            }
        }
    }
}

$textoBotao = 'Salvar alterações';

// Exibir página
include __DIR__ . '/../includes/header.php';

?>

<h1 class="titulo-pagina">✏️ Editar curso mágico</h1>

<?php

mostrarErros($erros);

include __DIR__ . '/_form.php';

include __DIR__ . '/../includes/footer.php';

?>
