<?php

$titulo = "Won by your own";

// URL
$categoria_id = $_GET['categoria'] ?? null;
$cor_id = $_GET['cor'] ?? null;
$busca = trim($_GET['busca'] ?? '') ;

if ($busca === '') {
    $busca = null;
}

$categorias = Categoria::listar();
$cores = Cor::listar();

//Filtro de categoria
$categoria = null;
if($categoria_id !== null){
    
    $categoria = Categoria::buscar($categoria_id);

    if ($categoria === null) {
        redirecionar(urlVitrine(null, $cor_id, $busca));
    }
    
    $titulo = $categoria['nome'];
    
}

// filtro de cor
$cor = null;
if ($cor_id !== null) {
    foreach($cores as $item){
        if($item['id'] == $cor_id){
            $cor = $item;
        }
    }
    
    if($cor === null){
        redirecionar(urlVitrine($categoria_id, null, $busca));
    }
}

$produtos = Produto::listar([
    'categoria' => $categoria_id,
    'cor' => $cor_id,
    'busca' => $busca
]);

//Capa, faixa e manifesto só na vitrine inicial, sem filtro nem busca (D-50).
//Filtrando, a página vai direto à grade, sem a capa empurrar os produtos para baixo.
$vitrineInicial = $categoria_id === null && $cor_id === null && $busca === null;

require __DIR__ . '/../../incluir/topo.php';
?>

<?php if ($vitrineInicial): ?>
    <!-- Capa: só tipografia, na largura do conteúdo (D-50). O W apagado à direita
         é marca d'água, por isso aria-hidden. O botão é claro sobre o navy, e não
         usa a classe .botao, que é navy. -->
    <section class="relative overflow-hidden bg-[#0f1e3d] text-[#f4ecd8] px-8 md:px-14 py-16 md:py-24">
        <svg viewBox="0 0 96 88" aria-hidden="true"
             class="hidden md:block absolute right-12 top-1/2 -translate-y-1/2 w-80 h-80 text-[#f4ecd8]/10">
            <path fill="currentColor" fill-rule="evenodd" d="M7 4 L30 4 L30 13 L24 13 L38 30 L41.5 21.5 L46 23.2 L50.5 21.5 L54 30 L72 13 L66 13 L66 4 L89 4 L89 13 L66 33 L66 74 L48 84 L30 74 L30 33 L7 13 Z M47.5 38.5 L55 43.5 L56 65 L47 75 L40 66.5 L39.7 45.5 Z M42.9 25.6 L44.1 25.6 L44.1 28.6 L42.9 28.6 Z M48 25.6 L49.2 25.6 L49.2 28.6 L48 28.6 Z"/>
        </svg>

        <p class="rotulo text-[11px] uppercase tracking-[0.3em] mb-6">Est. MMXXV</p>

        <p class="titulo font-black text-6xl md:text-8xl leading-[0.9] mb-10">
            WON<br>BY YOUR<br>
            <em class="font-['Libre_Caslon_Text'] italic font-normal">own.</em>
        </p>

        <a href="#colecao"
           class="rotulo inline-block uppercase tracking-[0.16em] bg-[#f4ecd8] text-[#0f1e3d] px-6 py-4 hover:bg-[#a63a2a] hover:text-[#f4ecd8]">
            Ver a coleção ↓
        </a>
    </section>

    <!-- Faixa: a frase repetida e cortada nas bordas (overflow-hidden), parada (D-50) -->
    <div class="rotulo overflow-hidden whitespace-nowrap border-b border-[#0f1e3d] py-3 mb-16 text-sm uppercase tracking-[0.3em]">
        <?php for ($n = 1; $n <= 8; $n++): ?>
            <span class="mx-4">Won by your own ★</span>
        <?php endfor; ?>
    </div>
<?php endif; ?>

<!-- #colecao: o destino do botão da capa -->
<section id="colecao">

<p class="rotulo text-[11px] uppercase tracking-[0.3em] text-[#a63a2a] mb-3">
    Coleção
