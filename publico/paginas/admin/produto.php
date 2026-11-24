<?php

//Cadastro de produto no painel. Sem ?id= cria; com ?id= edita, e mostra também
//as variantes, a entrada de estoque e as fotos. Cada seção envia para a sua
//página de ação (admin/variante, admin/estoque, admin/imagem), que volta para cá.

$id      = $_GET['id'] ?? '';
$erros   = [];
$produto = null;

if ($id !== '') {
    $produto = Produto::buscar($id);

    if ($produto === null) {
        http_response_code(404);
        require __DIR__ . '/../404.php';
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($produto === null) {
        //Criado, segue direto para a edição (exceção ao D-43, registrada no D-48)
        $resultado = Produto::incluir($_POST);
        $erros     = $resultado['erros'];

        if (count($erros) === 0) {
            avisar('Produto criado. Agora cadastre as variantes.');
            redirecionar('/admin/produto?id=' . $resultado['id']);
        }
    } else {
        $erros = Produto::alterar($id, $_POST);

        if (count($erros) === 0) {
            avisar('Produto salvo.');
            redirecionar('/admin/produto?id=' . $id);
        }
    }
}

//O formulário mostra o que foi digitado, se houve erro; senão, o produto em edição
$form = $produto ?? [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = $_POST;
}

$categorias = Categoria::listar();
$titulo     = $produto['nome'] ?? 'Novo produto';

if ($produto !== null) {
    $variantes      = VarianteProduto::doProduto($id);
    $cores          = Cor::listar();
    $coresDoProduto = ProdutoCor::doProduto($id);
    $fotos          = ProdutoCor::galeria($id);
}

require __DIR__ . '/../../../incluir/topo.php';
require __DIR__ . '/../../../incluir/menu-painel.php';

//Cada seção da tela numa caixa areia, como o resumo da sacola (D-50)
$caixa = 'bg-[#e8dcc0] px-6 py-6 mb-10';
?>

<h1 class="titulo text-4xl md:text-5xl font-black mb-8"><?= escapar($titulo) ?></h1>

<?php if (count($erros) > 0): ?>
    <p class="aviso mb-6"><?= escapar(implode(' ', $erros)) ?></p>
<?php endif; ?>

<!-- ── Dados do produto ─────────────────────────────────────────── -->
<form method="post" action="/admin/produto<?= $produto !== null ? '?id=' . escapar($id) : '' ?>"
      class="<?= $caixa ?> grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-6">
    <input type="hidden" name="token" value="<?= escapar(tokenCsrf()) ?>">

    <h2 class="titulo text-2xl font-bold md:col-span-2">Dados do produto</h2>

    <label class="flex flex-col gap-1 md:col-span-2">
        <span class="italic text-xs text-[#0f1e3d]/55">Nome</span>
        <input type="text" name="nome" required value="<?= escapar($form['nome'] ?? '') ?>" class="campo">
    </label>

    <label class="flex flex-col gap-1">
        <span class="italic text-xs text-[#0f1e3d]/55">Categoria</span>
        <select name="categoria_id" required class="campo">
            <option value="">Escolha</option>
            <?php foreach ($categorias as $categoria): ?>
                <option value="<?= escapar($categoria['id']) ?>"
                    <?= (string) ($form['categoria_id'] ?? '') === (string) $categoria['id'] ? 'selected' : '' ?>>
                    <?= escapar($categoria['nome']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>

    <label class="flex flex-col gap-1">
        <span class="italic text-xs text-[#0f1e3d]/55">Preço</span>
        <input type="text" name="valor" required inputmode="decimal" placeholder="189,90"
               value="<?= escapar($form['valor'] ?? '') ?>" class="campo">
    </label>

    <label class="flex flex-col gap-1">
        <span class="italic text-xs text-[#0f1e3d]/55">Modelagem (opcional)</span>
        <select name="modelagem" class="campo">
            <option value="">—</option>
            <?php foreach (Produto::modelagens() as $modelagem): ?>
                <option value="<?= escapar($modelagem) ?>" <?= ($form['modelagem'] ?? '') === $modelagem ? 'selected' : '' ?>>
                    <?= escapar($modelagem) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>

    <label class="flex flex-col gap-1 md:col-span-2">
        <span class="italic text-xs text-[#0f1e3d]/55">Descrição</span>
        <textarea name="descricao" required rows="3" class="campo"><?= escapar($form['descricao'] ?? '') ?></textarea>
    </label>

    <label class="flex flex-col gap-1">
        <span class="italic text-xs text-[#0f1e3d]/55">Composição (opcional)</span>
        <textarea name="composicao" rows="2" class="campo"><?= escapar($form['composicao'] ?? '') ?></textarea>
    </label>

    <label class="flex flex-col gap-1">
        <span class="italic text-xs text-[#0f1e3d]/55">Cuidados (opcional)</span>
        <textarea name="cuidados" rows="2" class="campo"><?= escapar($form['cuidados'] ?? '') ?></textarea>
    </label>

    <label class="flex flex-col gap-1 md:col-span-2">
        <span class="italic text-xs text-[#0f1e3d]/55">Envio e devolução (opcional)</span>
        <textarea name="envio_devolucao" rows="2" class="campo"><?= escapar($form['envio_devolucao'] ?? '') ?></textarea>
    </label>

    <div class="md:col-span-2 flex gap-5 items-center">
        <button type="submit" class="botao">
            <?= $produto !== null ? 'Salvar' : 'Criar produto' ?>
        </button>
        <a href="/admin/produtos" class="italic underline underline-offset-4">cancelar</a>
    </div>
</form>

<?php if ($produto !== null): ?>

    <!-- ── Variantes ────────────────────────────────────────────────── -->
    <section class="<?= $caixa ?>">
        <h2 class="titulo text-2xl font-bold mb-6">Variantes</h2>

        <?php if (count($variantes) === 0): ?>
            <p class="italic text-[#0f1e3d]/65 mb-6">Nenhuma variante ainda. Sem variante ativa, o produto não aparece na loja.</p>
        <?php else: ?>
            <ul class="border-t border-[#0f1e3d]/20 mb-6">
                <?php foreach ($variantes as $variante): ?>
                    <li class="py-3 border-b border-[#0f1e3d]/20 flex flex-wrap justify-between items-center gap-4">
                        <span class="<?= $variante['situacao'] === 'ativo' ? '' : 'text-[#0f1e3d]/40 line-through' ?>">
                            <?= escapar($variante['cor_nome']) ?> · <?= escapar($variante['tamanho']) ?>
                            <span class="rotulo text-xs text-[#0f1e3d]/55 ml-2"><?= escapar($variante['sku']) ?></span>
                        </span>
                        <span class="flex gap-5 items-center">
                            <!-- Largura fixa: os números de estoque ficam alinhados em coluna -->
                            <span class="text-sm w-24 text-right">estoque <?= escapar($variante['qtd_estoque']) ?></span>

                            <form method="post" action="/admin/variante/situacao">
                                <input type="hidden" name="token" value="<?= escapar(tokenCsrf()) ?>">
                                <input type="hidden" name="produto_id" value="<?= escapar($id) ?>">
                                <input type="hidden" name="variante_id" value="<?= escapar($variante['id']) ?>">
                                <input type="hidden" name="situacao" value="<?= $variante['situacao'] === 'ativo' ? 'inativo' : 'ativo' ?>">
                                <button type="submit" class="underline underline-offset-4 cursor-pointer">
                                    <?= $variante['situacao'] === 'ativo' ? 'Inativar' : 'Ativar' ?>
                                </button>
                            </form>

                            <form method="post" action="/admin/variante/excluir">
                                <input type="hidden" name="token" value="<?= escapar(tokenCsrf()) ?>">
                                <input type="hidden" name="produto_id" value="<?= escapar($id) ?>">
                                <input type="hidden" name="variante_id" value="<?= escapar($variante['id']) ?>">
                                <button type="submit" class="italic text-[#a63a2a] underline underline-offset-4 cursor-pointer">Excluir</button>
                            </form>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form method="post" action="/admin/variante/incluir" class="flex flex-wrap gap-4 items-end">
            <input type="hidden" name="token" value="<?= escapar(tokenCsrf()) ?>">
            <input type="hidden" name="produto_id" value="<?= escapar($id) ?>">

            <label class="flex flex-col gap-1">
                <span class="italic text-xs text-[#0f1e3d]/55">Cor</span>
                <select name="cor_id" required class="campo">
                    <option value="">Escolha</option>
                    <?php foreach ($cores as $cor): ?>
                        <option value="<?= escapar($cor['id']) ?>"><?= escapar($cor['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="flex flex-col gap-1">
                <span class="italic text-xs text-[#0f1e3d]/55">Tamanho</span>
                <select name="tamanho" required class="campo">
                    <option value="">—</option>
                    <?php foreach (VarianteProduto::tamanhos() as $tamanho): ?>
                        <option value="<?= escapar($tamanho) ?>"><?= escapar($tamanho) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="flex flex-col gap-1">
                <span class="italic text-xs text-[#0f1e3d]/55">SKU</span>
                <input type="text" name="sku" required placeholder="WNR-XXX-M-NV" class="campo placeholder:text-[#0f1e3d]/30">
            </label>
            <button type="submit" class="botao-contorno">
                Incluir variante
            </button>
        </form>
    </section>

    <!-- ── Entrada de estoque (RF016): vários tamanhos num envio ────── -->
    <?php if (count($variantes) > 0): ?>
        <section class="<?= $caixa ?>">
            <h2 class="titulo text-2xl font-bold mb-2">Entrada de estoque</h2>
            <p class="italic text-sm text-[#0f1e3d]/65 mb-6">Preencha só os tamanhos que entraram. No ajuste, a quantidade pode ser negativa.</p>

            <form method="post" action="/admin/estoque" class="flex flex-col gap-6">
                <input type="hidden" name="token" value="<?= escapar(tokenCsrf()) ?>">
                <input type="hidden" name="produto_id" value="<?= escapar($id) ?>">

                <!-- quantidade[id da variante]: o PHP recebe um array, uma posição por variante -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <?php foreach ($variantes as $variante): ?>
                        <label class="flex flex-col gap-1">
                            <span class="italic text-xs text-[#0f1e3d]/55">
                                <?= escapar($variante['cor_nome']) ?> · <?= escapar($variante['tamanho']) ?> (tem <?= escapar($variante['qtd_estoque']) ?>)
                            </span>
                            <input type="number" name="quantidade[<?= escapar($variante['id']) ?>]" class="campo">
                        </label>
                    <?php endforeach; ?>
                </div>

                <div class="flex flex-wrap gap-4 items-end">
                    <label class="flex flex-col gap-1">
                        <span class="italic text-xs text-[#0f1e3d]/55">Motivo</span>
                        <select name="motivo" required class="campo">
                            <option value="compra">compra</option>
                            <option value="devolucao">devolução</option>
                            <option value="ajuste">ajuste</option>
                        </select>
                    </label>
                    <label class="flex flex-col gap-1 flex-1">
                        <span class="italic text-xs text-[#0f1e3d]/55">Observação (opcional)</span>
                        <input type="text" name="observacao" maxlength="255" class="campo">
                    </label>
                    <button type="submit" class="botao-contorno">
                        Registrar entrada
                    </button>
                </div>
            </form>
        </section>
    <?php endif; ?>

    <!-- ── Fotos, por cor (D-33, D-40) ──────────────────────────────── -->
    <section class="<?= $caixa ?>">
        <h2 class="titulo text-2xl font-bold mb-6">Fotos</h2>

        <?php if (count($coresDoProduto) === 0): ?>
            <p class="italic text-[#0f1e3d]/65">Inclua uma variante primeiro: as fotos pertencem ao produto numa cor.</p>
        <?php else: ?>
            <?php foreach ($coresDoProduto as $cor): ?>
                <p class="rotulo text-xs uppercase tracking-[0.14em] mb-3"><?= escapar($cor['nome']) ?></p>
                <div class="flex flex-wrap gap-4 mb-8">
                    <?php foreach ($fotos as $foto): ?>
                        <?php if ((string) $foto['cor_id'] === (string) $cor['id']): ?>
                            <figure class="w-28">
                                <img src="<?= escapar(urlImagem($foto['arquivo'])) ?>" alt="" class="w-28 h-32 object-cover">
                                <form method="post" action="/admin/imagem/excluir" class="mt-1">
                                    <input type="hidden" name="token" value="<?= escapar(tokenCsrf()) ?>">
                                    <input type="hidden" name="produto_id" value="<?= escapar($id) ?>">
                                    <input type="hidden" name="cor_id" value="<?= escapar($foto['cor_id']) ?>">
                                    <input type="hidden" name="ordem" value="<?= escapar($foto['ordem']) ?>">
                                    <button type="submit" class="text-xs italic text-[#a63a2a] underline underline-offset-4 cursor-pointer">Excluir</button>
                                </form>
                            </figure>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>

            <!-- enctype: sem ele o navegador não envia o arquivo. Ele chega em $_FILES. -->
            <form method="post" action="/admin/imagem/enviar" enctype="multipart/form-data" class="flex flex-wrap gap-4 items-end">
                <input type="hidden" name="token" value="<?= escapar(tokenCsrf()) ?>">
                <input type="hidden" name="produto_id" value="<?= escapar($id) ?>">

                <label class="flex flex-col gap-1">
                    <span class="italic text-xs text-[#0f1e3d]/55">Cor</span>
                    <select name="cor_id" required class="campo">
                        <?php foreach ($coresDoProduto as $cor): ?>
                            <option value="<?= escapar($cor['id']) ?>"><?= escapar($cor['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <!-- max-w-full e w-full: o campo de arquivo não passa da largura da tela no celular -->
                <label class="flex flex-col gap-1 max-w-full">
                    <span class="italic text-xs text-[#0f1e3d]/55">Foto JPG ou PNG, até <?= escapar(IMAGEM_MAX_MB) ?> MB</span>
                    <!-- file: estiliza o botão "Escolher arquivo" que o próprio navegador
                         desenha. Classe da casa não funciona dentro do modificador, por
                         isso os estilos do .botao-contorno estão repetidos aqui. -->
                    <input type="file" name="foto" required accept="image/jpeg,image/png"
                           class="w-full py-2 text-sm file:mr-4 file:px-4 file:py-2 file:border file:border-[#0f1e3d] file:bg-transparent
                                  file:font-['Oswald'] file:uppercase file:tracking-[0.16em] file:cursor-pointer
                                  hover:file:bg-[#0f1e3d] hover:file:text-[#f4ecd8]">
                </label>
                <button type="submit" class="botao-contorno">
                    Enviar foto
                </button>
            </form>
        <?php endif; ?>
    </section>

    <!-- ── Excluir (só o cadastrado por engano, sem variantes — D-48) ── -->
    <form method="post" action="/admin/produto/excluir" class="border-t border-[#0f1e3d]/20 pt-6">
        <input type="hidden" name="token" value="<?= escapar(tokenCsrf()) ?>">
        <input type="hidden" name="produto_id" value="<?= escapar($id) ?>">
        <button type="submit" class="italic text-[#a63a2a] underline underline-offset-4 cursor-pointer">Excluir este produto</button>
    </form>

<?php endif; ?>

<?php
require __DIR__ . '/../../../incluir/rodape.php';
