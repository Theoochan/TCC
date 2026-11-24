<?php

//Os cinco relatórios do painel (D-17). Exceção ao "um modelo por tabela" (D-38):
//cada relatório cruza várias tabelas e não pertence a nenhuma delas. Juntos, num
//arquivo só, são também a seção 4.4 do documento (D-49).
//Os de venda só contam os pedidos que Venda::sqlVendida() aceita (regra 1), e os
//valores vêm do subtotal congelado na venda, nunca do preço atual (regra 2).

class Relatorio{

    //Vendas por Cliente: quem mais compra. O total de cada pedido é itens + frete;
    //a mesma subconsulta aparece no SUM (valor total) e no AVG (ticket médio).
    public static function vendasPorCliente(){
        $sql =
            'SELECT
                u.nome,
                COUNT(*) AS pedidos,
                SUM(ve.valor_frete + (SELECT SUM(vi.subtotal) FROM venda_item vi WHERE vi.venda_id = ve.id)) AS valor_total,
                AVG(ve.valor_frete + (SELECT SUM(vi.subtotal) FROM venda_item vi WHERE vi.venda_id = ve.id)) AS ticket_medio,
                MAX(ve.created_at) AS ultimo_pedido
            FROM venda ve
            JOIN usuario u ON u.id = ve.usuario_id
            WHERE ve.situacao IN ' . Venda::sqlVendida() . '
            GROUP BY u.id, u.nome
            ORDER BY valor_total DESC';

        return conexao()->query($sql)->fetchAll();
    }


    //Produtos Vendidos: o que mais vende, detalhado por variante. A receita é só
    //dos itens, sem o frete.
    public static function produtosVendidos(){
        $sql =
            'SELECT
                p.nome,
                c.nome AS cor_nome,
                v.tamanho,
                SUM(vi.qtde_vendida) AS quantidade,
                SUM(vi.subtotal) AS receita
            FROM venda_item vi
            JOIN venda ve ON ve.id = vi.venda_id
            JOIN variante_produto v ON v.id = vi.variante_produto_id
            JOIN produto p ON p.id = v.produto_id
            JOIN cor c ON c.id = v.cor_id
            WHERE ve.situacao IN ' . Venda::sqlVendida() . '
            GROUP BY v.id, p.nome, c.nome, v.tamanho
            ORDER BY quantidade DESC, p.nome';

        return conexao()->query($sql)->fetchAll();
    }


    //Vendas por Tamanho: como distribuir a próxima produção. ORDER BY numa coluna
    //ENUM segue a ordem da lista declarada (PP, P, M...), não a alfabética.
    //O percentual é calculado aqui, sobre o total de peças vendidas.
    public static function vendasPorTamanho(){
        $sql =
            'SELECT
                v.tamanho,
                SUM(vi.qtde_vendida) AS quantidade
            FROM venda_item vi
            JOIN venda ve ON ve.id = vi.venda_id
            JOIN variante_produto v ON v.id = vi.variante_produto_id
            WHERE ve.situacao IN ' . Venda::sqlVendida() . '
            GROUP BY v.tamanho
            ORDER BY v.tamanho';

        $linhas = conexao()->query($sql)->fetchAll();

        $total = 0;
        foreach ($linhas as $linha) {
            $total = $total + $linha['quantidade'];
        }

        foreach ($linhas as $i => $linha) {
            $linhas[$i]['percentual'] = round(100 * $linha['quantidade'] / $total);
        }

        return $linhas;
    }


    //Estoque de Produtos: o que repor antes de esgotar. Só variantes ativas. A
    //reserva conta a de todos os clientes: o sqlReservado recebe 0, que não é
    //cliente nenhum. Quem tem menos disponível vem primeiro.
    public static function estoque(){
        $sql =
            'SELECT
                p.nome,
                c.nome AS cor_nome,
                v.tamanho,
                v.qtd_estoque,
                ' . VarianteProduto::sqlReservado() . ' AS reservado
            FROM variante_produto v
            JOIN produto p ON p.id = v.produto_id
            JOIN cor c ON c.id = v.cor_id
            WHERE v.situacao = \'ativo\'
            ORDER BY v.qtd_estoque - reservado, p.nome';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([0]);

        return $consulta->fetchAll();
    }


    //A linha que pede reposição: disponível até ESTOQUE_BAIXO, esgotado incluído.
    public static function estoqueBaixo($variante){
        return VarianteProduto::quantidadeDisponivel($variante) <= ESTOQUE_BAIXO;
    }


    //Os números do topo do painel (D-50), somados das linhas que os relatórios já
    //trouxeram — sem consulta nova —, mais quantos pedidos esperam separação.
    public static function indicadores($clientes, $estoque){
        $vendido = 0;
        $pedidos = 0;
        foreach ($clientes as $linha) {
            $vendido = $vendido + $linha['valor_total'];
            $pedidos = $pedidos + $linha['pedidos'];
        }

        $estoqueBaixo = 0;
        foreach ($estoque as $linha) {
            if (Relatorio::estoqueBaixo($linha)) {
                $estoqueBaixo = $estoqueBaixo + 1;
            }
        }

        $ticket = 0;
        if ($pedidos > 0) {
            $ticket = round($vendido / $pedidos, 2);
        }

        return [
            'vendido'       => $vendido,
            'pedidos'       => $pedidos,
            'ticket'        => $ticket,
            'estoque_baixo' => $estoqueBaixo,
            'a_separar'     => Venda::contarASeparar(),
        ];
    }


    //Pagamentos Recebidos: a entrada de caixa. Só pagamento aprovado — o estornado
    //voltou ao cliente (D-49). DATE_FORMAT transforma a data em texto ("2026-11");
    //esse texto vira o grupo do mês, e com o ano na frente ele também ordena certo.
    public static function pagamentosRecebidos(){
        $sql =
            'SELECT
                DATE_FORMAT(pg.data_confirmacao, \'%Y-%m\') AS mes,
                pg.metodo,
                pg.qtde_parcelas,
                COUNT(*) AS pagamentos,
                SUM(pg.valor) AS valor
            FROM pagamento pg
            WHERE pg.situacao = \'aprovado\'
            GROUP BY mes, pg.metodo, pg.qtde_parcelas
            ORDER BY mes DESC, pg.metodo, pg.qtde_parcelas';

        return conexao()->query($sql)->fetchAll();
    }
}
