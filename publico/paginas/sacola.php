<?php

//A sacola do cliente: itens com o preço vigente do catálogo (D-09) e o total.
//Alterar e remover são formulários para /sacola/alterar e /sacola/remover.

$titulo = 'Sacola';
$estreita = true; //Estreita até a camada 3 da E9 redesenhar a tela (D-50)

$itens = CarrinhoItem::listar($_SESSION['usuario_id']);
$total = CarrinhoItem::total($itens);

require __DIR__ . '/../../incluir/topo.php';
?>

<h1 class="titulo text-4xl md:text-5xl font-black mb-10">Sacola</h1>

<?php if (count($itens) === 0): ?>
    <p class="italic text-[#0f1e3d]/65 mb-6">Sua sacola está vazia.</p>
    <a href="/" class="underline underline-offset-4">Voltar à loja</a>
<?php else: ?>
    <ul class="border-t border-[#0f1e3d]/20">
        <?php foreach ($itens as $item): ?>
            <?php $aviso = CarrinhoItem::aviso($item); ?>
            <li class="py-6 border-b border-[#0f1e3d]/20 flex gap-5">
                <img src="<?= escapar(urlImagem($item['arquivo'])) ?>"
                     alt="<?= escapar($item['nome']) ?>"
                     class="w-20 h-24 object-cover">

                <div class="flex-1">
                    <a href="<?= escapar('/produto?' . http_build_query(['id' => $item['produto_id'], 'cor' => $item['cor_id']])) ?>"
                       class="titulo text-lg font-bold hover:underline">
                        <?= escapar($item['nome']) ?>
                    </a>
                    <p class="italic text-sm text-[#0f1e3d]/65">
                        <?= escapar($item['cor_nome']) ?> · <?= escapar($item['tamanho']) ?>
                        · <?= escapar(dinheiro($item['valor'])) ?> cada
                    </p>

                    <!-- Problema em tijolo; estoque baixo em tom neutro, e só quando
                         não há problema, para não mostrar os dois ao mesmo tempo -->
                    <?php if ($aviso !== ''): ?>
                        <p class="text-sm text-[#a63a2a] mt-1"><?= escapar($aviso) ?></p>
                    <?php elseif (CarrinhoItem::avisoEstoque($item) !== ''): ?>
                        <p class="text-sm italic text-[#0f1e3d]/65 mt-1"><?= escapar(CarrinhoItem::avisoEstoque($item)) ?></p>
                    <?php endif; ?>

                    <!-- Dois formulários irmãos: formulário não pode ficar dentro de
                         formulário. Os dois por POST (D-44). -->
                    <div class="flex items-center gap-5 mt-3">
                        <form method="post" action="/sacola/alterar" class="flex items-center gap-2">
                            <input type="hidden" name="token" value="<?= escapar(tokenCsrf()) ?>">
                            <input type="hidden" name="variante_id" value="<?= escapar($item['variante_produto_id']) ?>">
                            <!-- max é conforto: o navegador barra acima do disponível.
                                 Quem protege é alterarQuantidade(), no servidor. -->
                            <input type="number" name="qtde" min="1" required
                                   max="<?= escapar(VarianteProduto::quantidadeDisponivel($item)) ?>"
                                   value="<?= escapar($item['qtde']) ?>"
                                   class="w-16 py-1 bg-transparent border-b border-[#0f1e3d] text-center focus:outline-none focus:border-[#a63a2a]">
                            <button type="submit" class="text-sm underline underline-offset-4 cursor-pointer">Atualizar</button>
                        </form>

                        <form method="post" action="/sacola/remover">
                            <input type="hidden" name="token" value="<?= escapar(tokenCsrf()) ?>">
                            <input type="hidden" name="variante_id" value="<?= escapar($item['variante_produto_id']) ?>">
                            <button type="submit" class="text-sm italic text-[#0f1e3d]/65 underline underline-offset-4 cursor-pointer">Remover</button>
                        </form>
                    </div>
                </div>

                <p class="rotulo whitespace-nowrap"><?= escapar(dinheiro($item['subtotal'])) ?></p>
            </li>
        <?php endforeach; ?>
    </ul>

    <div class="flex justify-between items-baseline pt-6">
        <span class="rotulo uppercase tracking-[0.16em]">Total</span>
        <span class="titulo text-2xl font-bold"><?= escapar(dinheiro($total)) ?></span>
    </div>
    <p class="italic text-sm text-[#0f1e3d]/65 mt-2">O frete é calculado no fechamento do pedido.</p>

    <!-- Fechar o pedido reserva as peças por 15 minutos (D-01). Um pedido não pago
         por cliente: se houver outro aguardando, ele é cancelado (D-31). -->
    <form method="post" action="/checkout/abrir" class="mt-8">
        <input type="hidden" name="token" value="<?= escapar(tokenCsrf()) ?>">
        <button type="submit"
                class="rotulo uppercase tracking-[0.16em] bg-[#0f1e3d] text-[#f4ecd8] px-6 py-4 w-full cursor-pointer hover:bg-[#a63a2a]">
            Fechar pedido
        </button>
    </form>
<?php endif; ?>

<?php
require __DIR__ . '/../../incluir/rodape.php';
