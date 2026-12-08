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
         Precisa de internet para a página aparecer estilizada (D-50). -->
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

        /* Classes da casa (D-50): o botão, o campo e o aviso iguais no sistema inteiro.
           Definem cor, fonte e espaçamento; a página acrescenta só posição e largura
           (w-full, flex-1, self-start...). CSS comum, como .titulo e .rotulo: ele vale
           por cima das classes do Tailwind, então a página não deve repetir aqui cor ou
           espaçamento — o da classe ganharia. */
        .botao {
            display: inline-block;
            font-family: 'Oswald', Arial, sans-serif;
            text-transform: uppercase;
            letter-spacing: 0.16em;
            text-align: center;
            background: #0f1e3d;
            color: #f4ecd8;
            padding: 0.875rem 1.5rem;
            cursor: pointer;
        }
        .botao:hover { background: #a63a2a; }

        .botao-contorno {
            display: inline-block;
            font-family: 'Oswald', Arial, sans-serif;
            text-transform: uppercase;
            letter-spacing: 0.16em;
            text-align: center;
            border: 1px solid #0f1e3d;
            padding: 0.5rem 1.25rem;
            cursor: pointer;
        }
        .botao-contorno:hover { background: #0f1e3d; color: #f4ecd8; }

        .campo {
            padding: 0.5rem 0;
            background: transparent;
            border-bottom: 1px solid #0f1e3d;
        }
        .campo:focus { outline: none; border-color: #a63a2a; }

        .aviso {
            background: #e8dcc0;
            border-left: 3px solid #a63a2a;
            padding: 0.75rem 1rem;
        }
    </style>
</head>
<!-- min-h-screen + flex-col, junto com o flex-1 do <main>: o conteúdo ocupa
     o espaço que sobra, e o rodapé fica no fim da tela mesmo em página curta. -->
<body class="bg-[#f4ecd8] text-[#0f1e3d] min-h-screen flex flex-col">

<!-- Três colunas no computador: conta e busca | marca | pedidos e sacola.
     No celular vira uma coluna: a marca sobe (order-first) e os links
     quebram linha (flex-wrap) em vez de sair da tela. -->
<header class="bg-[#0f1e3d] text-[#f4ecd8] px-6 md:px-8 py-5
               flex flex-col items-center gap-4 md:grid md:grid-cols-[1fr_auto_1fr]">

    <nav class="rotulo flex flex-wrap items-center justify-center md:justify-start gap-6 text-xs uppercase tracking-[0.16em]">
        <!-- A conta fica onde era "Loja": o emblema do centro já leva à vitrine (D-51).
             Só o ícone, desenhado aqui mesmo como o emblema; o aria-label é o nome que
             o leitor de tela lê. Sem login, a rota /conta leva à tela de entrar.
             No hover o traço fica tijolo: ele usa a cor do texto (currentColor). -->
        <a href="/conta" aria-label="Minha conta" class="hover:text-[#a63a2a]">
            <svg viewBox="0 0 24 24" class="w-4 h-4" aria-hidden="true"
                 fill="none" stroke="currentColor" stroke-width="1.5">
                <circle cx="12" cy="8" r="4"/>
                <path d="M4 21 C4 16.5 7.5 14 12 14 C16.5 14 20 16.5 20 21"/>
            </svg>
        </a>
        <form method="get" action="/">
            <input
                type="search" name="busca"
                value="<?= escapar($_GET['busca'] ?? '') ?>"
                placeholder="Buscar"
                aria-label="Buscar produtos"
                class="rotulo w-48 bg-transparent border-b border-[#f4ecd8]/50 text-[#f4ecd8] text-xs uppercase tracking-[0.16em] placeholder:text-[#f4ecd8]/60 py-1 focus:outline-none focus:border-[#f4ecd8]">
        </form>
    </nav>

    <!-- O emblema W é o mesmo desenho de docs/diagramas/imagens-loja -->
    <a href="/" class="order-first md:order-none flex items-center gap-3 titulo text-2xl font-black tracking-[0.28em]">
        <svg viewBox="0 0 96 88" class="w-7 h-7" aria-hidden="true">
            <path fill="currentColor" fill-rule="evenodd" d="M7 4 L30 4 L30 13 L24 13 L38 30 L41.5 21.5 L46 23.2 L50.5 21.5 L54 30 L72 13 L66 13 L66 4 L89 4 L89 13 L66 33 L66 74 L48 84 L30 74 L30 33 L7 13 Z M47.5 38.5 L55 43.5 L56 65 L47 75 L40 66.5 L39.7 45.5 Z M42.9 25.6 L44.1 25.6 L44.1 28.6 L42.9 28.6 Z M48 25.6 L49.2 25.6 L49.2 28.6 L48 28.6 Z"/>
        </svg>
        WONNER
    </a>

    <nav class="rotulo flex flex-wrap items-center justify-center md:justify-end gap-6 text-xs uppercase tracking-[0.16em]">
        <!-- Entrar e Sair não ficam aqui (D-51): sem login, o ícone da conta leva à
             tela de entrar; com login, o Sair está em Minha conta -->
        <?php if (estaLogado()): ?>
            <a href="/pedidos" class="hover:underline">Meus pedidos</a>
            <?php if (ehAdmin()): ?>
                <a href="/admin" class="hover:underline">Painel</a>
            <?php endif; ?>
        <?php endif; ?>

        <a href="/sacola" class="hover:underline">
            Sacola<?php if ($pecasNaSacola > 0): ?> (<?= escapar($pecasNaSacola) ?>)<?php endif; ?>
        </a>
    </nav>
</header>

<!-- Largura (D-50): larga por padrão, para a loja e o painel. A tela de
     formulário pede a estreita definindo $estreita = true antes do topo. -->
<main class="w-full flex-1 <?= isset($estreita) ? 'max-w-3xl' : 'max-w-6xl' ?> mx-auto px-6 pt-14 pb-24">

<?php if ($aviso): ?>
    <p class="aviso mb-8">
        <?= escapar($aviso) ?>
    </p>
<?php endif; ?>
