<?php

//Exclui uma variante cadastrada por engano. Só ação, sem HTML; só por POST (D-44).

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar('/admin');
}

$erros = VarianteProduto::excluir($_POST['variante_id'] ?? 0);

avisarResultado($erros, 'Variante excluída.');
redirecionar('/admin/produto?id=' . (int) ($_POST['produto_id'] ?? 0));
