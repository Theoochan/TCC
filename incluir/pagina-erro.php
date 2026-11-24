<?php

// Desenho comum das páginas de erro (403, 404, 413). Quem inclui define antes:
// $titulo (aba do navegador), $codigo, $frase (o título grande) e $mensagem.
$estreita = true; //Tela de texto: largura estreita (D-50)

require __DIR__ . '/topo.php';
?>

<p class="titulo text-7xl md:text-8xl font-black text-[#a63a2a] mb-4"><?= escapar($codigo) ?></p>
<h1 class="titulo text-3xl md:text-4xl font-black leading-tight mb-6"><?= escapar($frase) ?></h1>
<p class="mb-10"><?= escapar($mensagem) ?></p>
<a href="/" class="botao-contorno">Voltar para a loja</a>

<?php
require __DIR__ . '/rodape.php';
