<?php
require '../config/conexao.php';
require '../includes/funcoes.php';
$raiz = '../'; $titulo = 'Alunos';

$q         = limpar($_GET['q'] ?? '');
$cursoF    = filter_input(INPUT_GET, 'curso', FILTER_VALIDATE_INT) ?: 0;
$categF    = filter_input(INPUT_GET, 'categoria', FILTER_VALIDATE_INT) ?: 0;
$periodoF  = in_array($_GET['periodo'] ?? '', PERIODOS, true) ? $_GET['periodo'] : '';
$statusF   = in_array($_GET['status'] ?? '', ['ativo','cancelado'], true) ? $_GET['status'] : '';
$ordem     = $_GET['ordem'] ?? 'nome_asc';
$ordens = [
    'nome_asc'  => 'a.nome ASC',
    'nome_desc' => 'a.nome DESC',
    'recente'   => 'a.criado_em DESC, a.id DESC',
    'antigo'    => 'a.criado_em ASC, a.id ASC',
];
if (!isset($ordens[$ordem])) $ordem = 'nome_asc';

$where = []; $params = [];
if ($q !== '') { $where[] = '(a.nome LIKE :q1 OR a.email LIKE :q2)'; $params[':q1'] = "%$q%"; $params[':q2'] = "%$q%"; }
if ($cursoF)   { $where[] = 'a.curso_id = :curso';       $params[':curso'] = $cursoF; }
if ($categF)   { $where[] = 'a.categoria_id = :cat';     $params[':cat'] = $categF; }
if ($periodoF) { $where[] = 'a.periodo = :periodo';      $params[':periodo'] = $periodoF; }
if ($statusF)  { $where[] = 'a.status = :status';        $params[':status'] = $statusF; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$porPagina = 5;
$pagina = max(1, filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT) ?: 1);

$st = $pdo->prepare("SELECT COUNT(*) FROM alunos a $whereSql");
foreach ($params as $k => $v) $st->bindValue($k, $v);
$st->execute();
$total = (int)$st->fetchColumn();
$totalPaginas = max(1, (int)ceil($total / $porPagina));
$pagina = min($pagina, $totalPaginas);
$offset = ($pagina - 1) * $porPagina;

$sql = "SELECT a.*, c.nome AS curso, f.nome AS categoria
        FROM alunos a
        JOIN cursos c ON c.id = a.curso_id
        JOIN categorias_fada f ON f.id = a.categoria_id
        $whereSql ORDER BY {$ordens[$ordem]} LIMIT :limite OFFSET :offset";
$st = $pdo->prepare($sql);
foreach ($params as $k => $v) $st->bindValue($k, $v);
$st->bindValue(':limite', $porPagina, PDO::PARAM_INT);
$st->bindValue(':offset', $offset, PDO::PARAM_INT);
$st->execute();
$alunos = $st->fetchAll();

$cursos = $pdo->query('SELECT id, nome FROM cursos ORDER BY nome')->fetchAll();
$categorias = $pdo->query('SELECT id, nome FROM categorias_fada ORDER BY nome')->fetchAll();
$mantem = ['q'=>$q,'curso'=>$cursoF,'categoria'=>$categF,'periodo'=>$periodoF,'status'=>$statusF,'ordem'=>$ordem];

include '../includes/header.php';
?>
<h1 class="titulo-pagina">🧚 Alunos matriculados</h1>
<?php mostrarFlash(); ?>
<p><a class="botao" href="cadastrar.php">+ Nova matrícula</a></p>

<form method="get" class="filtros">
  <input type="text" name="q" placeholder="Buscar por nome ou e-mail…" value="<?= e($q) ?>">
  <select name="curso"><option value="">Todos os cursos</option>
    <?php foreach ($cursos as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $cursoF == $c['id'] ? 'selected' : '' ?>><?= e($c['nome']) ?></option><?php endforeach; ?>
  </select>
  <select name="categoria"><option value="">Todas as categorias</option>
    <?php foreach ($categorias as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $categF == $c['id'] ? 'selected' : '' ?>><?= e($c['nome']) ?></option><?php endforeach; ?>
  </select>
  <select name="periodo"><option value="">Todos os períodos</option>
    <?php foreach (PERIODOS as $p): ?><option value="<?= e($p) ?>" <?= $periodoF === $p ? 'selected' : '' ?>><?= e($p) ?></option><?php endforeach; ?>
  </select>
  <select name="status"><option value="">Qualquer status</option>
    <option value="ativo" <?= $statusF === 'ativo' ? 'selected' : '' ?>>Ativos</option>
    <option value="cancelado" <?= $statusF === 'cancelado' ? 'selected' : '' ?>>Cancelados</option>
  </select>
  <select name="ordem">
    <option value="nome_asc"  <?= $ordem === 'nome_asc' ? 'selected' : '' ?>>Nome A-Z</option>
    <option value="nome_desc" <?= $ordem === 'nome_desc' ? 'selected' : '' ?>>Nome Z-A</option>
    <option value="recente"   <?= $ordem === 'recente' ? 'selected' : '' ?>>Mais recente</option>
    <option value="antigo"    <?= $ordem === 'antigo' ? 'selected' : '' ?>>Mais antigo</option>
  </select>
  <button class="botao" type="submit">Filtrar</button>
  <a class="botao secundario" href="listar.php">Limpar</a>
</form>

<p class="info"><?= $total ?> aluno(s) encontrado(s).</p>
<div class="tabela-wrap">
<table class="tabela">
  <thead><tr><th>Nome</th><th>E-mail</th><th>Telefone</th><th>Endereço</th><th>Categoria</th><th>Curso</th><th>Período</th><th>Status</th><th>Ações</th></tr></thead>
  <tbody>
  <?php if (!$alunos): ?><tr><td colspan="9" class="centro">Nenhum aluno encontrado.</td></tr><?php endif; ?>
  <?php foreach ($alunos as $a): ?>
    <tr class="<?= $a['status'] === 'cancelado' ? 'cancelado' : '' ?>">
      <td><?= e($a['nome']) ?></td>
      <td><?= e($a['email']) ?></td>
      <td><?= e($a['telefone']) ?></td>
      <td><?= e($a['rua']) ?>, <?= (int)$a['numero'] ?></td>
      <td><?= e($a['categoria']) ?></td>
      <td><?= e($a['curso']) ?></td>
      <td><?= e($a['periodo']) ?></td>
      <td><span class="selo <?= $a['status'] === 'ativo' ? '' : 'claro' ?>"><?= e(ucfirst($a['status'])) ?></span></td>
      <td class="acoes">
        <a href="editar.php?id=<?= (int)$a['id'] ?>">Editar</a>
        <a href="cancelar.php?id=<?= (int)$a['id'] ?>"><?= $a['status'] === 'ativo' ? 'Cancelar' : 'Reativar' ?></a>
        <a class="excluir" href="excluir.php?id=<?= (int)$a['id'] ?>">Excluir</a>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php paginacao($pagina, $totalPaginas, $mantem); include '../includes/footer.php'; ?>
