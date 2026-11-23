<?php

//Recebe a foto de um produto numa cor (D-40). O arquivo chega em $_FILES. Só ação, sem HTML; só por POST (D-44).

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar('/admin');
}

$erros = ImagemProduto::enviar((int) ($_POST['produto_id'] ?? 0), $_POST['cor_id'] ?? 0, $_FILES['foto'] ?? []);

avisarResultado($erros, 'Foto enviada.');
redirecionar('/admin/produto?id=' . (int) ($_POST['produto_id'] ?? 0));
