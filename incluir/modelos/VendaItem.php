<?php

class VendaItem{

    //Copia os itens da sacola para o pedido, com o subtotal CONGELADO: o preço de
    //agora vezes a quantidade. Daqui em diante, mudar o preço do produto não
    //altera o pedido (D-09).
    //Chamado só dentro de Venda::abrirCheckout().
    public static function copiar($venda_id, $itens){
        $sql =
            'INSERT INTO venda_item
                (venda_id, variante_produto_id, qtde_vendida, subtotal)
            VALUES (?, ?, ?, ?)';

        $consulta = conexao()->prepare($sql);

        foreach ($itens as $item) {
            $consulta->execute([
                $venda_id,
                $item['variante_produto_id'],
                $item['qtde'],
                $item['valor'] * $item['qtde'],
            ]);
        }
    }
}
