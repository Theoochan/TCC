<?php

//Fila de pedidos (RF013, D-12): os vendidos, por etapa, com a ação de cada etapa.
//Cancelamento e devolução (D-18) ficam à parte, em tijolo, longe do avanço.
//Quem confere se a ação vale para o pedido é o modelo, não esta tela.

$titulo = 'Pedidos';

$etapas = [
    'pago'     => 'A separar',
    'separado' => 'A enviar',
    'enviado'  => 'Enviados',
    'entregue' => 'Entregues',
];
$fila = Venda::fila();

require __DIR__ . '/../../../incluir/topo.php';
require __DIR__ . '/../../../incluir/menu-painel.php';
?>

<h1 class="titulo text-4xl md:text-5xl font-black mb-10">Pedidos</h1>

<!-- Contadores (D-50): cada um leva à sua etapa nesta mesma página, pela âncora #id -->
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-12">
    <?php foreach ($etapas as $situacao => $nome): ?>
        <a href="#<?= $situacao ?>" class="bg-[#e8dcc0] px-6 py-6 block hover:underline">
            <p class="rotulo text-xs uppercase tracking-[0.14em]"><?= $nome ?></p>
            <p class="titulo text-3xl font-black mt-2"><?= count($fila[$situacao]) ?></p>
        </a>
    <?php endforeach; ?>
</div>

<?php foreach ($etapas as $situacao => $nome): ?>
    <section id="<?= $situacao ?>" class="mb-14">
        <h2 class="titulo text-2xl font-bold mb-4">
            <?= $nome ?> <span class="rotulo text-sm font-normal text-[#0f1e3d]/55">(<?= count($fila[$situacao]) ?>)</span>
        </h2>

        <?php if (count($fila[$situacao]) === 0): ?>
            <p class="italic text-[#0f1e3d]/65">Nenhum pedido.</p>
        <?php else: ?>
            <ul class="flex flex-col gap-4">
                <?php foreach ($fila[$situacao] as $pedido): ?>
                    <li class="bg-[#e8dcc0] px-6 py-5 flex flex-col gap-3">
                        <div class="flex justify-between gap-6">
                            <div>
                                <p class="titulo text-lg font-bold">
                                    Pedido nº <?= escapar($pedido['id']) ?> · <?= escapar($pedido['cliente']) ?>
                                </p>
                                <p class="italic text-sm text-[#0f1e3d]/65">
                                    <?= escapar(dataHora($pedido['created_at'])) ?> · <?= escapar($pedido['pecas']) ?> peça(s)
                                    <?php if ($pedido['codigo_rastreio'] !== null): ?>
                                        · enviado em <?= escapar(dataHora($pedido['data_envio'])) ?>
                                        · rastreio <span class="rotulo not-italic"><?= escapar($pedido['codigo_rastreio']) ?></span>
                                    <?php endif; ?>
                                </p>
                            </div>
                            <p class="rotulo whitespace-nowrap"><?= escapar(dinheiro($pedido['total'])) ?></p>
                        </div>

                        <!-- <details>: o navegador abre e fecha o bloco no clique do <summary>, sem JavaScript -->
                        <details>
                            <summary class="italic text-sm cursor-pointer underline underline-offset-4">Itens e endereço</summary>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-3 text-sm">
                                <ul>
                                    <?php foreach ($pedido['itens'] as $item): ?>
                                        <li>
                                            <?= escapar($item['qtde_vendida']) ?> × <?= escapar($item['nome']) ?>
                                            · <?= escapar($item['cor_nome']) ?> · <?= escapar($item['tamanho']) ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                                <p>
                                    <?= escapar($pedido['destinatario']) ?><br>
                                    <?= escapar($pedido['endereco']) ?>, <?= escapar($pedido['numero']) ?>
                                    <?= escapar($pedido['complemento']) ?><br>
                                    <?= escapar($pedido['cidade']) ?> · <?= escapar($pedido['uf']) ?> · CEP <?= escapar($pedido['cep']) ?>
                                </p>
                            </div>
                        </details>

                        <div class="flex flex-wrap items-end gap-4">
                            <?php if ($situacao === 'pago' || $situacao === 'enviado'): ?>
                                <form method="post" action="/admin/pedido/avancar">
                                    <input type="hidden" name="token" value="<?= escapar(tokenCsrf()) ?>">
                                    <input type="hidden" name="venda_id" value="<?= escapar($pedido['id']) ?>">
                                    <button type="submit" class="botao-contorno">
                                        <?= $situacao === 'pago' ? 'Separar' : 'Marcar como entregue' ?>
                                    </button>
                                </form>
                            <?php elseif ($situacao === 'separado'): ?>
                                <form method="post" action="/admin/pedido/enviar" class="flex flex-wrap items-end gap-3">
                                    <input type="hidden" name="token" value="<?= escapar(tokenCsrf()) ?>">
                                    <input type="hidden" name="venda_id" value="<?= escapar($pedido['id']) ?>">
                                    <label class="flex flex-col gap-1">
                                        <span class="italic text-xs text-[#0f1e3d]/55">Código de rastreio</span>
                                        <input type="text" name="rastreio" required maxlength="50" class="campo">
                                    </label>
                                    <button type="submit" class="botao-contorno">Enviar</button>
                                </form>
                            <?php endif; ?>

                            <!-- ml-auto empurra a ocorrência para a direita, longe do avanço -->
                            <?php if ($situacao === 'pago' || $situacao === 'separado'): ?>
                                <form method="post" action="/admin/pedido/cancelar" class="ml-auto">
                                    <input type="hidden" name="token" value="<?= escapar(tokenCsrf()) ?>">
                                    <input type="hidden" name="venda_id" value="<?= escapar($pedido['id']) ?>">
                                    <button type="submit" class="italic text-[#a63a2a] underline underline-offset-4 cursor-pointer">Cancelar pedido</button>
                                </form>
                            <?php else: ?>
                                <form method="post" action="/admin/pedido/devolver" class="ml-auto">
                                    <input type="hidden" name="token" value="<?= escapar(tokenCsrf()) ?>">
                                    <input type="hidden" name="venda_id" value="<?= escapar($pedido['id']) ?>">
                                    <button type="submit" class="italic text-[#a63a2a] underline underline-offset-4 cursor-pointer">Registrar devolução</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
<?php endforeach; ?>

<?php
require __DIR__ . '/../../../incluir/rodape.php';
