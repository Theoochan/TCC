<?php

//Recebe o "Atualizar" da sacola. Só ação, sem HTML; só por POST (D-44).

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar('/sacola');
}

$erros = CarrinhoItem::alterarQuantidade(
    $_SESSION['usuario_id'],
    $_POST['variante_id'] ?? '',
    $_POST['qtde'] ?? ''
);

if (count($erros) > 0) {
    avisar(implode(' ', $erros));
}

redirecionar('/sacola');
