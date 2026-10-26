<?php

//Recebe o "Remover" da sacola. Só ação, sem HTML; só por POST (D-44).

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar('/sacola');
}

CarrinhoItem::remover($_SESSION['usuario_id'], $_POST['variante_id'] ?? '');

avisar('Item removido da sacola.');
redirecionar('/sacola');
