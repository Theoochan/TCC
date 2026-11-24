<?php

//Lista de produtos do painel: todos, inclusive os que não estão à venda.

$titulo = 'Produtos';

$produtos = Produto::listarAdmin();

require __DIR__ . '/../../../incluir/topo.php';
require __DIR__ . '/../../../incluir/menu-painel.php';
?>

<div class="flex justify-between items-baseline mb-8">
    <h1 class="titulo text-4xl md:text-5xl font-black">Produtos</h1>
    <a href="/admin/produto" class="botao">Novo produto</a>
</div>

<ul class="border-t border-[#0f1e3d]/20">
    <?php foreach ($produtos as $produto): ?>
        <li class="py-4 border-b border-[#0f1e3d]/20 flex justify-between items-center gap-6">
            <div class="flex items-center gap-5">
                <!-- Miniatura pela regra do card da loja (D-50); fora da loja, a imagem de reserva -->
                <img src="<?= escapar(urlImagem($produto['arquivo'])) ?>" alt=""
                     class="w-14 h-16 object-cover bg-[#e8dcc0]">
                <div>
                    <p class="titulo text-lg font-bold"><?= escapar($produto['nome']) ?></p>
                    <p class="italic text-sm text-[#0f1e3d]/65">
                        <?= escapar($produto['categoria_nome']) ?> · <?= escapar(dinheiro($produto['valor'])) ?>
                        · <?= escapar($produto['variantes_ativas']) ?> variante(s) ativa(s)
                    </p>
                    <?php if ((int) $produto['variantes_ativas'] === 0): ?>
                        <p class="rotulo text-xs uppercase tracking-[0.16em] text-[#a63a2a] mt-1">Fora da loja</p>
                    <?php endif; ?>
                </div>
            </div>
            <a href="/admin/produto?id=<?= escapar($produto['id']) ?>" class="underline underline-offset-4">Editar</a>
        </li>
    <?php endforeach; ?>
</ul>

<?php
require __DIR__ . '/../../../incluir/rodape.php';
