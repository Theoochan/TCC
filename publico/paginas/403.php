<?php

//Acesso negado: rota protegida, ou formulário com token inválido (D-44).

$titulo   = 'Acesso negado';
$codigo   = '403';
$frase    = 'Você não tem acesso a esta página.';
$mensagem = 'Esta área é restrita, ou o formulário enviado não vale mais. Volte e tente de novo.';

require __DIR__ . '/../../incluir/pagina-erro.php';
