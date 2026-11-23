<?php

//Exclui o produto cadastrado por engano: só sem variantes (D-48).
//Só ação, sem HTML; só por POST (D-44).

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar('/admin');
}

$id    = (int) ($_POST['produto_id'] ?? 0);
$erros = Produto::excluir($id);

avisarResultado($erros, 'Produto excluído.');

//Excluído, a página dele não existe mais: volta para a lista
if (count($erros) === 0) {
    redirecionar('/admin/produtos');
}

redirecionar('/admin/produto?id=' . $id);
