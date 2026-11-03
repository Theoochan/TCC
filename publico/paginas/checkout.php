<?php

//O pedido aguardando pagamento: itens com preço congelado, endereço, frete, total,
//o horário até quando as peças estão reservadas, e a simulação do pagamento (D-46).

$titulo = 'Seu pedido';

$venda = Venda::pendente($_SESSION['usuario_id']);
if ($venda === null) {
    avisar('Você não tem pedido aguardando pagamento.');
    redirecionar('/sacola');
}

$itens       = Venda::itens($venda['id']);
$total       = Venda::calcularTotal($venda, $itens);
$frete       = FaixaFrete::calcularPara($venda['cep']);
$maxParcelas = Pagamento::parcelasPermitidas($total);

require __DIR__ . '/../../incluir/topo.php';
?>

<h1 class="titulo text-4xl md:text-5xl font-black mb-3">Pedido nº <?= escapar($venda['id']) ?></h1>

<!-- Horário fixo: sem JavaScript, um relógio que corre fica para a E9 -->
<p class="italic text-[#0f1e3d]/65 mb-10">
    Suas peças estão reservadas até
    <strong class="not-italic text-[#a63a2a]"><?= escapar(date('H:i', strtotime($venda['reserva_expira_em']))) ?></strong>.
    <a href="/sacola" class="underline underline-offset-4 ml-2">Alterar pedido</a>
</p>

<ul class="border-t border-[#0f1e3d]/20">
    <?php foreach ($itens as $item): ?>
        <li class="py-4 border-b border-[#0f1e3d]/20 flex gap-5 items-center">
            <img src="<?= escapar(urlImagem($item['arquivo'])) ?>"
                 alt="<?= escapar($item['nome']) ?>"
                 class="w-14 h-16 object-cover">
            <div class="flex-1">
                <p class="titulo font-bold"><?= escapar($item['nome']) ?></p>
                <p class="italic text-sm text-[#0f1e3d]/65">
                    <?= escapar($item['cor_nome']) ?> · <?= escapar($item['tamanho']) ?>
                    · <?= escapar($item['qtde_vendida']) ?> un.
                </p>
            </div>
            <p class="rotulo whitespace-nowrap"><?= escapar(dinheiro($item['subtotal'])) ?></p>
        </li>
    <?php endforeach; ?>
</ul>

<div class="py-6 border-b border-[#0f1e3d]/20 grid grid-cols-1 md:grid-cols-2 gap-6">
    <div>
        <p class="rotulo text-xs uppercase tracking-[0.14em] mb-2">Entrega</p>
        <p><?= escapar($venda['destinatario']) ?></p>
        <p class="text-sm text-[#0f1e3d]/80">
            <?= escapar($venda['endereco']) ?>, <?= escapar($venda['numero']) ?>
            <?= escapar($venda['complemento']) ?><br>
            <?= escapar($venda['cidade']) ?> · <?= escapar($venda['uf']) ?> · CEP <?= escapar($venda['cep']) ?>
        </p>
    </div>
    <div class="md:text-right">
        <p class="text-sm">Frete <?= escapar(dinheiro($venda['valor_frete'])) ?>
            <?php if ($frete !== null): ?>
                · até <?= escapar($frete['prazo_dias']) ?> dias úteis
            <?php endif; ?>
        </p>
        <p class="titulo text-2xl font-bold mt-1">Total <?= escapar(dinheiro($total)) ?></p>
    </div>
</div>

<form method="post" action="/checkout/pagar" class="pt-8 flex flex-col gap-6">
    <input type="hidden" name="token" value="<?= escapar(tokenCsrf()) ?>">

    <p class="rotulo text-xs uppercase tracking-[0.14em]">Forma de pagamento</p>

    <!-- peer: o bloco de parcelas, logo depois do rádio Crédito, só aparece com ele
         marcado. Tudo CSS. Campo escondido ainda é enviado, por isso o servidor
         também força 1 parcela fora do crédito (Pagamento::normalizarParcelas). -->
    <div class="flex flex-wrap items-center gap-x-2 gap-y-4">
        <label class="flex items-center gap-2 mr-6 cursor-pointer">
            <input type="radio" name="metodo" value="pix" required class="accent-[#0f1e3d]"> PIX
        </label>
        <label class="flex items-center gap-2 mr-6 cursor-pointer">
            <input type="radio" name="metodo" value="debito" class="accent-[#0f1e3d]"> Débito
        </label>

        <input type="radio" name="metodo" value="credito" id="credito" class="peer accent-[#0f1e3d]">
        <label for="credito" class="cursor-pointer">Crédito</label>

        <div class="hidden peer-checked:block w-full">
            <label class="flex items-center gap-3">
                <span class="italic text-sm text-[#0f1e3d]/65">Parcelas</span>
                <select name="parcelas"
                        class="py-2 bg-transparent border-b border-[#0f1e3d] focus:outline-none focus:border-[#a63a2a]">
                    <?php for ($n = 1; $n <= $maxParcelas; $n++): ?>
                        <option value="<?= $n ?>"><?= $n ?>× de <?= escapar(dinheiro($total / $n)) ?> sem juros</option>
                    <?php endfor; ?>
                </select>
            </label>
        </div>
    </div>

    <!-- Dois botões no mesmo formulário: só o clicado envia o seu name/value -->
    <div class="flex flex-col md:flex-row gap-3">
        <button type="submit" name="resultado" value="aprovado"
                class="rotulo uppercase tracking-[0.16em] bg-[#0f1e3d] text-[#f4ecd8] px-6 py-4 flex-1 cursor-pointer hover:bg-[#a63a2a]">
            Simular aprovação
        </button>
        <button type="submit" name="resultado" value="recusado"
                class="rotulo uppercase tracking-[0.16em] border border-[#0f1e3d] px-6 py-4 flex-1 cursor-pointer hover:bg-[#0f1e3d] hover:text-[#f4ecd8]">
            Simular recusa
        </button>
    </div>
</form>

<?php
require __DIR__ . '/../../incluir/rodape.php';
