<?php

//Meus pedidos (RF011, D-11): lista com a situação, sem tela de detalhe.

$titulo = 'Meus pedidos';
$estreita = true; //Lista de uma coluna: lê melhor estreita (D-50)

//D-47: sem isto, pedido com reserva vencida apareceria como "aguardando"
Venda::expirarVencidas();
$pedidos = Venda::listarDoCliente($_SESSION['usuario_id']);

require __DIR__ . '/../../incluir/topo.php';
?>

<h1 class="titulo text-4xl md:text-5xl font-black mb-10">Meus pedidos</h1>

<?php if (count($pedidos) === 0): ?>
    <p class="italic text-[#0f1e3d]/65 mb-6">Você ainda não fez nenhum pedido.</p>
    <a href="/" class="underline underline-offset-4">Voltar à loja</a>
<?php else: ?>
    <ul class="border-t border-[#0f1e3d]/20">
        <?php foreach ($pedidos as $pedido): ?>
            <li class="py-5 border-b border-[#0f1e3d]/20 flex justify-between gap-6">
                <div>
                    <p class="titulo text-lg font-bold">Pedido nº <?= escapar($pedido['id']) ?></p>
                    <p class="italic text-sm text-[#0f1e3d]/65">
                        <?= escapar(dataHora($pedido['created_at'])) ?> · <?= escapar($pedido['pecas']) ?> peça(s)
                    </p>

                    <!-- A situação como rótulo: em tijolo a que pede atenção do cliente
                         (falta pagar, ou foi cancelado), neutra nas demais -->
                    <p class="mt-2">
                        <span class="rotulo text-xs uppercase tracking-[0.16em]
                                     <?= in_array($pedido['situacao'], ['aguardando_pagamento', 'cancelado'], true) ? 'text-[#a63a2a]' : '' ?>">
                            <?= escapar(Venda::rotuloSituacao($pedido['situacao'])) ?>
                        </span>

                        <?php if ($pedido['codigo_rastreio'] !== null): ?>
                            <span class="text-sm">· Rastreio <span class="rotulo"><?= escapar($pedido['codigo_rastreio']) ?></span></span>
                        <?php endif; ?>
                    </p>

                    <!-- Devolução pelo atendimento (D-18, D-52): o sistema não recebe o pedido
                         de devolução; ele diz ao cliente onde pedir -->
                    <?php if ($pedido['situacao'] === 'enviado' || $pedido['situacao'] === 'entregue'): ?>
                        <p class="italic text-sm text-[#0f1e3d]/65 mt-2">
                            Para devolver, escreva para
                            <a href="mailto:<?= escapar(ATENDIMENTO_EMAIL) ?>" class="underline underline-offset-4"><?= escapar(ATENDIMENTO_EMAIL) ?></a>
                            em até <?= escapar(ARREPENDIMENTO_DIAS) ?> dias corridos do recebimento, com o número do pedido.
                        </p>
                    <?php endif; ?>

                    <?php if ($pedido['situacao'] === 'aguardando_pagamento'): ?>
                        <p class="text-sm text-[#a63a2a] mt-1 mb-3">
                            Reservado até <?= escapar(date('H:i', strtotime($pedido['reserva_expira_em']))) ?>
                        </p>
                        <a href="/checkout" class="botao-contorno text-sm">Pagar</a>
                    <?php endif; ?>
                </div>

                <p class="rotulo whitespace-nowrap"><?= escapar(dinheiro($pedido['total'])) ?></p>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<?php
require __DIR__ . '/../../incluir/rodape.php';
