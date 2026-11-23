<?php

//Avança o pedido na expedição: pago → separado, enviado → entregue (D-12).
//Só ação, sem HTML; só por POST (D-44).

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar('/admin/pedidos');
}

$erros = Venda::avancarSituacao((int) ($_POST['venda_id'] ?? 0));

avisarResultado($erros, 'Pedido atualizado.');
redirecionar('/admin/pedidos');
