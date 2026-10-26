<?php

class CarrinhoItem{

    //Põe uma variante na sacola. Se ela já estiver lá, soma a quantidade
    //em vez de criar outra linha. Devolve a lista de erros; vazia = incluída (D-43).
    public static function incluir($usuario_id, $variante_id, $qtde){
        if ($variante_id === '') {
            return ['Escolha um tamanho.'];
        }

        $qtde = (int) $qtde;
        if ($qtde < 1) {
            return ['Escolha uma quantidade.'];
        }

        $variante = VarianteProduto::buscar($variante_id);
        if ($variante === null || $variante['situacao'] !== 'ativo') {
            return ['Este tamanho não está disponível.'];
        }

        //Quanto desta variante já está na sacola
        $sql = 'SELECT qtde FROM carrinho_item WHERE usuario_id = ? AND variante_produto_id = ?';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$usuario_id, $variante_id]);

        $linha    = $consulta->fetch();
        $naSacola = 0;
        if ($linha !== false) {
            $naSacola = (int) $linha['qtde'];
        }

        //O limite vale para o total, não só para o que está sendo acrescentado
        $total      = $naSacola + $qtde;
        $disponivel = VarianteProduto::quantidadeDisponivel($variante);

        if ($total > $disponivel) {
            $mensagem = 'Só há ' . $disponivel . ' unidade(s) deste tamanho.';

            if ($naSacola > 0) {
                $mensagem = $mensagem . ' Você já tem ' . $naSacola . ' na sacola.';
            }

            return [$mensagem];
        }

        //Primeira vez: cria a linha. Já estava: atualiza a quantidade.
        if ($naSacola === 0) {
            $sql     = 'INSERT INTO carrinho_item (usuario_id, variante_produto_id, qtde) VALUES (?, ?, ?)';
            $valores = [$usuario_id, $variante_id, $total];
        } else {
            $sql     = 'UPDATE carrinho_item SET qtde = ? WHERE usuario_id = ? AND variante_produto_id = ?';
            $valores = [$total, $usuario_id, $variante_id];
        }

        $consulta = conexao()->prepare($sql);
        $consulta->execute($valores);

        return [];
    }


    //Os itens da sacola, com o preço VIGENTE do catálogo (D-09) e o subtotal.
    //Uma consulta só: a foto, o nome e a cor vêm por JOIN, nunca consultados
    //item a item dentro de um laço (D-37).
    public static function listar($usuario_id){
        $sql =
            'SELECT
                ci.variante_produto_id,
                ci.qtde,
                v.tamanho,
                v.qtd_estoque,
                v.situacao,
                p.id        AS produto_id,
                p.nome,
                p.valor,
                c.id        AS cor_id,
                c.nome      AS cor_nome,
                i.arquivo,
                p.valor * ci.qtde AS subtotal
            FROM carrinho_item ci
            JOIN variante_produto v ON v.id = ci.variante_produto_id
            JOIN produto p          ON p.id = v.produto_id
            JOIN cor c              ON c.id = v.cor_id
            LEFT JOIN imagem_produto i
                   ON i.produto_id = v.produto_id
                  AND i.cor_id     = v.cor_id
                  AND i.ordem      = 1
            WHERE ci.usuario_id = ?
            ORDER BY ci.created_at';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$usuario_id]);

        return $consulta->fetchAll();
    }


    //Soma os subtotais da lista que listar() devolveu. Não consulta o banco:
    //os preços já vieram vigentes.
    public static function total($itens){
        $total = 0;

        foreach ($itens as $item) {
            $total = $total + $item['subtotal'];
        }

        return $total;
    }


    //O que impede comprar o item como está, ou texto vazio se não houver nada.
    //Usa a linha de listar(): não consulta o banco.
    public static function aviso($item){
        if ($item['situacao'] !== 'ativo') {
            return 'Este tamanho saiu de linha.';
        }

        $disponivel = VarianteProduto::quantidadeDisponivel($item);

        if ($disponivel === 0) {
            return 'Esgotado no momento.';
        }

        if ((int) $item['qtde'] > $disponivel) {
            return 'Só há ' . $disponivel . ' disponível(is) — ajuste a quantidade.';
        }

        return '';
    }


    //Aviso de estoque baixo (regra 11 da seção 2.4.1), ou texto vazio.
    //Só informa: problema que impede a compra é papel do aviso().
    public static function avisoEstoque($item){
        $disponivel = VarianteProduto::quantidadeDisponivel($item);

        if ($disponivel > 0 && $disponivel <= ESTOQUE_BAIXO) {
            return 'Últimas ' . $disponivel . ' unidade(s).';
        }

        return '';
    }


    //Muda a quantidade de um item que já está na sacola.
    //Devolve a lista de erros; vazia = alterada (D-43).
    public static function alterarQuantidade($usuario_id, $variante_id, $qtde){
        $qtde = (int) $qtde;
        if ($qtde < 1) {
            return ['A quantidade mínima é 1. Para tirar o item, use Remover.'];
        }

        $variante = VarianteProduto::buscar($variante_id);
        if ($variante === null || $variante['situacao'] !== 'ativo') {
            return ['Este tamanho não está mais disponível.'];
        }

        $disponivel = VarianteProduto::quantidadeDisponivel($variante);
        if ($qtde > $disponivel) {
            return ['Só há ' . $disponivel . ' unidade(s) deste tamanho.'];
        }

        //O WHERE pelo usuário garante que só a própria sacola é alterada
        $sql = 'UPDATE carrinho_item SET qtde = ? WHERE usuario_id = ? AND variante_produto_id = ?';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$qtde, $usuario_id, $variante_id]);

        return [];
    }


    //Total de peças na sacola: duas camisetas iguais e um boné contam 3.
    //COALESCE porque SUM sobre nenhuma linha devolve NULL, não 0.
    public static function contarPecas($usuario_id){
        $sql = 'SELECT COALESCE(SUM(qtde), 0) AS pecas FROM carrinho_item WHERE usuario_id = ?';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$usuario_id]);

        return (int) $consulta->fetch()['pecas'];
    }


    //Tira o item da sacola. Sem validação: remover o que não está lá não faz nada.
    public static function remover($usuario_id, $variante_id){
        $sql = 'DELETE FROM carrinho_item WHERE usuario_id = ? AND variante_produto_id = ?';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$usuario_id, $variante_id]);

        return [];
    }
}
