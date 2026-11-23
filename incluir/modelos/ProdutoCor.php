<?php

class ProdutoCor{
    
    //tamanhos de um produto em uma cor, dados em variante produto e pergunta sobre produto_cor (quais tamanhos esse produto cor tem ?)
    //Se cor = null traz tamanhos em todas as cores disponíveis no produto
    //$usuario_id: as reservas dele não contam (sqlReservado); sem login, 0
    public static function tamanhosDisponiveis($produto_id, $cor_id = null, $usuario_id = 0){
        $sql =
            'SELECT
                v.id,
                v.cor_id,
                v.tamanho,
                v.qtd_estoque,
                ' . VarianteProduto::sqlReservado() . ' AS reservado
            FROM variante_produto v
            WHERE v.produto_id = ?
            AND v.situacao = \'ativo\'';

        //O ? do sqlReservado vem antes do WHERE, então o usuário vai primeiro
        $valores = [$usuario_id, $produto_id];

        if ($cor_id !== null) {
            $sql .= ' AND v.cor_id = ?';
            $valores[] = $cor_id;
        }

        $sql .= ' ORDER BY v.tamanho';

        $consulta = conexao()->prepare($sql);
        $consulta->execute($valores);

        return $consulta->fetchAll();
    }

    //Se o produto já existe nesta cor.
    public static function existe($produto_id, $cor_id){
        $sql = 'SELECT COUNT(*) AS total FROM produto_cor WHERE produto_id = ? AND cor_id = ?';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$produto_id, $cor_id]);

        return (int) $consulta->fetch()['total'] > 0;
    }


    //Cria a combinação produto-cor se ela ainda não existir (D-36).
    //Chamado só dentro de VarianteProduto::incluir().
    public static function garantir($produto_id, $cor_id){
        if (ProdutoCor::existe($produto_id, $cor_id)) {
            return;
        }

        $sql = 'INSERT INTO produto_cor (produto_id, cor_id) VALUES (?, ?)';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$produto_id, $cor_id]);
    }


    public static function galeria($produto_id, $cor_id = null){

        $sql = 'SELECT cor_id, arquivo, ordem
                FROM    imagem_produto
                WHERE   produto_id = ?';
        
        $valores = [$produto_id];

        if ($cor_id !== null) {
            $sql .= ' AND cor_id = ?';
            $valores[] = $cor_id;
        }

        $sql .= ' ORDER BY cor_id, ordem';

        $consulta = conexao()->prepare($sql);
        $consulta->execute($valores);

        return $consulta->fetchAll();
    }

    //As cores em que o produto existe — inclusive as sem variante ativa —, para o painel.
    public static function doProduto($produto_id){
        $sql =
            'SELECT
                c.id,
                c.nome
            FROM produto_cor pc
            JOIN cor c ON c.id = pc.cor_id
            WHERE pc.produto_id = ?
            ORDER BY c.nome';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$produto_id]);

        return $consulta->fetchAll();
    }
}
