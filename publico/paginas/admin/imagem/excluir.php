<?php

//Exclui uma foto da galeria. Só ação, sem HTML; só por POST (D-44).

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar('/admin');
}

$erros = ImagemProduto::excluir((int) ($_POST['produto_id'] ?? 0), $_POST['cor_id'] ?? 0, $_POST['ordem'] ?? 0);

avisarResultado($erros, 'Foto excluída.');
redirecionar('/admin/produto?id=' . (int) ($_POST['produto_id'] ?? 0));
