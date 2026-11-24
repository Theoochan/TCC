<?php

//Envio acima do post_max_size do php.ini: o PHP descartou o formulário inteiro.
//Chamada pelo index.php, antes da verificação de CSRF (D-48).

$titulo = 'Arquivo grande demais';
$estreita = true; //Tela de formulário ou de texto: largura estreita (D-50)

require __DIR__ . '/../../incluir/topo.php';
?>

<p class="rotulo text-[11px] uppercase tracking-[0.3em] text-[#a63a2a] mb-3">413</p>

<h1 class="titulo text-4xl font-black leading-tight mb-6">
    Arquivo grande demais.
</h1>

<p class="mb-4">
    O arquivo enviado passa do limite de envio. Volte à página anterior e escolha uma
    foto de até <?= escapar(IMAGEM_MAX_MB) ?> MB, em JPG ou PNG.
</p>
<p class="italic text-[#0f1e3d]/65 mb-8">Foto de celular costuma passar disso: reduza antes de enviar.</p>

<p><a href="/" class="text-[#a63a2a] underline">Voltar para a loja</a></p>

<?php require __DIR__ . '/../../incluir/rodape.php'; ?>
