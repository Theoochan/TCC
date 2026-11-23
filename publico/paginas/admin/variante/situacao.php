<?php

//Ativa ou inativa uma variante. Só ação, sem HTML; só por POST (D-44).

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar('/admin');
}

$erros = VarianteProduto::definirSituacao($_POST['variante_id'] ?? 0, $_POST['situacao'] ?? '');

avisarResultado($erros, 'Situação da variante alterada.');
redirecionar('/admin/produto?id=' . (int) ($_POST['produto_id'] ?? 0));
