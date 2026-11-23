<?php

class EntradaEstoque{

    //Os valores aceitos pela coluna motivo.
    public static function motivos(){
        return ['compra', 'devolucao', 'ajuste'];
    }


    //Registra a entrada de várias variantes do mesmo produto de uma vez (RF016):
    //uma linha em entrada_estoque por variante preenchida, somando ao estoque.
    //Tudo numa transação: ou entram todas, ou nenhuma. Devolve a lista de erros (D-43).
    public static function registrar($produto_id, $quantidades, $motivo, $observacao){
        $variantes = VarianteProduto::doProduto($produto_id);
        $entradas  = EntradaEstoque::preenchidas($variantes, $quantidades);

        $erros = EntradaEstoque::validar($entradas, $motivo);
        if (count($erros) > 0) {
            return $erros;
        }

        conexao()->beginTransaction();

        foreach ($entradas as $entrada) {
            EntradaEstoque::gravar($entrada['variante']['id'], $entrada['qtde'], $motivo, $observacao);
            VarianteProduto::reporEstoque($entrada['variante']['id'], $entrada['qtde']);
        }

        conexao()->commit();
        return [];
    }


    //Cruza o formulário com as variantes DO PRODUTO: só entram as que tiveram
    //quantidade preenchida. Um id de variante de outro produto, posto à mão no
    //formulário, não casa com nenhuma e é ignorado.
    public static function preenchidas($variantes, $quantidades){
        $entradas = [];

        foreach ($variantes as $variante) {
            $qtde = trim($quantidades[$variante['id']] ?? '');

            if ($qtde !== '') {
                $entradas[] = ['variante' => $variante, 'qtde' => (int) $qtde];
            }
        }

        return $entradas;
    }


    //Confere motivo e quantidades. Devolve a lista de erros.
    public static function validar($entradas, $motivo){
        if (! in_array($motivo, EntradaEstoque::motivos(), true)) {
            return ['Escolha o motivo.'];
        }

        if (count($entradas) === 0) {
            return ['Informe a quantidade de pelo menos um tamanho.'];
        }

        $erros = [];

        foreach ($entradas as $entrada) {
            $tamanho = $entrada['variante']['cor_nome'] . ' ' . $entrada['variante']['tamanho'];

            if ($entrada['qtde'] === 0) {
                $erros[] = $tamanho . ': a quantidade não pode ser zero.';
            } elseif ($entrada['qtde'] < 0 && $motivo !== 'ajuste') {
                $erros[] = $tamanho . ': quantidade negativa só no ajuste.';
            } elseif ($entrada['variante']['qtd_estoque'] + $entrada['qtde'] < 0) {
                $erros[] = $tamanho . ': o ajuste deixaria o estoque negativo.';
            }
        }

        return $erros;
    }


    //Devolve ao estoque as peças de um pedido cancelado antes do envio: elas nunca
    //saíram da loja (D-49). Uma entrada de ajuste por item, com o nº do pedido na
    //observação, para o histórico do estoque explicar a reposição.
    //Chamado só dentro de Venda::cancelar(), que já abriu a transação.
    public static function reporPedido($venda_id, $itens){
        foreach ($itens as $item) {
            EntradaEstoque::gravar($item['variante_produto_id'], $item['qtde_vendida'], 'ajuste', 'Cancelamento do pedido nº ' . $venda_id);
            VarianteProduto::reporEstoque($item['variante_produto_id'], $item['qtde_vendida']);
        }
    }


    //Chamado só dentro de EntradaEstoque::registrar() e EntradaEstoque::reporPedido().
    public static function gravar($variante_id, $qtde, $motivo, $observacao){
        $observacao = trim($observacao);
        if ($observacao === '') {
            $observacao = null;
        }

        $sql =
            'INSERT INTO entrada_estoque (variante_produto_id, qtde, motivo, observacao)
            VALUES (?, ?, ?, ?)';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$variante_id, $qtde, $motivo, $observacao]);
    }
}
