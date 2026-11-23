<?php

//Lista de produtos do painel: todos, inclusive os que não estão à venda.

$titulo = 'Produtos';

$produtos = Produto::listarAdmin();

require __DIR__ . '/../../../incluir/topo.php';
require __DIR__ . '/../../../incluir/menu-painel.php';
?>

<div class="flex justify-between items-baseline mb-8">
    <h1 class="titulo text-4xl md:text-5xl font-black">Produtos</h1>
    <a href="/admin/produto" class="rotulo uppercase tracking-[0.16em] bg-[#0f1e3d] text-[#f4ecd8] px-5 py-3 hover:bg-[#a63a2a]">
        Novo produto
    </a>
</div>

<ul class="border-t border-[#0f1e3d]/20">
    <?php foreach ($produtos as $produto): ?>
        <li class="py-4 border-b border-[#0f1e3d]/20 flex justify-between items-center gap-6">
            <div>
                <p class="titulo text-lg font-bold"><?= escapar($produto['nome']) ?></p>
                <p class="italic text-sm text-[#0f1e3d]/65">
                    <?= escapar($produto['categoria_nome']) ?> · <?= escapar(dinheiro($produto['valor'])) ?>
                    · <?= escapar($produto['variantes_ativas']) ?> variante(s) ativa(s)
                    <?php if ((int) $produto['variantes_ativas'] === 0): ?>
                        · <span class="text-[#a63a2a] not-italic">fora da loja</span>
                    <?php endif; ?>
                </p>
            </div>
            <a href="/admin/produto?id=<?= escapar($produto['id']) ?>" class="underline underline-offset-4">Editar</a>
        </li>
    <?php endforeach; ?>
</ul>

<?php
require __DIR__ . '/../../../incluir/rodape.php';
