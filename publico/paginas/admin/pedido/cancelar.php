<?php

//Cancela pedido pago ou separado, com estorno e volta das peças ao estoque (D-18, D-49).
//Só ação, sem HTML; só por POST (D-44).

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar('/admin/pedidos');
}

$erros = Venda::cancelar((int) ($_POST['venda_id'] ?? 0));

avisarResultado($erros, 'Pedido cancelado. As peças voltaram ao estoque.');
redirecionar('/admin/pedidos');
