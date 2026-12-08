<?php

//Minha conta: o cliente confere os próprios dados e altera nome, telefone e
//endereço. CPF e e-mail só aparecem, e o Sair fica aqui (D-51). A validação está
//em Usuario::alterar().
//A conta é sempre a da sessão: o id nunca vem do formulário.

$titulo   = 'Minha conta';
$estreita = true; //Tela de formulário ou de texto: largura estreita (D-50)

$usuario = Usuario::buscar($_SESSION['usuario_id']);
$valores = $usuario; //Os campos começam com o que está gravado
$erros   = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $erros = Usuario::alterar($_SESSION['usuario_id'], $_POST);

    if (count($erros) === 0) {
        avisar('Dados atualizados.');
        redirecionar('/conta');
    }

    $valores = $_POST; //Com erro, o formulário volta com o que foi digitado
}

require __DIR__ . '/../../incluir/topo.php';
?>

<!-- O Sair mora aqui, e não no topo (D-51). É POST, não link: link pode ser disparado
     por outro site com uma simples <img>; como POST, passa pela verificação de CSRF do
     index.php (D-44). Formulário à parte: o HTML não aceita formulário dentro de outro. -->
<div class="flex justify-between items-center gap-6 mb-10">
    <h1 class="titulo text-4xl md:text-5xl font-black">Minha conta</h1>

    <form method="post" action="/sair">
        <input type="hidden" name="token" value="<?= escapar(tokenCsrf()) ?>">
        <button type="submit" class="botao-contorno">Sair</button>
    </form>
</div>

<?php if (count($erros) > 0): ?>
    <div class="aviso mb-10">
        <p class="mb-2">Corrija para continuar:</p>
        <ul class="list-disc pl-5">
            <?php foreach ($erros as $erro): ?>
                <li><?= escapar($erro) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" action="/conta" class="flex flex-col gap-8">
    <input type="hidden" name="token" value="<?= escapar(tokenCsrf()) ?>">

    <section class="bg-[#e8dcc0] px-6 py-8">
        <h2 class="titulo text-3xl font-bold mb-7">Seus dados</h2>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-8">
            <label class="flex flex-col gap-2 md:col-span-2">
                <span class="italic text-xs text-[#0f1e3d]/55">Nome completo</span>
                <input type="text" name="nome" required
                       value="<?= escapar($valores['nome'] ?? '') ?>"
                       class="campo">
            </label>

            <label class="flex flex-col gap-2">
                <span class="italic text-xs text-[#0f1e3d]/55">Telefone</span>
                <input type="tel" name="telefone" required
                       placeholder="(00) 00000-0000"
                       value="<?= escapar($valores['telefone'] ?? '') ?>"
                       class="campo placeholder:text-[#0f1e3d]/30">
            </label>

            <!-- CPF e e-mail não se alteram (D-51): texto, não campo -->
            <div class="flex flex-col gap-2">
                <span class="italic text-xs text-[#0f1e3d]/55">CPF</span>
                <p class="py-2"><?= escapar($usuario['cpf']) ?></p>
            </div>

            <div class="flex flex-col gap-2 md:col-span-2">
                <span class="italic text-xs text-[#0f1e3d]/55">E-mail</span>
                <p class="py-2"><?= escapar($usuario['email']) ?></p>
            </div>
        </div>
    </section>

    <?php require __DIR__ . '/../../incluir/formulario-endereco.php'; ?>

    <div class="border-t border-[#0f1e3d]/20 pt-8 flex flex-col gap-4">
        <!-- O pedido copia o endereço ao ser fechado (D-22): alterar aqui não muda os fechados -->
        <p class="italic text-sm text-[#0f1e3d]/65">O endereço novo vale para os próximos pedidos.</p>

        <button type="submit"
                class="botao w-full md:w-auto md:self-start">
            Salvar alterações
        </button>
    </div>
</form>

<?php
require __DIR__ . '/../../incluir/rodape.php';
