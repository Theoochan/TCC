<?php

class FaixaFrete{

    //Valor e prazo da faixa que contém o CEP, ou null se não entregamos lá (D-04).
    //BETWEEN funciona com CEP em texto porque todos têm 8 dígitos: a ordem
    //alfabética coincide com a numérica.
    public static function calcularPara($cep){
        $sql =
            'SELECT
                valor,
                prazo_dias
            FROM faixa_frete
            WHERE ? BETWEEN cep_inicial AND cep_final';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$cep]);

        $linha = $consulta->fetch();
        if ($linha === false) {
            return null;
        }

        return $linha;
    }
}
