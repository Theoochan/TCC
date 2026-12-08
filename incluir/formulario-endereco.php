<?php

// Caixa "Endereço" dos formulários do cliente: cadastro e Minha conta (D-51).
// Só os campos, sem a tag <form>: cada página abre e fecha o próprio formulário.
// Quem inclui define $valores, com o que preencher os campos: o que foi enviado
// (cadastro, ou Minha conta com erro) ou o que está gravado (Minha conta).
?>
<section class="bg-[#e8dcc0] px-6 py-8">
    <h2 class="titulo text-3xl font-bold mb-7">Endereço</h2>

    <div class="grid grid-cols-1 md:grid-cols-[180px_1fr] gap-x-6 gap-y-8 mb-8">
        <label class="flex flex-col gap-2">
            <span class="italic text-xs text-[#0f1e3d]/55">CEP</span>
            <input type="text" name="cep" required inputmode="numeric"
                   placeholder="00000-000"
                   value="<?= escapar($valores['cep'] ?? '') ?>"
                   class="campo placeholder:text-[#0f1e3d]/30">
        </label>

        <label class="flex flex-col gap-2">
            <span class="italic text-xs text-[#0f1e3d]/55">Endereço</span>
            <input type="text" name="endereco" required
                   placeholder="Rua, avenida"
                   value="<?= escapar($valores['endereco'] ?? '') ?>"
                   class="campo placeholder:text-[#0f1e3d]/30">
        </label>

        <label class="flex flex-col gap-2">
            <span class="italic text-xs text-[#0f1e3d]/55">Número</span>
            <input type="text" name="numero" required
                   value="<?= escapar($valores['numero'] ?? '') ?>"
                   class="campo">
        </label>

        <label class="flex flex-col gap-2">
            <span class="italic text-xs text-[#0f1e3d]/55">Complemento (opcional)</span>
            <input type="text" name="complemento"
                   placeholder="Apartamento, bloco"
                   value="<?= escapar($valores['complemento'] ?? '') ?>"
                   class="campo placeholder:text-[#0f1e3d]/30">
        </label>
    </div>

    <!-- Cidade larga e estado estreito: a ordem inversa da linha de cima -->
    <div class="grid grid-cols-1 md:grid-cols-[1fr_180px] gap-x-6 gap-y-8">
        <label class="flex flex-col gap-2">
            <span class="italic text-xs text-[#0f1e3d]/55">Cidade</span>
            <input type="text" name="cidade" required
                   value="<?= escapar($valores['cidade'] ?? '') ?>"
                   class="campo">
        </label>

        <label class="flex flex-col gap-2">
            <span class="italic text-xs text-[#0f1e3d]/55">Estado</span>
            <select name="uf" required
                    class="campo">
                <option value="">Escolha</option>
                <?php foreach (listaUfs() as $sigla): ?>
                    <option value="<?= escapar($sigla) ?>"
                        <?= ($valores['uf'] ?? '') === $sigla ? 'selected' : '' ?>>
                        <?= escapar($sigla) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
    </div>
</section>
