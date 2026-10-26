<?php

// Começo do HTML de toda página da loja.
// A página define $titulo antes de incluir este arquivo.

$aviso = pegarAviso();

// Peças na sacola, para o contador do menu. Só leitura para exibir: a regra
// de contar peças, e não linhas, está em CarrinhoItem::contarPecas().
// Feito aqui, e não em cada página, para nenhuma página precisar lembrar.
$pecasNaSacola = 0;
if (estaLogado()) {
    $pecasNaSacola = CarrinhoItem::contarPecas($_SESSION['usuario_id']);
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= escapar($titulo ?? '') ?> · <?= SITE_NOME ?></title>

    <!-- Tailwind pelo CDN: compila no navegador, sem nada para instalar.
         Na entrega E9 isto vira um arquivo CSS gerado pelo Tailwind CLI —
         e as classes do HTML continuam as mesmas. -->
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;900&family=Oswald:wght@500;600&family=Libre+Caslon+Text:ital@0;1&display=swap" rel="stylesheet">

    <!-- As fontes da identidade. Só isto fica fora do Tailwind, porque
         é mais simples que declarar a família em cada elemento. -->
    <style>
        body   { font-family: 'Libre Caslon Text', Georgia, serif; }
        .titulo  { font-family: 'Cinzel', Georgia, serif; }
        .rotulo  { font-family: 'Oswald', Arial, sans-serif; }
    </style>
</head>
<!-- min-h-screen + flex-col, junto com o flex-1 do <main>: o conteúdo ocupa
     o espaço que sobra, e o rodapé fica no fim da tela mesmo em página curta. -->
<body class="bg-[#f4ecd8] text-[#0f1e3d] min-h-screen flex flex-col">

<header class="bg-[#0f1e3d] px-8 py-5 flex flex-wrap items-baseline justify-between gap-x-8 gap-y-4">
    <a href="/" class="titulo text-[#f4ecd8] text-2xl font-black tracking-[0.28em]">
        WONNER
    </a>
    
    <nav class="rotulo flex gap-6 text-xs uppercase tracking-[0.16em] text-[#f4ecd8]">
        <form method="get" action="/">
            <input 
                type="search" name="busca"
                value="<?= escapar($_GET['busca'] ?? '') ?>"
                placeholder="Buscar"
                aria-label="Buscar produtos"
                class="rotulo w-56 bg-transparent border-b border-[#f4ecd8]/50 text-[#f4ecd8] text-xs uppercase tracking-[0.16em] placeholder:text-[#f4ecd8]/60 py-1 focus:outline-none focus:border-[#f4ecd8]">
        </form>
        <a href="/" class="hover:underline">Loja</a>
        <a href="/sacola" class="hover:underline">
            Sacola<?php if ($pecasNaSacola > 0): ?> (<?= escapar($pecasNaSacola) ?>)<?php endif; ?>
        </a>

        <?php if (estaLogado()): ?>
            <a href="/pedidos" class="hover:underline">Meus pedidos</a>
            <?php if (ehAdmin()): ?>
                <a href="/admin" class="hover:underline">Painel</a>
            <?php endif; ?>
            <!-- Sair é POST, não link: link pode ser disparado por outro site
                 com uma simples <img>. Como POST, passa pela verificação de
                 CSRF do index.php. O botão imita os links ao lado. -->
            <form method="post" action="/sair">
                <input type="hidden" name="token" value="<?= escapar(tokenCsrf()) ?>">
                <button type="submit"
                        class="uppercase tracking-[0.16em] cursor-pointer hover:underline">
                    Sair
                </button>
            </form>
        <?php else: ?>
            <a href="/entrar" class="hover:underline">Entrar</a>
        <?php endif; ?>
    </nav>
</header>

<main class="w-full flex-1 max-w-3xl mx-auto px-6 pt-14 pb-24">

<?php if ($aviso): ?>
    <p class="bg-[#e8dcc0] border-l-[3px] border-[#a63a2a] px-4 py-3 mb-8">
        <?= escapar($aviso) ?>
    </p>
<?php endif; ?>
