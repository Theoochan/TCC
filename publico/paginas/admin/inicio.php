<?php

//Início do painel: os indicadores no topo e os cinco relatórios do D-17 (seção 1.4.3-C).
//As consultas estão em Relatorio.php; esta tela só desenha. A navegação fica no menu-painel.php.

$titulo = 'Painel';

$clientes    = Relatorio::vendasPorCliente();
$produtos    = Relatorio::produtosVendidos();
$tamanhos    = Relatorio::vendasPorTamanho();
$estoque     = Relatorio::estoque();
$pagamentos  = Relatorio::pagamentosRecebidos();
$indicadores = Relatorio::indicadores($clientes, $estoque);

$metodos = ['pix' => 'PIX', 'debito' => 'Débito', 'credito' => 'Crédito'];

require __DIR__ . '/../../../incluir/topo.php';
require __DIR__ . '/../../../incluir/menu-painel.php';

//Classes que se repetem nas cinco tabelas e nas caixas
$caixa  = 'bg-[#e8dcc0] px-6 py-6';
$cabeca = 'rotulo text-xs uppercase tracking-[0.14em] font-normal text-left py-2 pr-4 border-b border-[#0f1e3d]/20';
$celula = 'py-2 pr-4 border-b border-[#0f1e3d]/15';
$numero = 'titulo text-xl lg:text-2xl font-black mt-2 whitespace-nowrap';
?>

<h1 class="titulo text-4xl md:text-5xl font-black mb-10">Painel</h1>

<!-- ── Indicadores (D-50) ──────────────────────────────────────── -->
<div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-12">
    <div class="<?= $caixa ?>">
        <p class="rotulo text-xs uppercase tracking-[0.14em]">Vendido</p>
        <p class="<?= $numero ?>"><?= escapar(dinheiro($indicadores['vendido'])) ?></p>
    </div>
    <div class="<?= $caixa ?>">
        <p class="rotulo text-xs uppercase tracking-[0.14em]">Pedidos</p>
        <p class="<?= $numero ?>"><?= escapar($indicadores['pedidos']) ?></p>
    </div>
    <div class="<?= $caixa ?>">
        <p class="rotulo text-xs uppercase tracking-[0.14em]">Ticket médio</p>
        <p class="<?= $numero ?>"><?= escapar(dinheiro($indicadores['ticket'])) ?></p>
    </div>
    <div class="<?= $caixa ?>">
        <p class="rotulo text-xs uppercase tracking-[0.14em]">Estoque baixo</p>
        <p class="<?= $numero ?>"><?= escapar($indicadores['estoque_baixo']) ?> <span class="text-sm font-normal">variante(s)</span></p>
    </div>
    <!-- "A separar" leva à fila, e fica em tijolo quando há trabalho esperando -->
    <a href="/admin/pedidos#pago"
       class="<?= $caixa ?> block hover:underline <?= $indicadores['a_separar'] > 0 ? 'text-[#a63a2a]' : '' ?>">
        <p class="rotulo text-xs uppercase tracking-[0.14em]">A separar →</p>
        <p class="<?= $numero ?>"><?= escapar($indicadores['a_separar']) ?> <span class="text-sm font-normal">pedido(s)</span></p>
    </a>
</div>

<!-- overflow-x-auto: no celular, a tabela larga rola dentro da própria caixa -->

