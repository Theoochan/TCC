<?php

//Exclui uma categoria sem produtos. Só ação, sem HTML; só por POST (D-44).

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar('/admin');
}

$erros = Categoria::excluir($_POST['id'] ?? 0);

avisarResultado($erros, 'Categoria excluída.');
redirecionar('/admin/categorias');
