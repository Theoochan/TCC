<?php
//url
$id = $_GET['id'] ?? null;
$cor_pedida = $_GET['cor'] ?? null;

$produto = Produto::buscar($id);

//cores disponíveis no produto: só as que têm variante ativa (D-48)
$coresDisponiveis = [];
if ($produto !== null) {
    $coresDisponiveis = Produto::coresDisponiveis($id);
}

//sem produto, ou sem nenhuma cor à venda -> 404 (D-48)
if ($produto === null || count($coresDisponiveis) === 0) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}
$titulo = $produto['nome'];
$foto_pedida = $_GET['foto'] ?? null;

//Visitante sem login: guarda esta página para voltar a ela depois de entrar
if (! estaLogado()) {
    lembrarPagina();
}


//Outros produtos da mesma categoria, sem o próprio (D-50)
$relacionados = Produto::relacionados($produto);

//Em quantas vezes uma unidade pode ser paga (D-03), para a linha abaixo do preço
$parcelas = Pagamento::parcelasPermitidas($produto['valor']);

//carrega a cor passada pela url e suas variantes (tamanhos)
$cor = null;
$variantes = [];
$galeria = [];

if (count($coresDisponiveis) > 0){

    //carrega a cor da url na variável $cor
    foreach ($coresDisponiveis as $item){
        if ($item['id'] == $cor_pedida) {
            $cor = $item;
        }
    }

    // se não foi passada na url ou não existe essa cor carrega a primeira cor
    if ($cor === null) {
        $cor = $coresDisponiveis[0];
    }

    //As reservas do próprio cliente não contam contra ele; sem login, 0
    $variantes = ProdutoCor::tamanhosDisponiveis($id, $cor['id'], $_SESSION['usuario_id'] ?? 0);

    $galeria = ProdutoCor::galeria($id, $cor['id']);
}

$foto = null;

foreach ($galeria as $item){
    if ($item['ordem'] == $foto_pedida){
        $foto = $item;
    }
}

if ($foto === null && count($galeria) > 0){
    $foto = $galeria[0];
}

require __DIR__ . '/../../incluir/topo.php';
?>

<nav class="rotulo text-[11px] uppercase tracking-[0.2em] text-[#0f1e3d]/60 mb-8">
    <a href="/" class="hover:underline">Loja</a>
    <span class="mx-2">/</span>
    <a href="/?categoria=<?= escapar($produto['categoria_id']) ?>" class="hover:underline">
        <?= escapar($produto['categoria_nome']) ?>
    </a>
