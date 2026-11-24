<?php

// Card de produto: na vitrine (home) e no "Mais em" da página do produto.
// Foto, nome e preço — sem selo de desconto ou de novidade, que o sistema não
// tem (D-50). Quem inclui define $produtoCard: uma linha do Produto::listar().
// O link abre o produto na cor da foto do card (cor_id), quando há foto.
?>
<a href="/produto?id=<?= escapar($produtoCard['id']) ?><?= $produtoCard['cor_id'] !== null ? '&amp;cor=' . escapar($produtoCard['cor_id']) : '' ?>"
   class="block group">
    <img src="<?= escapar(urlImagem($produtoCard['arquivo'])) ?>"
         alt="<?= escapar($produtoCard['nome']) ?>"
         class="w-full aspect-[3/4] object-cover bg-[#e8dcc0] mb-3">
    <h3 class="titulo text-lg font-bold group-hover:text-[#a63a2a]">
        <?= escapar($produtoCard['nome']) ?>
    </h3>
    <p class="rotulo text-sm mt-1">
        <?= escapar(dinheiro($produtoCard['valor'])) ?>
    </p>
</a>
