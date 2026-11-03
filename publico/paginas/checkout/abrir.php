<?php

//Recebe o "Fechar pedido" da sacola. Só ação, sem HTML; só por POST (D-44).

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar('/sacola');
}

$erros = Venda::abrirCheckout($_SESSION['usuario_id']);

if (count($erros) > 0) {
    avisar(implode(' ', $erros));
    redirecionar('/sacola');
}

redirecionar('/checkout');
