
<?php
// Evita erros caso as variáveis não estejam inicializadas
$curso = $curso ?? [];
$categorias = $categorias ?? [];
$textoBotao = $textoBotao ?? 'Salvar curso';

// Função para proteger a saída HTML
if (!function_exists('e')) {
    function e($valor) {
        return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
    }
}
?>

<form method="POST" action="" class="formulario">

    <label for="nome">Nome do curso</label>
    <input
        type="text"
        id="nome"
        name="nome"
        maxlength="100"
        value="<?= e($curso['nome'] ?? '') ?>"
        required
    >

    <label for="descricao">Descrição</label>
    <textarea
        id="descricao"
        name="descricao"
        rows="4"
        maxlength="500"
    ><?= e($curso['descricao'] ?? '') ?></textarea>

    <label for="carga_horaria">Carga horária (horas)</label>
    <input
        type="number"
        id="carga_horaria"
        name="carga_horaria"
        min="1"
        max="9999"
        value="<?= e($curso['carga_horaria'] ?? '') ?>"
        required
    >

    <label for="categoria_id">Categoria de fada</label>
    <select id="categoria_id" name="categoria_id" required>

        <option value="">— Escolha uma categoria —</option>

        <?php foreach ($categorias as $c): ?>
            <option
                value="<?= (int) $c['id'] ?>"
                <?= (string)($curso['categoria_id'] ?? '') === (string)$c['id'] ? 'selected' : '' ?>
            >
                <?= e($c['nome']) ?>
            </option>
        <?php endforeach; ?>

    </select>

    <button type="submit" class="botao">
        <?= e($textoBotao) ?>
    </button>

    <a class="botao secundario" href="listar.php">
        Voltar
    </a>

</form>

