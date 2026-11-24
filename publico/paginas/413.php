<?php

//Envio acima do post_max_size do php.ini: o PHP descartou o formulário inteiro.
//Chamada pelo index.php, antes da verificação de CSRF (D-48).

$titulo   = 'Arquivo grande demais';
$codigo   = '413';
$frase    = 'Arquivo grande demais.';
$mensagem = 'O arquivo enviado passa do limite de envio. Volte à página anterior e escolha uma foto de até '
          . IMAGEM_MAX_MB . ' MB, em JPG ou PNG. Foto de celular costuma passar disso: reduza antes de enviar.';

require __DIR__ . '/../../incluir/pagina-erro.php';
