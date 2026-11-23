<?php

//Registra a entrada de estoque de várias variantes (RF016). Só ação, sem HTML; só por POST (D-44).

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar('/admin');
}

$erros = EntradaEstoque::registrar((int) ($_POST['produto_id'] ?? 0), $_POST['quantidade'] ?? [], $_POST['motivo'] ?? '', $_POST['observacao'] ?? '');

avisarResultado($erros, 'Entrada de estoque registrada.');
redirecionar('/admin/produto?id=' . (int) ($_POST['produto_id'] ?? 0));
