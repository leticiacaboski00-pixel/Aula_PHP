
<?php
/* Variáveis: $aluno, $cursos, $categorias, $textoBotao */

$aluno = $aluno ?? [];
$cursos = $cursos ?? [];
$categorias = $categorias ?? [];
?>

<form method="post" class="formulario" novalidate>

    <label for="nome">Nome completo</label>
    <input
        type="text"
        id="nome"
        name="nome"
        maxlength="100"
        value="<?= e($aluno['nome'] ?? '') ?>"
        required
    >

    <label for="email">E-mail</label>
    <input
        type="email"
        id="email"
        name="email"
        maxlength="120"
        placeholder="nome@dominio.com"
        value="<?= e($aluno['email'] ?? '') ?>"
        required
    >

    <label for="telefone">Telefone (com DDD)</label>
    <input
        type="text"
        id="telefone"
        name="telefone"
        maxlength="15"
        placeholder="41999999999"
        value="<?= e($aluno['telefone'] ?? '') ?>"
        required
    >

    <div class="linha">

        <label class="grande" for="rua">Rua
            <input
                type="text"
                id="rua"
                name="rua"
                maxlength="100"
                value="<?= e($aluno['rua'] ?? '') ?>"
                required
            >
        </label>

        <label class="pequeno" for="numero">Número
            <input
                type="text"
                id="numero"
                name="numero"
                maxlength="8"
                value="<?= e($aluno['numero'] ?? '') ?>"
                required
            >
        </label>

    </div>

    <label for="categoria_id">Categoria de fada</label>
    <select name="categoria_id" id="categoria_id" required>

        <option value="">— Escolha —</option>

        <?php foreach ($categorias as $c): ?>
            <option
                value="<?= (int) $c['id'] ?>"
                <?= (string)($aluno['categoria_id'] ?? '') === (string)$c['id'] ? 'selected' : '' ?>
            >
                <?= e($c['nome']) ?>
            </option>
        <?php endforeach; ?>

    </select>

    <label for="curso_id">Curso mágico</label>
    <select name="curso_id" id="curso_id" required>

        <option value="">— Escolha —</option>

        <?php foreach ($cursos as $c): ?>
            <option
                value="<?= (int) $c['id'] ?>"
                data-categoria="<?= (int) $c['categoria_id'] ?>"
                <?= (string)($aluno['curso_id'] ?? '') === (string)$c['id'] ? 'selected' : '' ?>
            >
                <?= e($c['nome']) ?>
            </option>
        <?php endforeach; ?>

    </select>

    <label for="periodo">Período</label>
    <select name="periodo" id="periodo" required>

        <option value="">— Escolha —</option>

        <?php foreach (PERIODOS as $p): ?>
            <option
                value="<?= e($p) ?>"
                <?= ($aluno['periodo'] ?? '') === $p ? 'selected' : '' ?>
            >
                <?= e($p) ?>
            </option>
        <?php endforeach; ?>

    </select>

    <button type="submit" class="botao">
        <?= e($textoBotao ?? 'Salvar') ?>
    </button>

    <a class="botao secundario" href="listar.php">
        Voltar
    </a>

</form>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const categoria = document.getElementById('categoria_id');
    const curso = document.getElementById('curso_id');

    function filtrarCursos() {

        const categoriaSelecionada = categoria.value;

        Array.from(curso.options).forEach(function (opcao) {

            if (opcao.value === '') {
                opcao.disabled = false;
                opcao.hidden = false;
                return;
            }

            const corresponde =
                opcao.dataset.categoria === categoriaSelecionada;

            opcao.disabled = !corresponde;
            opcao.hidden = !corresponde;

        });

        const cursoSelecionado = curso.selectedOptions[0];

        if (
            cursoSelecionado &&
            cursoSelecionado.value !== '' &&
            cursoSelecionado.dataset.categoria !== categoriaSelecionada
        ) {
            curso.value = '';
        }

    }

    categoria.addEventListener('change', filtrarCursos);

    filtrarCursos();

});
</script>
