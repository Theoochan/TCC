<?php

// ════════════════════════════════════════════════════════════════
// Ponto de entrada do site.
//
// Toda requisição passa por aqui — o .htaccess manda tudo para este
// arquivo. Por isso os require ficam neste lugar só, e as páginas
// não precisam incluir nada.
// ════════════════════════════════════════════════════════════════

require __DIR__ . '/../incluir/config.php';

// Em desenvolvimento, mostra o erro na tela. Em produção, esconde.
ini_set('display_errors', MOSTRAR_ERROS ? '1' : '0');
error_reporting(E_ALL);

require __DIR__ . '/../incluir/conexao.php';
require __DIR__ . '/../incluir/funcoes.php';
require __DIR__ . '/../incluir/modelos.php';

session_start();


// ── Envio grande demais ─────────────────────────────────────────
// Acima do post_max_size do php.ini (8 MB), o PHP descarta o formulário inteiro,
// token junto: chega um POST com conteúdo (CONTENT_LENGTH) e $_POST e $_FILES
// vazios. Sem esta verificação, a de CSRF logo abaixo responderia 403 sem
// explicação (D-48). 413 é o código HTTP de "conteúdo grande demais".

$tamanhoEnviado = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tamanhoEnviado > 0
    && count($_POST) === 0 && count($_FILES) === 0) {
    http_response_code(413);
    require __DIR__ . '/paginas/413.php';
    exit;
}


// ── Proteção contra CSRF ────────────────────────────────────────
//  POST precisa trazer o token que a página desenhou no formulário.
// Feita aqui, antes de qualquer página carregar, pelo mesmo motivo da
// verificação de acesso: nenhum formulário depende de lembrar de conferir.
// E antes da página também porque, se viesse depois, a página poderia
// criar o token e passar no próprio teste.

if ($_SERVER['REQUEST_METHOD'] === 'POST' && tokenValido() === false) {
    http_response_code(403);
    require __DIR__ . '/paginas/403.php';
    exit;
}


// ── Rotas ───────────────────────────────────────────────────────
// Liga o endereço ao arquivo da página. Para criar uma tela nova,
// acrescente uma linha aqui e crie o arquivo em paginas/.

$rotas = [

    // Loja
    '/'          => 'paginas/home.php',

    // As demais entram conforme as entregas:
    '/produto'   => 'paginas/produto.php',
    // '/busca'     => 'paginas/busca.php',
    // '/sacola'    => 'paginas/sacola.php',
    '/entrar'    => 'paginas/entrar.php',
    '/sair' => 'paginas/sair.php',
    '/cadastro'  => 'paginas/cadastro.php',
    '/termos'    => 'paginas/termos.php',

    // Sacola — toda rota /sacola exige login (verificação abaixo)
    '/sacola'           => 'paginas/sacola.php',
    '/sacola/adicionar' => 'paginas/sacola/adicionar.php',
    '/sacola/alterar'   => 'paginas/sacola/alterar.php',
    '/sacola/remover'   => 'paginas/sacola/remover.php',

    // Checkout — toda rota /checkout exige login (verificação abaixo)
    '/checkout'         => 'paginas/checkout.php',
    '/checkout/abrir'   => 'paginas/checkout/abrir.php',
    '/checkout/pagar'   => 'paginas/checkout/pagar.php',
    '/checkout/cancelar' => 'paginas/checkout/cancelar.php',
    '/pedidos'   => 'paginas/pedidos.php',
    '/conta'     => 'paginas/conta.php',

    // Painel
    '/admin'                   => 'paginas/admin/inicio.php',
    '/admin/pedidos'           => 'paginas/admin/pedidos.php',
    '/admin/pedido/avancar'    => 'paginas/admin/pedido/avancar.php',
    '/admin/pedido/enviar'     => 'paginas/admin/pedido/enviar.php',
    '/admin/pedido/cancelar'   => 'paginas/admin/pedido/cancelar.php',
    '/admin/pedido/devolver'   => 'paginas/admin/pedido/devolver.php',
    '/admin/produtos'          => 'paginas/admin/produtos.php',
    '/admin/produto'           => 'paginas/admin/produto.php',
    '/admin/produto/excluir'   => 'paginas/admin/produto/excluir.php',
    '/admin/variante/incluir'  => 'paginas/admin/variante/incluir.php',
    '/admin/variante/situacao' => 'paginas/admin/variante/situacao.php',
    '/admin/variante/excluir'  => 'paginas/admin/variante/excluir.php',
    '/admin/estoque'           => 'paginas/admin/estoque.php',
    '/admin/imagem/enviar'     => 'paginas/admin/imagem/enviar.php',
    '/admin/imagem/excluir'    => 'paginas/admin/imagem/excluir.php',
    '/admin/categorias'        => 'paginas/admin/categorias.php',
    '/admin/categoria/excluir' => 'paginas/admin/categoria/excluir.php',
    '/admin/cores'             => 'paginas/admin/cores.php',
    '/admin/cor/excluir'       => 'paginas/admin/cor/excluir.php',
];


// ── Descobre qual página o visitante pediu ──────────────────────
// parse_url separa o caminho do resto: "/produto?id=7" vira "/produto"

$caminho = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Remove a barra do final, para /sacola/ e /sacola serem a mesma coisa
if ($caminho != '/') {
    $caminho = rtrim($caminho, '/');
}


// ── Verificação de acesso ───────────────────────────────────────
// Feita aqui, antes de a página carregar. Assim toda rota /admin
// está protegida sem depender de a página lembrar de verificar.

if (str_starts_with($caminho, '/admin')) {
    require __DIR__ . '/../incluir/protegido-admin.php';
}

// A sacola é da conta: sem login não há de quem ela seja (D-08, D-09)
if (str_starts_with($caminho, '/sacola')) {
    require __DIR__ . '/../incluir/protegido.php';
}

// O pedido é de quem o abriu
if (str_starts_with($caminho, '/checkout')) {
    require __DIR__ . '/../incluir/protegido.php';
}

// Os pedidos são da conta
if (str_starts_with($caminho, '/pedidos')) {
    require __DIR__ . '/../incluir/protegido.php';
}

// Os dados são de quem entrou (D-51)
if (str_starts_with($caminho, '/conta')) {
    require __DIR__ . '/../incluir/protegido.php';
}


// ── Carrega a página ────────────────────────────────────────────
 
if (isset($rotas[$caminho])) {
    require __DIR__ . '/' . $rotas[$caminho];
} else {
    http_response_code(404);
    require __DIR__ . '/paginas/404.php';
}
