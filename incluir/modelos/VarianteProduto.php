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

    //Baixa definitiva do estoque na compra confirmada (D-01).
    //Chamado só dentro de Venda::confirmar().
    public static function baixarEstoque($variante_id, $qtde){
        $sql = 'UPDATE variante_produto SET qtd_estoque = qtd_estoque - ? WHERE id = ?';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$qtde, $variante_id]);
    }
}