</p>

<h1 class="titulo text-4xl md:text-5xl font-black leading-tight mb-8">
    <?php if ($categoria !== null): ?>
        <?= escapar($categoria['nome'])?>
    <?php else: ?>
        Escolha seu campo
    <?php endif; ?>
</h1>

<!--Seleção do filtro de categoria-->
<nav class="rotulo flex flex-wrap gap-x-6 gap-y-2 text-xs uppercase tracking-[0.14em] border-b border-[#0f1e3d]/20 pb-4 mb-5">
    <a href="<?= escapar(urlVitrine(null, $cor_id, $busca)) ?>" class="<?= $categoria_id === null ? 'text-[#a63a2a]' : 'hover:underline' ?>">
        Tudo
    </a>
    <?php foreach ($categorias as $i => $item): ?>
        <a href="<?= escapar(urlVitrine($item['id'], $cor_id, $busca)) ?>" class="<?= $categoria_id == $item['id'] ? 'text-[#a63a2a]' : 'hover:underline' ?>">
            <?=escapar($item['nome'])?>
        </a>
    <?php endforeach;?>
</nav>

<!-- Filtro de cor -->
<nav class="flex flex-wrap items-center gap-3 mb-10">
    <a href="<?= escapar(urlVitrine($categoria_id, null, $busca)) ?>"
       class="rotulo text-xs uppercase tracking-[0.14em] mr-2 <?= $cor_id === null ? 'text-[#a63a2a]' : 'hover:underline' ?>">
        Todas as cores
    </a>
    <?php foreach ($cores as $item): ?>
        <a href="<?= escapar(urlVitrine($categoria_id, $item['id'], $busca)) ?>"
           title="<?= escapar($item['nome']) ?>"
           aria-label="<?= escapar($item['nome']) ?>"
           class="w-7 h-7 rounded-full border border-[#0f1e3d]/30 <?= $cor_id == $item['id'] ? 'ring-2 ring-offset-2 ring-[#a63a2a]' : '' ?>"
           style="background: <?= escapar(Cor::amostra($item)) ?>"></a>
    <?php endforeach; ?>
</nav>

<!--Busca-->
<?php if ($busca !== null): ?>
    <p class="mb-8">
        Resultados para <strong>"<?= escapar($busca) ?>"</strong> ·
        <a href="<?= escapar(urlVitrine($categoria_id, $cor_id, null)) ?>" class="underline">limpar busca</a>
    </p>
<?php endif; ?>

    <!--Listagem dos Produtos-->
<?php if (count($produtos) == 0): ?>
    <p class="italic text-[#0f1e3d]/70">
        Nenhum produto encontrado com esses filtros.
        <a href="/" class="not-italic underline">Limpar filtros</a>
    </p>
<?php else: ?>
    <ul class="grid grid-cols-2 lg:grid-cols-4 gap-x-4 md:gap-x-6 gap-y-10">
        <?php foreach ($produtos as $produtoCard): ?>
            <li><?php require __DIR__ . '/../../incluir/card-produto.php'; ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

</section>

<?php if ($vitrineInicial): ?>
    <!-- Manifesto: a citação do desenho da homepage -->
    <section class="mt-24 border-t border-[#0f1e3d]/20 pt-16 text-center">
        <p class="rotulo text-[11px] uppercase tracking-[0.3em] text-[#a63a2a] mb-6">Manifesto</p>
        <blockquote class="italic text-2xl md:text-3xl leading-snug max-w-3xl mx-auto mb-6">
            “Não vestimos vitória de outro. Cada peça é conquista própria — costurada com
            identidade, feita pra quem entende que qualidade não se pede emprestada.”
        </blockquote>
        <p class="rotulo text-xs uppercase tracking-[0.2em]">— Wonner · Won by your own</p>
    </section>
<?php endif; ?>

<?php
require __DIR__ . '/../../incluir/rodape.php';
