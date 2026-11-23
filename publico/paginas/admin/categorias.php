<?php

//Categorias: lista e formulário na mesma tela. Sem ?id= o formulário cria;
//com ?id= edita. Toda a validação está em Categoria::salvar() (D-43).

$titulo = 'Categorias';
$id     = $_GET['id'] ?? '';
$erros  = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $erros = Categoria::salvar($_POST);

    if (count($erros) === 0) {
        avisar('Categoria salva.');
        redirecionar('/admin/categorias');
    }
}

//O formulário mostra o que foi digitado, se houve erro; senão, a categoria em edição
$form = ['id' => '', 'nome' => '', 'descricao' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = $_POST;
} elseif ($id !== '') {
    $editando = Categoria::buscar($id);

    if ($editando !== null) {
        $form = $editando;
    }
}

$categorias = Categoria::listar();

require __DIR__ . '/../../../incluir/topo.php';
require __DIR__ . '/../../../incluir/menu-painel.php';
?>

<h1 class="titulo text-4xl md:text-5xl font-black mb-8">Categorias</h1>

<?php if (count($erros) > 0): ?>
    <p class="bg-[#e8dcc0] border-l-[3px] border-[#a63a2a] px-4 py-3 mb-6"><?= escapar(implode(' ', $erros)) ?></p>
<?php endif; ?>

<form method="post" action="/admin/categorias<?= $form['id'] !== '' ? '?id=' . escapar($form['id']) : '' ?>"
      class="flex flex-col md:flex-row gap-4 md:items-end mb-10">
    <input type="hidden" name="token" value="<?= escapar(tokenCsrf()) ?>">
    <input type="hidden" name="id" value="<?= escapar($form['id']) ?>">

    <label class="flex flex-col gap-1 flex-1">
        <span class="italic text-xs text-[#0f1e3d]/55">Nome</span>
        <input type="text" name="nome" required value="<?= escapar($form['nome']) ?>"
               class="py-2 bg-transparent border-b border-[#0f1e3d] focus:outline-none focus:border-[#a63a2a]">
    </label>
    <label class="flex flex-col gap-1 flex-[2]">
        <span class="italic text-xs text-[#0f1e3d]/55">Descrição (opcional)</span>
        <input type="text" name="descricao" value="<?= escapar($form['descricao']) ?>"
               class="py-2 bg-transparent border-b border-[#0f1e3d] focus:outline-none focus:border-[#a63a2a]">
    </label>
    <button type="submit" class="rotulo uppercase tracking-[0.16em] bg-[#0f1e3d] text-[#f4ecd8] px-5 py-3 cursor-pointer hover:bg-[#a63a2a]">
        <?= $form['id'] !== '' ? 'Salvar' : 'Incluir' ?>
    </button>
    <?php if ($form['id'] !== ''): ?>
        <a href="/admin/categorias" class="italic underline underline-offset-4 py-3">cancelar</a>
    <?php endif; ?>
</form>

<ul class="border-t border-[#0f1e3d]/20">
    <?php foreach ($categorias as $categoria): ?>
        <li class="py-3 border-b border-[#0f1e3d]/20 flex justify-between items-center gap-6">
            <div>
                <p class="font-bold"><?= escapar($categoria['nome']) ?></p>
                <p class="italic text-sm text-[#0f1e3d]/65"><?= escapar($categoria['descricao']) ?></p>
            </div>
            <div class="flex gap-5 items-center">
                <a href="/admin/categorias?id=<?= escapar($categoria['id']) ?>" class="underline underline-offset-4">Editar</a>
                <form method="post" action="/admin/categoria/excluir">
                    <input type="hidden" name="token" value="<?= escapar(tokenCsrf()) ?>">
                    <input type="hidden" name="id" value="<?= escapar($categoria['id']) ?>">
                    <button type="submit" class="italic text-[#a63a2a] underline underline-offset-4 cursor-pointer">Excluir</button>
                </form>
            </div>
        </li>
    <?php endforeach; ?>
</ul>

<?php
require __DIR__ . '/../../../incluir/rodape.php';
