<?php

// Navegação do painel, logo abaixo do topo. Incluído pelas telas de /admin.
// A seção atual fica em tijolo, como o filtro ativo da vitrine; as outras
// sublinham no hover. $caminho vem do index.php, já sem a barra do final.

$secoes = [
    '/admin'            => 'Painel',
    '/admin/pedidos'    => 'Pedidos',
    '/admin/produtos'   => 'Produtos',
    '/admin/categorias' => 'Categorias',
    '/admin/cores'      => 'Cores',
];
?>
<nav class="rotulo flex flex-wrap gap-6 text-xs uppercase tracking-[0.16em] border-b border-[#0f1e3d]/20 pb-4 mb-10">
    <?php foreach ($secoes as $url => $nome): ?>
        <?php
        //A edição de um produto (/admin/produto) pertence à seção Produtos
        $atual = $caminho === $url || ($url === '/admin/produtos' && $caminho === '/admin/produto');
        ?>
        <a href="<?= $url ?>" class="<?= $atual ? 'text-[#a63a2a]' : 'hover:underline' ?>"><?= $nome ?></a>
    <?php endforeach; ?>
</nav>
