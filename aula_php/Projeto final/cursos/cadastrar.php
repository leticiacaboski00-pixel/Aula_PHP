
<?php

// Conexão e funções auxiliares
require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../includes/funcoes.php';

$raiz = '../';
$titulo = 'Novo curso';

// Buscar categorias de fadas cadastradas
$sqlCategorias = "SELECT id, nome FROM categorias ORDER BY nome ASC";

$stCategorias = $pdo->prepare($sqlCategorias);
$stCategorias->execute();

$categorias = $stCategorias->fetchAll(PDO::FETCH_ASSOC);

// Dados iniciais do formulário
$curso = [
    'nome' => '',
    'descricao' => '',
    'carga_horaria' => '',
    'categoria_id' => ''
];

$erros = [];

// Verificar envio do formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Receber e limpar os dados
    foreach ($curso as $campo => $_) {
        $curso[$campo] = limpar($_POST[$campo] ?? '');
    }

    // Validar informações
    $erros = validarCurso($pdo, $curso);

    if (empty($erros)) {

        try {

            // Inserir curso vinculado à categoria escolhida
            $sql = "INSERT INTO cursos
                    (nome, descricao, carga_horaria, categoria_id)
                    VALUES
                    (:nome, :descricao, :carga_horaria, :categoria_id)";

            $st = $pdo->prepare($sql);

            $st->bindValue(':nome', $curso['nome'], PDO::PARAM_STR);

            $st->bindValue(':descricao', $curso['descricao'], PDO::PARAM_STR);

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

            $st->execute();

            // Mensagem de sucesso
            flash('Curso cadastrado com sucesso! ✨');

            // Redirecionar para listagem
            redirecionar('listar.php');

        } catch (PDOException $ex) {

            if ($ex->getCode() == '23000') {

                $erros[] = 'Já existe um curso com este nome ou a categoria selecionada é inválida.';

            } else {

                $erros[] = 'Erro ao salvar o curso. Verifique os dados e tente novamente.';

            }
        }
    }
}

$textoBotao = 'Cadastrar curso';

// Exibir página
include __DIR__ . '/../includes/header.php';

?>

<h1 class="titulo-pagina">🧪 Novo curso de magia e poções</h1>

<?php

mostrarErros($erros);

include __DIR__ . '/_form.php';

include __DIR__ . '/../includes/footer.php';

?>
