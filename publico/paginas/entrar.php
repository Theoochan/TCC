<?php

//Tela de entrada: mostra o formulário e recebe o envio dele.

$titulo = 'Entrar';
$erro   = '';
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email   = trim($_POST['email']);
    $usuario = Usuario::autenticar($email, $_POST['senha']);

    if ($usuario !== null) {
        //Troca o identificador da sessão no login. Se alguém tiver descoberto
        //o identificador anterior, ele deixa de valer exatamente agora.
        session_regenerate_id(true);

        $_SESSION['usuario_id'] = $usuario['id'];
        $_SESSION['nome']       = $usuario['nome'];
        $_SESSION['papel']      = $usuario['papel'];

        //Volta para onde estava antes do login, se houver; senão, a inicial
        redirecionar(paginaLembrada());
    }

    $erro = 'E-mail ou senha inválidos.';
}

require __DIR__ . '/../../incluir/topo.php';
?>

<!-- Caixa areia com o emblema da marca (D-50). Mesmo estilo de campo do cadastro. -->
<div class="max-w-sm mx-auto bg-[#e8dcc0] px-8 py-10">
    <!-- O emblema W é o mesmo desenho do topo; aria-hidden porque é só desenho -->
    <svg viewBox="0 0 96 88" class="w-10 h-10 mx-auto mb-4" aria-hidden="true">
        <path fill="currentColor" fill-rule="evenodd" d="M7 4 L30 4 L30 13 L24 13 L38 30 L41.5 21.5 L46 23.2 L50.5 21.5 L54 30 L72 13 L66 13 L66 4 L89 4 L89 13 L66 33 L66 74 L48 84 L30 74 L30 33 L7 13 Z M47.5 38.5 L55 43.5 L56 65 L47 75 L40 66.5 L39.7 45.5 Z M42.9 25.6 L44.1 25.6 L44.1 28.6 L42.9 28.6 Z M48 25.6 L49.2 25.6 L49.2 28.6 L48 28.6 Z"/>
    </svg>

    <h1 class="titulo text-4xl md:text-5xl font-black mb-10 text-center">Entrar</h1>

    <?php if ($erro !== ''): ?>
        <p class="aviso mb-8">
            <?= escapar($erro) ?>
        </p>
    <?php endif; ?>

    <form method="post" action="/entrar" class="flex flex-col gap-8">
        <input type="hidden" name="token" value="<?= escapar(tokenCsrf()) ?>">

        <label class="flex flex-col gap-2">
            <span class="italic text-xs text-[#0f1e3d]/55">E-mail</span>
            <input type="email" name="email" required autofocus
                   value="<?= escapar($email) ?>"
                   class="campo">
        </label>

        <label class="flex flex-col gap-2">
            <span class="italic text-xs text-[#0f1e3d]/55">Senha</span>
            <input type="password" name="senha" required
                   class="campo">
        </label>

        <button type="submit" class="botao w-full">
            Entrar
        </button>
    </form>

    <p class="mt-8 pt-6 border-t border-[#0f1e3d]/20 italic text-sm text-[#0f1e3d]/65 text-center">
        Ainda não tem conta?
        <a href="/cadastro" class="not-italic text-[#0f1e3d] underline underline-offset-4">Criar conta</a>
    </p>
</div>

<?php
require __DIR__ . '/../../incluir/rodape.php';