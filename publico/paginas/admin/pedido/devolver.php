<?php

//Registra a devolução de pedido enviado ou entregue, com estorno (D-18).
//Só ação, sem HTML; só por POST (D-44).

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar('/admin/pedidos');
}

$erros = Venda::devolver((int) ($_POST['venda_id'] ?? 0));

avisarResultado($erros, 'Devolução registrada.');
redirecionar('/admin/pedidos');
