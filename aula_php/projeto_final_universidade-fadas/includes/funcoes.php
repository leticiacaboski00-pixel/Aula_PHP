<?php
if (session_status() === PHP_SESSION_NONE) session_start();

const PERIODOS = ['Manhã', 'Tarde', 'Noite'];

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
// Conta caracteres (UTF-8) mesmo se a extensão mbstring não estiver ativa
function tam($s) { return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : preg_match_all('/./us', (string)$s); }
function limpar($v) { return trim((string)($v ?? '')); }

function flash($msg, $tipo = 'ok') { $_SESSION['flash'] = ['m' => $msg, 't' => $tipo]; }
function mostrarFlash() {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash']; unset($_SESSION['flash']);
        echo '<div class="alerta ' . e($f['t']) . '">' . e($f['m']) . '</div>';
    }
}
function mostrarErros(array $erros) {
    if ($erros) {
        echo '<div class="alerta erro"><strong>Corrija os campos abaixo:</strong><ul>';
        foreach ($erros as $er) echo '<li>' . e($er) . '</li>';
        echo '</ul></div>';
    }
}
function redirecionar($url) { header('Location: ' . $url); exit; }

function paginacao($pagina, $totalPaginas, array $params) {
    if ($totalPaginas <= 1) return;
    echo '<nav class="paginacao">';
    $link = function ($p, $txt, $cls = '') use ($params) {
        $q = http_build_query(array_merge($params, ['pagina' => $p]));
        echo '<a class="' . $cls . '" href="?' . e($q) . '">' . $txt . '</a>';
    };
    if ($pagina > 1) $link($pagina - 1, '« Anterior');
    for ($i = 1; $i <= $totalPaginas; $i++) $link($i, $i, $i == $pagina ? 'ativa' : '');
    if ($pagina < $totalPaginas) $link($pagina + 1, 'Próxima »');
    echo '</nav>';
}

function validarAluno(PDO $pdo, array $d, int $idAtual = 0): array {
    $erros = [];
    if ($d['nome'] === '') $erros[] = 'O nome é obrigatório.';
    elseif (tam($d['nome']) < 3 || tam($d['nome']) > 100) $erros[] = 'O nome deve ter entre 3 e 100 caracteres.';

    if ($d['email'] === '') $erros[] = 'O e-mail é obrigatório.';
    elseif (strpos($d['email'], '@') === false || !filter_var($d['email'], FILTER_VALIDATE_EMAIL))
        $erros[] = 'Informe um e-mail válido, com @ (exemplo: nome@dominio.com).';

    $tel = preg_replace('/\D/', '', $d['telefone']);
    if ($d['telefone'] === '') $erros[] = 'O telefone é obrigatório.';
    elseif (!preg_match('/^\d{10,11}$/', $tel)) $erros[] = 'Telefone inválido. Use DDD + número (10 ou 11 dígitos).';

    if ($d['rua'] === '') $erros[] = 'O nome da rua é obrigatório.';
    elseif (tam($d['rua']) < 3 || tam($d['rua']) > 100) $erros[] = 'O nome da rua deve ter entre 3 e 100 caracteres.';
    if ($d['numero'] === '') $erros[] = 'O número da rua é obrigatório.';
    elseif (!ctype_digit($d['numero']) || (int)$d['numero'] < 1) $erros[] = 'O número da rua deve ser um número inteiro positivo.';

    if (!in_array($d['periodo'], PERIODOS, true)) $erros[] = 'Escolha um período válido.';

    $st = $pdo->prepare('SELECT COUNT(*) FROM categorias_fada WHERE id = :id');
    $st->bindValue(':id', (int)$d['categoria_id'], PDO::PARAM_INT); $st->execute();
    if (!$st->fetchColumn()) $erros[] = 'Escolha uma categoria de fada válida.';
    $st = $pdo->prepare('SELECT categoria_id FROM cursos WHERE id = :id');
    $st->bindValue(':id', (int)$d['curso_id'], PDO::PARAM_INT); $st->execute();
    $catCurso = $st->fetchColumn();
    if ($catCurso === false) $erros[] = 'Escolha um curso válido.';
    elseif ((int)$catCurso !== (int)$d['categoria_id'])
        $erros[] = 'O curso escolhido pertence a outra categoria de fada. Escolha um curso da sua categoria.';

    if ($erros) return $erros;

    // Duplicidade: e-mail
    $st = $pdo->prepare('SELECT COUNT(*) FROM alunos WHERE email = :e AND id <> :id');
    $st->bindValue(':e', $d['email']); $st->bindValue(':id', $idAtual, PDO::PARAM_INT); $st->execute();
    if ($st->fetchColumn()) $erros[] = 'Já existe um cadastro com este e-mail.';
    // Duplicidade: mesmo aluno no mesmo curso
    $st = $pdo->prepare('SELECT COUNT(*) FROM alunos WHERE nome = :n AND curso_id = :c AND id <> :id');
    $st->bindValue(':n', $d['nome']); $st->bindValue(':c', (int)$d['curso_id'], PDO::PARAM_INT);
    $st->bindValue(':id', $idAtual, PDO::PARAM_INT); $st->execute();
    if ($st->fetchColumn()) $erros[] = 'Este aluno já está cadastrado neste curso.';
    return $erros;
}

function validarCurso(PDO $pdo, array $d, int $idAtual = 0): array {
    $erros = [];
    if ($d['nome'] === '') $erros[] = 'O nome do curso é obrigatório.';
    elseif (tam($d['nome']) < 3 || tam($d['nome']) > 100) $erros[] = 'O nome deve ter entre 3 e 100 caracteres.';
    if ($d['carga_horaria'] === '') $erros[] = 'A carga horária é obrigatória.';
    elseif (!ctype_digit($d['carga_horaria']) || (int)$d['carga_horaria'] < 1 || (int)$d['carga_horaria'] > 1000)
        $erros[] = 'A carga horária deve ser um número inteiro entre 1 e 1000.';
    if (tam($d['descricao']) > 500) $erros[] = 'A descrição deve ter no máximo 500 caracteres.';
    $st = $pdo->prepare('SELECT COUNT(*) FROM categorias_fada WHERE id = :id');
    $st->bindValue(':id', (int)$d['categoria_id'], PDO::PARAM_INT); $st->execute();
    if (!$st->fetchColumn()) $erros[] = 'Escolha uma categoria de fada válida.';
    if (!$erros) {
        $st = $pdo->prepare('SELECT COUNT(*) FROM cursos WHERE nome = :n AND id <> :id');
        $st->bindValue(':n', $d['nome']); $st->bindValue(':id', $idAtual, PDO::PARAM_INT); $st->execute();
        if ($st->fetchColumn()) $erros[] = 'Já existe um curso com este nome.';
    }
    return $erros;
}