<!-- ── Vendas por Cliente ──────────────────────────────────────── -->
<section class="<?= $caixa ?> mb-8">
    <h2 class="titulo text-2xl font-bold mb-4">Vendas por cliente</h2>

    <?php if (count($clientes) === 0): ?>
        <p class="italic text-[#0f1e3d]/65">Ainda não há vendas.</p>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <tr>
                    <th class="<?= $cabeca ?>">Cliente</th>
                    <th class="<?= $cabeca ?> text-right">Pedidos</th>
                    <th class="<?= $cabeca ?> text-right">Valor total</th>
                    <th class="<?= $cabeca ?> text-right">Ticket médio</th>
                    <th class="<?= $cabeca ?> text-right">Último pedido</th>
                </tr>
                <?php foreach ($clientes as $linha): ?>
                    <tr>
                        <td class="<?= $celula ?>"><?= escapar($linha['nome']) ?></td>
                        <td class="<?= $celula ?> text-right"><?= escapar($linha['pedidos']) ?></td>
                        <td class="<?= $celula ?> text-right whitespace-nowrap"><?= escapar(dinheiro($linha['valor_total'])) ?></td>
                        <td class="<?= $celula ?> text-right whitespace-nowrap"><?= escapar(dinheiro($linha['ticket_medio'])) ?></td>
                        <td class="<?= $celula ?> text-right whitespace-nowrap"><?= escapar(dataHora($linha['ultimo_pedido'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</section>

<!-- Lado a lado no computador; um embaixo do outro no celular -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8 items-start">

    <!-- ── Produtos Vendidos ───────────────────────────────────── -->
    <section class="<?= $caixa ?>">
        <h2 class="titulo text-2xl font-bold mb-4">Produtos vendidos</h2>

        <?php if (count($produtos) === 0): ?>
            <p class="italic text-[#0f1e3d]/65">Ainda não há vendas.</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <tr>
                        <th class="<?= $cabeca ?>">Produto</th>
                        <th class="<?= $cabeca ?>">Cor · tamanho</th>
                        <th class="<?= $cabeca ?> text-right">Qtd.</th>
                        <th class="<?= $cabeca ?> text-right">Receita</th>
                    </tr>
                    <?php foreach ($produtos as $linha): ?>
                        <tr>
                            <td class="<?= $celula ?>"><?= escapar($linha['nome']) ?></td>
                            <td class="<?= $celula ?>"><?= escapar($linha['cor_nome']) ?> · <?= escapar($linha['tamanho']) ?></td>
                            <td class="<?= $celula ?> text-right"><?= escapar($linha['quantidade']) ?></td>
                            <td class="<?= $celula ?> text-right whitespace-nowrap"><?= escapar(dinheiro($linha['receita'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <!-- ── Vendas por Tamanho ──────────────────────────────────── -->
    <section class="<?= $caixa ?>">
        <h2 class="titulo text-2xl font-bold mb-4">Vendas por tamanho</h2>

        <?php if (count($tamanhos) === 0): ?>
            <p class="italic text-[#0f1e3d]/65">Ainda não há vendas.</p>
        <?php else: ?>
            <table class="w-full text-sm">
                <tr>
                    <th class="<?= $cabeca ?>">Tamanho</th>
                    <th class="<?= $cabeca ?> text-right">Qtd.</th>
                    <th class="<?= $cabeca ?> w-1/2">Participação</th>
                </tr>
                <?php foreach ($tamanhos as $linha): ?>
                    <tr>
                        <td class="<?= $celula ?>"><?= escapar($linha['tamanho']) ?></td>
                        <td class="<?= $celula ?> text-right"><?= escapar($linha['quantidade']) ?></td>
                        <td class="<?= $celula ?>">
                            <!-- A barra é um <div> com a largura igual ao percentual: CSS puro -->
                            <div class="flex items-center gap-3">
                                <div class="h-2 flex-1 bg-[#f4ecd8]">
                                    <div class="h-2 bg-[#0f1e3d]" style="width: <?= escapar($linha['percentual']) ?>%"></div>
                                </div>
                                <span class="w-10 text-right"><?= escapar($linha['percentual']) ?>%</span>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </section>
</div>

<!-- ── Estoque de Produtos ─────────────────────────────────────── -->
<section class="<?= $caixa ?> mb-8">
    <h2 class="titulo text-2xl font-bold mb-4">Estoque de produtos</h2>

    <?php if (count($estoque) === 0): ?>
        <p class="italic text-[#0f1e3d]/65">Nenhuma variante ativa.</p>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <tr>
                    <th class="<?= $cabeca ?>">Produto</th>
                    <th class="<?= $cabeca ?>">Cor · tamanho</th>
                    <th class="<?= $cabeca ?> text-right">Estoque</th>
                    <th class="<?= $cabeca ?> text-right">Reservado</th>
                    <th class="<?= $cabeca ?> text-right">Disponível</th>
                </tr>
                <?php foreach ($estoque as $linha): ?>
                    <!-- Estoque baixo em tijolo: é a linha que pede reposição -->
                    <tr class="<?= Relatorio::estoqueBaixo($linha) ? 'text-[#a63a2a]' : '' ?>">
                        <td class="<?= $celula ?>"><?= escapar($linha['nome']) ?></td>
                        <td class="<?= $celula ?>"><?= escapar($linha['cor_nome']) ?> · <?= escapar($linha['tamanho']) ?></td>
                        <td class="<?= $celula ?> text-right"><?= escapar($linha['qtd_estoque']) ?></td>
                        <td class="<?= $celula ?> text-right"><?= escapar($linha['reservado']) ?></td>
                        <td class="<?= $celula ?> text-right font-bold"><?= escapar(VarianteProduto::quantidadeDisponivel($linha)) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</section>

<!-- ── Pagamentos Recebidos ────────────────────────────────────── -->
<section class="<?= $caixa ?>">
    <h2 class="titulo text-2xl font-bold mb-4">Pagamentos recebidos</h2>

    <?php if (count($pagamentos) === 0): ?>
        <p class="italic text-[#0f1e3d]/65">Nenhum pagamento aprovado.</p>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <tr>
                    <th class="<?= $cabeca ?>">Mês</th>
                    <th class="<?= $cabeca ?>">Método</th>
                    <th class="<?= $cabeca ?> text-right">Parcelas</th>
                    <th class="<?= $cabeca ?> text-right">Pagamentos</th>
                    <th class="<?= $cabeca ?> text-right">Valor</th>
                </tr>
                <?php foreach ($pagamentos as $linha): ?>
                    <tr>
                        <td class="<?= $celula ?> whitespace-nowrap"><?= escapar($linha['mes']) ?></td>
                        <td class="<?= $celula ?>"><?= escapar($metodos[$linha['metodo']]) ?></td>
                        <td class="<?= $celula ?> text-right"><?= escapar($linha['qtde_parcelas']) ?>×</td>
                        <td class="<?= $celula ?> text-right"><?= escapar($linha['pagamentos']) ?></td>
                        <td class="<?= $celula ?> text-right whitespace-nowrap"><?= escapar(dinheiro($linha['valor'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php
require __DIR__ . '/../../../incluir/rodape.php';
