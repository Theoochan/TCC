<?php

//A sacola do cliente: itens com o preço vigente do catálogo (D-09) e, ao lado, o
//resumo com o frete pelo CEP do cadastro (D-50).
//Alterar e remover são formulários para /sacola/alterar e /sacola/remover.

$titulo = 'Sacola';

$itens  = CarrinhoItem::listar($_SESSION['usuario_id']);
$resumo = CarrinhoItem::resumo($_SESSION['usuario_id'], $itens);

require __DIR__ . '/../../incluir/topo.php';
?>

<h1 class="titulo text-4xl md:text-5xl font-black mb-10">Sacola</h1>

<?php if (count($itens) === 0): ?>
    <p class="italic text-[#0f1e3d]/65 mb-6">Sua sacola está vazia.</p>
    <a href="/" class="underline underline-offset-4">Voltar à loja</a>
<?php else: ?>
<!-- Duas colunas no computador: itens | resumo. No celular, o resumo desce. -->
<div class="grid grid-cols-1 lg:grid-cols-[1fr_340px] gap-10 lg:gap-14 items-start">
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
                                   class="campo w-16 text-center">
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

    <aside class="bg-[#e8dcc0] px-6 py-8">
        <p class="rotulo text-xs uppercase tracking-[0.16em] mb-5">Resumo do pedido</p>

        <div class="flex justify-between gap-4 mb-2">
            <span>Subtotal (<?= escapar($resumo['pecas']) ?> peça<?= $resumo['pecas'] > 1 ? 's' : '' ?>)</span>
            <span class="rotulo whitespace-nowrap"><?= escapar(dinheiro($resumo['subtotal'])) ?></span>
        </div>

        <?php if ($resumo['frete'] !== null): ?>
            <div class="flex justify-between gap-4">
                <span>Frete</span>
                <span class="rotulo whitespace-nowrap"><?= escapar(dinheiro($resumo['frete']['valor'])) ?></span>
            </div>
            <p class="italic text-sm text-[#0f1e3d]/65">até <?= escapar($resumo['frete']['prazo_dias']) ?> dias úteis</p>
        <?php else: ?>
            <!-- O botão continua: quem recusa é o Venda::abrirCheckout(), com a mesma mensagem.
                 O CEP se corrige em Minha conta (D-51). -->
            <p class="text-sm text-[#a63a2a]">
                Ainda não entregamos no CEP do seu cadastro.
                <a href="/conta" class="underline underline-offset-4">Altere o CEP em Minha conta</a>.
            </p>
        <?php endif; ?>

        <div class="flex justify-between items-baseline border-t border-[#0f1e3d]/25 mt-5 pt-5">
            <span class="rotulo uppercase tracking-[0.16em]">Total</span>
            <span class="titulo text-2xl font-bold"><?= escapar(dinheiro($resumo['total'])) ?></span>
        </div>
        <?php if ($resumo['parcelas'] > 1): ?>
            <p class="italic text-sm text-[#0f1e3d]/65 text-right mt-1">
                ou até <?= escapar($resumo['parcelas']) ?>× de <?= escapar(dinheiro($resumo['total'] / $resumo['parcelas'])) ?> sem juros
            </p>
        <?php endif; ?>

        <!-- Fechar o pedido reserva as peças por 15 minutos (D-01). Um pedido não pago
             por cliente: se houver outro aguardando, ele é cancelado (D-31). -->
        <form method="post" action="/checkout/abrir" class="mt-6">
            <input type="hidden" name="token" value="<?= escapar(tokenCsrf()) ?>">
            <button type="submit" class="botao w-full">Fechar pedido</button>
        </form>

        <a href="/" class="block text-center italic text-sm underline underline-offset-4 mt-4">continuar comprando</a>

        <p class="text-xs text-[#0f1e3d]/65 border-t border-[#0f1e3d]/25 mt-6 pt-4">
            Devolução em até 7 dias após o recebimento (CDC).
        </p>
    </aside>
</div>
<?php endif; ?>

<?php
require __DIR__ . '/../../incluir/rodape.php';
