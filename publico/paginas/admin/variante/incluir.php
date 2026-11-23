<?php

//Inclui uma variante no produto. Só ação, sem HTML; só por POST (D-44).

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar('/admin');
}

$erros = VarianteProduto::incluir((int) ($_POST['produto_id'] ?? 0), $_POST);

avisarResultado($erros, 'Variante incluída.');
redirecionar('/admin/produto?id=' . (int) ($_POST['produto_id'] ?? 0));
