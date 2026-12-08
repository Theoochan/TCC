<?php

// Fim do HTML de toda página da loja.
// As categorias são só leitura para exibir, como o contador da sacola no topo.
// Nome próprio para não sobrescrever o $categorias da home.
$categoriasRodape = Categoria::listar();
?>
</main>

<footer class="bg-[#0f1e3d] text-[#f4ecd8] px-6 md:px-8 pt-14 pb-8">
    <div class="max-w-6xl mx-auto grid grid-cols-1 md:grid-cols-[2fr_1fr_1fr] gap-10 pb-10 border-b border-[#f4ecd8]/20">
        <div>
            <p class="titulo text-xl font-black tracking-[0.28em] mb-4">WONNER</p>
            <p class="italic text-[#f4ecd8]/75 max-w-sm">
                Peças feitas com propósito, para quem constrói a própria vitória.
            </p>
        </div>

        <div>
            <p class="rotulo text-xs uppercase tracking-[0.16em] mb-4">Loja</p>
            <ul class="flex flex-col gap-2 text-sm">
                <?php foreach ($categoriasRodape as $categoria): ?>
                    <li>
                        <a href="<?= escapar(urlVitrine($categoria['id'], null, null)) ?>" class="hover:underline">
                            <?= escapar($categoria['nome']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <!-- O canal de atendimento do D-18: troca, devolução e cancelamento são pedidos
             por aqui, e não pelo sistema (D-52) -->
        <div>
            <p class="rotulo text-xs uppercase tracking-[0.16em] mb-4">Atendimento</p>
            <!-- mailto: o clique abre o programa de e-mail do cliente, já com o endereço -->
            <a href="mailto:<?= escapar(ATENDIMENTO_EMAIL) ?>" class="text-sm hover:underline">
                <?= escapar(ATENDIMENTO_EMAIL) ?>
            </a>
            <p class="text-sm text-[#f4ecd8]/75 mt-2">
                Trocas e devoluções em até <?= escapar(ARREPENDIMENTO_DIAS) ?> dias corridos do recebimento.
            </p>
        </div>
    </div>

    <p class="max-w-6xl mx-auto pt-6 rotulo text-[11px] uppercase tracking-[0.16em] text-[#f4ecd8]/60">
        © MMXXVI <?= SITE_NOME ?> · Won by your own
    </p>
</footer>

</body>
</html>
