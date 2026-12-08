<?php

//O pedido aguardando pagamento: itens com preço congelado, endereço, frete, total,
//o horário até quando as peças estão reservadas, e a simulação do pagamento (D-46).

$titulo = 'Seu pedido';

$venda = Venda::pendente($_SESSION['usuario_id']);
if ($venda === null) {
    avisar('Você não tem pedido aguardando pagamento.');
    redirecionar('/sacola');
}

$itens  = Venda::itens($venda['id']);
$resumo = Venda::resumo($venda, $itens);
$frete  = FaixaFrete::calcularPara($venda['cep']);

require __DIR__ . '/../../incluir/topo.php';
?>

<h1 class="titulo text-4xl md:text-5xl font-black mb-10">Pedido nº <?= escapar($venda['id']) ?></h1>

<div class="grid grid-cols-1 lg:grid-cols-[1fr_380px] gap-10 lg:gap-14 items-start">

    <!-- Resumo: no HTML vem primeiro, então no celular fica em cima — o cliente vê o
         que está pagando antes de escolher como. lg:order-last o leva para a direita
         no computador, sem mudar a ordem do HTML. -->
    <aside class="lg:order-last bg-[#e8dcc0] px-6 py-8">
        <p class="rotulo text-xs uppercase tracking-[0.16em] mb-5">
            Seu pedido — <?= escapar($resumo['pecas']) ?> peça<?= $resumo['pecas'] > 1 ? 's' : '' ?>
        </p>

        <ul class="mb-5">
            <?php foreach ($itens as $item): ?>
                <li class="py-3 border-b border-[#0f1e3d]/15 flex gap-4 items-center">
                    <img src="<?= escapar(urlImagem($item['arquivo'])) ?>"
                         alt="<?= escapar($item['nome']) ?>"
                         class="w-12 h-16 object-cover">
                    <div class="flex-1">
                        <p class="titulo text-sm font-bold"><?= escapar($item['nome']) ?></p>
                        <p class="italic text-xs text-[#0f1e3d]/65">
                            <?= escapar($item['cor_nome']) ?> · <?= escapar($item['tamanho']) ?>
                            · <?= escapar($item['qtde_vendida']) ?> un.
                        </p>
                    </div>
                    <p class="rotulo text-sm whitespace-nowrap"><?= escapar(dinheiro($item['subtotal'])) ?></p>
                </li>
            <?php endforeach; ?>
        </ul>

        <div class="flex justify-between gap-4 mb-2">
            <span>Subtotal</span>
            <span class="rotulo whitespace-nowrap"><?= escapar(dinheiro($resumo['subtotal'])) ?></span>
        </div>
        <div class="flex justify-between gap-4">
            <span>Frete</span>
            <span class="rotulo whitespace-nowrap"><?= escapar(dinheiro($venda['valor_frete'])) ?></span>
        </div>
        <?php if ($frete !== null): ?>
            <p class="italic text-sm text-[#0f1e3d]/65">até <?= escapar($frete['prazo_dias']) ?> dias úteis</p>
        <?php endif; ?>

        <div class="flex justify-between items-baseline border-t border-[#0f1e3d]/25 mt-5 pt-5">
            <span class="rotulo uppercase tracking-[0.16em]">Total</span>
            <span class="titulo text-2xl font-bold"><?= escapar(dinheiro($resumo['total'])) ?></span>
        </div>

        <!-- Horário fixo: sem JavaScript, não há relógio que corra (D-47, D-50) -->
        <p class="italic text-sm text-[#0f1e3d]/65 border-t border-[#0f1e3d]/25 mt-6 pt-4">
            Suas peças estão reservadas até
            <strong class="not-italic text-[#a63a2a]"><?= escapar(date('H:i', strtotime($venda['reserva_expira_em']))) ?></strong>.
            <a href="/sacola" class="underline underline-offset-4 ml-1">Alterar pedido</a>
        </p>

        <!-- Desistir antes de pagar solta a reserva na hora (D-01, D-53). É POST, não
             link (D-44); em tijolo e longe dos botões de pagamento, como no painel -->
        <form method="post" action="/checkout/cancelar" class="mt-3">
            <input type="hidden" name="token" value="<?= escapar(tokenCsrf()) ?>">
            <button type="submit" class="italic text-sm text-[#a63a2a] underline underline-offset-4 cursor-pointer">
                Cancelar pedido
            </button>
        </form>
    </aside>

    <div class="flex flex-col gap-12">
        <section>
            <h2 class="titulo text-2xl font-bold mb-4">Entrega</h2>
            <p><?= escapar($venda['destinatario']) ?></p>
            <p class="text-sm text-[#0f1e3d]/80">
                <?= escapar($venda['endereco']) ?>, <?= escapar($venda['numero']) ?>
                <?= escapar($venda['complemento']) ?><br>
                <?= escapar($venda['cidade']) ?> · <?= escapar($venda['uf']) ?> · CEP <?= escapar($venda['cep']) ?>
            </p>
        </section>

        <section>
            <h2 class="titulo text-2xl font-bold mb-4">Pagamento</h2>

            <form method="post" action="/checkout/pagar" class="flex flex-col gap-6">
                <input type="hidden" name="token" value="<?= escapar(tokenCsrf()) ?>">

                <!-- Cada forma de pagamento é um botão, como os tamanhos da página de produto: o
                     rádio fica escondido (sr-only) e o rótulo logo depois dele muda quando ele está
                     marcado. peer/<nome> dá um nome a cada rádio, para o CSS saber qual observar:
                     o bloco de parcelas só aparece com o rádio "credito" marcado. Campo escondido
                     ainda é enviado, por isso o servidor também força 1 parcela fora do crédito
                     (Pagamento::normalizarParcelas). -->
                <div class="flex flex-wrap items-center gap-2">
                    <?php foreach (['pix' => 'PIX', 'debito' => 'Débito', 'credito' => 'Crédito'] as $metodo => $nome): ?>
                        <input type="radio" name="metodo" value="<?= $metodo ?>" id="<?= $metodo ?>" required
                               class="peer/<?= $metodo ?> sr-only">
                        <label for="<?= $metodo ?>"
                               class="rotulo uppercase tracking-[0.14em] min-w-[6rem] px-4 py-2 border border-[#0f1e3d] text-center cursor-pointer
                                      peer-checked/<?= $metodo ?>:bg-[#0f1e3d] peer-checked/<?= $metodo ?>:text-[#f4ecd8]
                                      peer-focus-visible/<?= $metodo ?>:ring-2 peer-focus-visible/<?= $metodo ?>:ring-[#a63a2a]">
                            <?= $nome ?>
                        </label>
                    <?php endforeach; ?>

                    <div class="hidden peer-checked/credito:block w-full mt-2">
                        <label class="flex items-center gap-3">
                            <span class="italic text-sm text-[#0f1e3d]/65">Parcelas</span>
                            <select name="parcelas" class="campo">
                                <?php for ($n = 1; $n <= $resumo['parcelas']; $n++): ?>
                                    <option value="<?= $n ?>"><?= $n ?>× de <?= escapar(dinheiro($resumo['total'] / $n)) ?> sem juros</option>
                                <?php endfor; ?>
                            </select>
                        </label>
                    </div>
                </div>

                <!-- Dois botões no mesmo formulário: só o clicado envia o seu name/value -->
                <div class="flex flex-col md:flex-row gap-3">
                    <button type="submit" name="resultado" value="aprovado" class="botao flex-1">
                        Simular aprovação
                    </button>
                    <button type="submit" name="resultado" value="recusado" class="botao-contorno flex-1">
                        Simular recusa
                    </button>
                </div>
            </form>
        </section>
    </div>
</div>

<?php
require __DIR__ . '/../../incluir/rodape.php';
