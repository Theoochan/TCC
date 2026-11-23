<?php

//Cores: lista e formulário na mesma tela. Sem ?id= o formulário cria;
//com ?id= edita. Toda a validação está em Cor::salvar() (D-43).

$titulo = 'Cores';
$id     = $_GET['id'] ?? '';
$erros  = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $erros = Cor::salvar($_POST);

    if (count($erros) === 0) {
        avisar('Cor salva.');
        redirecionar('/admin/cores');
    }
}

//O formulário mostra o que foi digitado, se houve erro; senão, a cor em edição
$form = ['id' => '', 'nome' => '', 'hex' => '', 'hex_secundario' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = $_POST;
} elseif ($id !== '') {
    $editando = Cor::buscar($id);

    if ($editando !== null) {
        $form = $editando;
    }
}

//Caixa "Bicolor": marcada se a cor em edição tem 2º código, ou se veio marcada no envio
$bicolor = ($form['hex_secundario'] ?? '') !== '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bicolor = isset($_POST['bicolor']);
}

$cores = Cor::listar();

require __DIR__ . '/../../../incluir/topo.php';
require __DIR__ . '/../../../incluir/menu-painel.php';
?>

<h1 class="titulo text-4xl md:text-5xl font-black mb-8">Cores</h1>

<?php if (count($erros) > 0): ?>
    <p class="bg-[#e8dcc0] border-l-[3px] border-[#a63a2a] px-4 py-3 mb-6"><?= escapar(implode(' ', $erros)) ?></p>
<?php endif; ?>

<form method="post" action="/admin/cores<?= $form['id'] !== '' ? '?id=' . escapar($form['id']) : '' ?>"
      class="flex flex-col md:flex-row gap-4 md:items-end mb-10">
    <input type="hidden" name="token" value="<?= escapar(tokenCsrf()) ?>">
    <input type="hidden" name="id" value="<?= escapar($form['id']) ?>">

    <label class="flex flex-col gap-1 flex-1">
        <span class="italic text-xs text-[#0f1e3d]/55">Nome</span>
        <input type="text" name="nome" required value="<?= escapar($form['nome']) ?>"
               class="py-2 bg-transparent border-b border-[#0f1e3d] focus:outline-none focus:border-[#a63a2a]">
    </label>
    <!-- type="color": o navegador abre a paleta e devolve o código #rrggbb -->
    <label class="flex flex-col gap-1">
        <span class="italic text-xs text-[#0f1e3d]/55">Cor</span>
        <input type="color" name="hex" value="<?= escapar($form['hex'] ?: '#0f1e3d') ?>"
               class="w-14 h-10 cursor-pointer">
    </label>

    <!-- peer: a 2ª paleta só aparece com Bicolor marcado (como as parcelas do checkout) -->
    <div class="flex items-center gap-2 h-10">
        <input type="checkbox" name="bicolor" value="1" id="bicolor"
               class="peer appearance-none shrink-0 w-4 h-4 border border-[#0f1e3d] bg-transparent cursor-pointer
                      checked:bg-[#0f1e3d] checked:shadow-[inset_0_0_0_3px_#f4ecd8]
                      focus-visible:outline-2 focus-visible:outline-[#a63a2a]"
               <?= $bicolor ? 'checked' : '' ?>>
        <label for="bicolor" class="italic text-sm cursor-pointer">Bicolor</label>
        <input type="color" name="hex_secundario" value="<?= escapar($form['hex_secundario'] ?: '#f4ecd8') ?>"
               class="hidden peer-checked:block w-14 h-10 ml-2 cursor-pointer">
    </div>
    <button type="submit" class="rotulo uppercase tracking-[0.16em] bg-[#0f1e3d] text-[#f4ecd8] px-5 py-3 cursor-pointer hover:bg-[#a63a2a]">
        <?= $form['id'] !== '' ? 'Salvar' : 'Incluir' ?>
    </button>
    <?php if ($form['id'] !== ''): ?>
        <a href="/admin/cores" class="italic underline underline-offset-4 py-3">cancelar</a>
    <?php endif; ?>
</form>

<ul class="border-t border-[#0f1e3d]/20">
    <?php foreach ($cores as $cor): ?>
        <li class="py-3 border-b border-[#0f1e3d]/20 flex justify-between items-center gap-6">
            <div class="flex items-center gap-4">
                <span class="w-8 h-8 rounded-full border border-[#0f1e3d]/30"
                      style="background: <?= escapar(Cor::amostra($cor)) ?>"></span>
                <span class="font-bold"><?= escapar($cor['nome']) ?></span>
                <span class="rotulo text-xs text-[#0f1e3d]/55"><?= escapar($cor['hex']) ?> <?= escapar($cor['hex_secundario']) ?></span>
            </div>
            <div class="flex gap-5 items-center">
                <a href="/admin/cores?id=<?= escapar($cor['id']) ?>" class="underline underline-offset-4">Editar</a>
                <form method="post" action="/admin/cor/excluir">
                    <input type="hidden" name="token" value="<?= escapar(tokenCsrf()) ?>">
                    <input type="hidden" name="id" value="<?= escapar($cor['id']) ?>">
                    <button type="submit" class="italic text-[#a63a2a] underline underline-offset-4 cursor-pointer">Excluir</button>
                </form>
            </div>
        </li>
    <?php endforeach; ?>
</ul>

<?php
require __DIR__ . '/../../../incluir/rodape.php';
