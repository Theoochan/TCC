<?php

class VarianteProduto{

    //Regra 5 da seção 2.4.1: unidades reservadas por pedidos ainda dentro do prazo,
    //de OUTROS clientes — as do próprio cliente não contam contra ele.
    //É um pedaço de SQL, para a regra existir num lugar só. Ele tem um ? (o id do
    //cliente) e fica no SELECT, então esse valor vem PRIMEIRO no execute().
    //Quem usa precisa chamar a variante de "v". Visitante sem login passa 0.
    public static function sqlReservado(){
        return
            '(SELECT COALESCE(SUM(vi.qtde_vendida), 0)
            FROM venda_item vi
            JOIN venda ve ON ve.id = vi.venda_id
            WHERE vi.variante_produto_id = v.id
            AND ve.situacao = \'aguardando_pagamento\'
            AND ve.reserva_expira_em > NOW()
            AND ve.usuario_id <> ?)';
    }

    public static function buscar($id, $usuario_id){
        $sql =
            'SELECT
                v.id,
                v.produto_id,
                v.cor_id,
                v.tamanho,
                v.qtd_estoque,
                v.situacao,
                ' . VarianteProduto::sqlReservado() . ' AS reservado
            FROM variante_produto v
            WHERE v.id = ?';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$usuario_id, $id]);

        $linha = $consulta->fetch();
        if ($linha === false) {
            return null;
        }

        return $linha;
    }

    //Quantas unidades podem ser vendidas agora: o estoque menos as reservas
    //dos outros clientes. A linha precisa trazer 'reservado' (sqlReservado).
    public static function quantidadeDisponivel($variante){
        return (int) $variante['qtd_estoque'] - (int) $variante['reservado'];
    }

    public static function disponivel($variante){
        return VarianteProduto::quantidadeDisponivel($variante) > 0;
    }

    //Os valores aceitos pela coluna tamanho, na ordem do ENUM.
    public static function tamanhos(){
        return ['PP', 'P', 'M', 'G', 'GG', 'XG', 'U'];
    }


    //Todas as variantes de um produto, inclusive as inativas, para o painel.
    public static function doProduto($produto_id){
        $sql =
            'SELECT
                v.id,
                v.cor_id,
                c.nome AS cor_nome,
                v.tamanho,
                v.sku,
                v.qtd_estoque,
                v.situacao
            FROM variante_produto v
            JOIN cor c ON c.id = v.cor_id
            WHERE v.produto_id = ?
            ORDER BY c.nome, v.tamanho';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$produto_id]);

        return $consulta->fetchAll();
    }


    //Inclui uma variante. Se a cor é nova para o produto, cria a combinação
    //produto-cor junto (D-36), na mesma transação (D-38). Devolve os erros (D-43).
    public static function incluir($produto_id, $dados){
        $erros = VarianteProduto::validar($produto_id, $dados);
        if (count($erros) > 0) {
            return $erros;
        }

        conexao()->beginTransaction();
        ProdutoCor::garantir($produto_id, $dados['cor_id']);
        VarianteProduto::gravar($produto_id, $dados);
        conexao()->commit();

        return [];
    }


    //Confere a variante nova: cor e tamanho válidos, SKU preenchido e único, e a
    //combinação produto + cor + tamanho ainda inexistente. Devolve a lista de erros.
    public static function validar($produto_id, $dados){
        $erros = [];
        $sku   = trim($dados['sku'] ?? '');

        if (Cor::buscar($dados['cor_id'] ?? '') === null) {
            $erros[] = 'Escolha a cor.';
        }

        if (! in_array($dados['tamanho'] ?? '', VarianteProduto::tamanhos(), true)) {
            $erros[] = 'Escolha o tamanho.';
        }

        if ($sku === '') {
            $erros[] = 'Informe o SKU.';
        } elseif (VarianteProduto::contar('sku = ?', [$sku]) > 0) {
            $erros[] = 'Este SKU já está em uso.';
        }

        $combinacao = 'produto_id = ? AND cor_id = ? AND tamanho = ?';
        if (VarianteProduto::contar($combinacao, [$produto_id, $dados['cor_id'] ?? '', $dados['tamanho'] ?? '']) > 0) {
            $erros[] = 'Este produto já tem esta cor neste tamanho.';
        }

        return $erros;
    }


    //Quantas variantes atendem a uma condição. Usado só pelo validar(), com
    //condições escritas aqui no modelo — nunca com texto vindo do formulário.
    public static function contar($condicao, $valores){
        $sql = 'SELECT COUNT(*) AS total FROM variante_produto WHERE ' . $condicao;

        $consulta = conexao()->prepare($sql);
        $consulta->execute($valores);

        return (int) $consulta->fetch()['total'];
    }


    //Chamado só dentro de VarianteProduto::incluir(). O estoque nasce em zero:
    //entra pela entrada de estoque (RF016).
    public static function gravar($produto_id, $dados){
        $sql =
            'INSERT INTO variante_produto (produto_id, cor_id, tamanho, sku)
            VALUES (?, ?, ?, ?)';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$produto_id, $dados['cor_id'], $dados['tamanho'], trim($dados['sku'])]);
    }


    //Ativa ou inativa a variante. Inativa, ela sai da loja (D-48). Devolve os erros.
    public static function definirSituacao($id, $situacao){
        if (! in_array($situacao, ['ativo', 'inativo'], true)) {
            return ['Situação inválida.'];
        }

        $sql = 'UPDATE variante_produto SET situacao = ? WHERE id = ?';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$situacao, $id]);

        return [];
    }


    //Exclui a variante cadastrada por engano. Com venda ou entrada de estoque, o
    //banco recusaria (RESTRICT); o modelo confere antes e explica (D-48).
    public static function excluir($id){
        if (VarianteProduto::usada($id)) {
            return ['Esta variante tem vendas ou entradas de estoque registradas. Inative-a.'];
        }

        $sql = 'DELETE FROM variante_produto WHERE id = ?';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$id]);

        return [];
    }


    //Se a variante aparece em algum pedido ou em alguma entrada de estoque.
    public static function usada($id){
        $sql =
            'SELECT
                (SELECT COUNT(*) FROM venda_item WHERE variante_produto_id = ?)
              + (SELECT COUNT(*) FROM entrada_estoque WHERE variante_produto_id = ?) AS usos';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$id, $id]);

        return (int) $consulta->fetch()['usos'] > 0;
    }


    //Soma ao estoque (ou subtrai, no ajuste negativo). Nome da seção 2.3.
    //Chamado só dentro de EntradaEstoque::registrar() e EntradaEstoque::reporPedido().
    public static function reporEstoque($variante_id, $qtde){
        $sql = 'UPDATE variante_produto SET qtd_estoque = qtd_estoque + ? WHERE id = ?';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$qtde, $variante_id]);
    }


    //Baixa definitiva do estoque na compra confirmada (D-01).
    //Chamado só dentro de Venda::confirmar().
    public static function baixarEstoque($variante_id, $qtde){
        $sql = 'UPDATE variante_produto SET qtd_estoque = qtd_estoque - ? WHERE id = ?';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$qtde, $variante_id]);
    }
}