</nav>
<div class="grid gap-10 md:grid-cols-2 md:gap-14">
    <!-- Galeria -->
    <div>
        <?php if ($foto !== null): ?>
            <img src="<?= escapar(urlImagem($foto['arquivo'])) ?>"
                alt="<?= escapar($produto['nome'] . ' — ' . $cor['nome'] . ', foto ' . $foto['ordem'] . ' de ' . count($galeria)) ?>"
                class="w-full aspect-[3/4] object-cover">
        <?php else: ?>
            <img src="<?= escapar(urlImagem(null)) ?>"
                alt="Imagem indisponível"
                class="w-full aspect-[3/4] object-cover">
        <?php endif; ?>

        <?php if (count($galeria) > 1): ?>
            <div class="flex gap-2 mt-3">
                <?php foreach ($galeria as $item): ?>
                    <a href="/produto?id=<?= escapar($produto['id']) ?>&amp;cor=<?= escapar($cor['id']) ?>&amp;foto=<?= escapar($item['ordem']) ?>"
                    class="w-16 border-2 <?= $item['ordem'] == $foto['ordem'] ? 'border-[#a63a2a]' : 'border-transparent' ?>">
                        <img src="<?= escapar(urlImagem($item['arquivo'])) ?>"
                            alt="Ver foto <?= escapar($item['ordem']) ?>"
                            class="w-full aspect-[3/4] object-cover">
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <!--Ficha do produto-->
    <div>
        <p class="rotulo text-[11px] uppercase tracking-[0.3em] text-[#a63a2a] mb-3">
            <?= escapar($produto['categoria_nome']); ?>
        </p>

        <h1 class="titulo text-3xl md:text-4xl font-black leading-tight mb-4">
            <?= escapar($produto['nome']); ?>
        </h1>

        <p class="rotulo text-2xl <?= $parcelas > 1 ? 'mb-1' : 'mb-6' ?>">
            <?= escapar(dinheiro($produto['valor'])); ?>
        </p>
        <?php if ($parcelas > 1): ?>
            <p class="italic text-sm text-[#0f1e3d]/65 mb-6">
                ou <?= escapar($parcelas) ?>× de <?= escapar(dinheiro($produto['valor'] / $parcelas)) ?> sem juros
            </p>
        <?php endif; ?>

        <p class="mb-8 text-[#0f1e3d]/80">
            <?= escapar($produto['descricao']); ?>
            
        </p>
        

        <!--Amostras de coresDisponiveis-->
        <div class="mb-7">
            <!--Amostra selecionada-->
            <p class="rotulo text-xs uppercase tracking-[0.14em] mb-3">
                Cor · <?= escapar($cor['nome']) ?>
            </p>

            <!--Listagem de Amostras-->
            <div class="flex gap-3">
                <?php foreach($coresDisponiveis as $item): ?>
                    <a  href="/produto?id=<?= escapar($produto['id']) ?>&amp;cor=<?= escapar($item['id']) ?>"
                        title="<?= escapar($item['nome']) ?>"
                        class="w-9 h-9 rounded-full border border-[#0f1e3d]/30 <?= $item['id'] == $cor['id'] ? 'ring-2 ring-offset-2 ring-[#a63a2a]' : '' ?>"
                        style="background: <?= escapar(Cor::amostra($item)) ?>"
                    ></a>
                <?php endforeach; ?>
            </div>

        </div>

        <!--Tamanho e sacola-->
        <form method="post" action="/sacola/adicionar" class="mb-8">
            <input type="hidden" name="token" value="<?= escapar(tokenCsrf()) ?>">
            <input type="hidden" name="produto_id" value="<?= escapar($produto['id']) ?>">
            <input type="hidden" name="cor_id" value="<?= escapar($cor['id']) ?>">

            <p class="rotulo text-xs uppercase tracking-[0.14em] mb-3">Tamanho</p>

            <!-- Cada tamanho é um rádio escondido (sr-only) e um <span> com cara
                 de botão. peer marca o rádio; peer-checked: pinta o <span> quando
                 ele está escolhido e peer-disabled: risca o esgotado (D-11).
                 Tudo em CSS, sem JavaScript. -->
            <div class="flex flex-wrap gap-2 mb-6">
                <?php foreach ($variantes as $item): ?>
                    <label>
                        <input type="radio" name="variante_id" required
                               value="<?= escapar($item['id']) ?>"
                               class="peer sr-only"
                               <?= VarianteProduto::disponivel($item) ? '' : 'disabled' ?>>
                        <span class="rotulo inline-block min-w-[3.25rem] px-3 py-2 border border-[#0f1e3d] text-center cursor-pointer
                                     peer-checked:bg-[#0f1e3d] peer-checked:text-[#f4ecd8]
                                     peer-focus-visible:ring-2 peer-focus-visible:ring-[#a63a2a]
                                     peer-disabled:border-[#0f1e3d]/25 peer-disabled:text-[#0f1e3d]/35
                                     peer-disabled:line-through peer-disabled:cursor-not-allowed">
                            <?= escapar($item['tamanho']) ?>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>

            <?php if (estaLogado()): ?>
                <label class="flex items-center gap-3 mb-6">
                    <span class="rotulo text-xs uppercase tracking-[0.14em]">Quantidade</span>
                    <input type="number" name="qtde" value="1" min="1" required
                           class="campo w-20 text-center">
                </label>

                <button type="submit" class="botao w-full">
                    Adicionar à sacola
                </button>
            <?php else: ?>
                <a href="/entrar" class="botao-contorno w-full">
                    Entre para comprar
                </a>
            <?php endif; ?>
        </form>

        <!-- Atributos que podem faltar (nullable). Cada um num <details>: abre e
             fecha no clique do <summary>, sem JavaScript; o primeiro já vem aberto. -->
        <div class="border-t border-[#0f1e3d]/20">
            <?php if($produto['composicao']!== null): ?>
                <details open class="border-b border-[#0f1e3d]/20 py-4">
                    <summary class="rotulo text-xs uppercase tracking-[0.14em] cursor-pointer">
                        Composição &amp; fit
                    </summary>
                    <p class="text-sm text-[#0f1e3d]/80 mt-2">
                        <?= escapar($produto['composicao']) ?>
                        <?php if($produto['modelagem'] !== null):  ?>
                            Modelagem: <?= escapar($produto['modelagem']); ?>
                        <?php endif; ?>
                    </p>
                </details>
            <?php endif; ?>

            <?php if($produto['cuidados']!== null): ?>
                <details class="border-b border-[#0f1e3d]/20 py-4">
                    <summary class="rotulo text-xs uppercase tracking-[0.14em] cursor-pointer">Cuidados</summary>
                    <p class="text-sm text-[#0f1e3d]/80 mt-2">
                        <?= escapar($produto['cuidados']); ?>
                    </p>
                </details>
            <?php endif; ?>

            <?php if($produto['envio_devolucao']!== null): ?>
                <details class="border-b border-[#0f1e3d]/20 py-4">
                    <summary class="rotulo text-xs uppercase tracking-[0.14em] cursor-pointer">Envio &amp; Devolução</summary>
                    <p class="text-sm text-[#0f1e3d]/80 mt-2">
                        <?= escapar($produto['envio_devolucao']); ?>
                    </p>
                </details>
            <?php endif; ?>
        </div>
    </div>
    
</div>

<?php if (count($relacionados) > 0): ?>
    <section class="mt-20 border-t border-[#0f1e3d]/20 pt-10">
        <h2 class="titulo text-2xl md:text-3xl font-black mb-8">
            Mais em <?= escapar($produto['categoria_nome']) ?>
        </h2>
        <ul class="grid grid-cols-2 lg:grid-cols-4 gap-x-4 md:gap-x-6 gap-y-10">
            <?php foreach ($relacionados as $produtoCard): ?>
                <li><?php require __DIR__ . '/../../incluir/card-produto.php'; ?></li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<?php
require __DIR__ . '/../../incluir/rodape.php';
