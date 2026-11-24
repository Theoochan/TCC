<?php

//Meus pedidos (RF011, D-11): lista com a situação, sem tela de detalhe.

$titulo = 'Meus pedidos';
$estreita = true; //Estreita até a camada 3 da E9 redesenhar a tela (D-50)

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

                    <p class="mt-2">
                        <?= escapar(Venda::rotuloSituacao($pedido['situacao'])) ?>

                        <?php if ($pedido['codigo_rastreio'] !== null): ?>
                            · Rastreio <span class="rotulo"><?= escapar($pedido['codigo_rastreio']) ?></span>
                        <?php endif; ?>
                    </p>

                    <?php if ($pedido['situacao'] === 'aguardando_pagamento'): ?>
                        <p class="text-sm text-[#a63a2a] mt-1">
                            Reservado até <?= escapar(date('H:i', strtotime($pedido['reserva_expira_em']))) ?>
                            · <a href="/checkout" class="underline underline-offset-4">Pagar</a>
                        </p>
                    <?php endif; ?>
                </div>

                <p class="rotulo whitespace-nowrap"><?= escapar(dinheiro($pedido['total'])) ?></p>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<?php
require __DIR__ . '/../../incluir/rodape.php';
