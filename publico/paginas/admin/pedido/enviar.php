<?php

//Registra o envio: separado → enviado, com o código de rastreio (RF013).
//Só ação, sem HTML; só por POST (D-44).

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar('/admin/pedidos');
}

$erros = Venda::registrarEnvio((int) ($_POST['venda_id'] ?? 0), $_POST['rastreio'] ?? '');

avisarResultado($erros, 'Envio registrado.');
redirecionar('/admin/pedidos');
