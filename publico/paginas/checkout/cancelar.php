<?php

//Recebe o "Cancelar pedido" da tela do pedido (D-53). Só ação, sem HTML; só por POST (D-44).

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar('/checkout');
}

$erros = Venda::desistir($_SESSION['usuario_id']);

avisarResultado($erros, 'Pedido cancelado. As peças continuam na sua sacola.');
redirecionar('/sacola');
