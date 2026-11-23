<?php

class Pagamento{

    //D-03: mín(6, piso(total / 50)), e no mínimo 1.
    public static function parcelasPermitidas($total){
        $parcelas = (int) floor($total / PARCELA_MINIMA);

        if ($parcelas > PARCELAS_MAX) {
            $parcelas = PARCELAS_MAX;
        }

        if ($parcelas < 1) {
            $parcelas = 1;
        }

        return $parcelas;
    }


    //Fora do crédito é sempre 1. O CSS esconde o campo de parcelas, mas campo
    //escondido continua sendo enviado: quem garante é esta função (D-03).
    public static function normalizarParcelas($metodo, $parcelas){
        if ($metodo !== 'credito') {
            return 1;
        }

        return (int) $parcelas;
    }


    //Confere método e parcelas. Devolve a mensagem de erro, ou texto vazio.
    public static function validar($metodo, $parcelas, $total){
        if (! in_array($metodo, ['pix', 'credito', 'debito'], true)) {
            return 'Escolha a forma de pagamento.';
        }

        if ($parcelas < 1 || $parcelas > Pagamento::parcelasPermitidas($total)) {
            return 'Número de parcelas inválido.';
        }

        return '';
    }


    //Grava uma tentativa de pagamento. Aprovada, leva a hora da confirmação.
    //Chamado por Venda::confirmar() e por Pagamento::recusar().
    public static function registrar($venda_id, $metodo, $parcelas, $valor, $situacao){
        $sql =
            'INSERT INTO pagamento
                (venda_id, metodo, qtde_parcelas, valor, situacao, data_confirmacao)
            VALUES (?, ?, ?, ?, ?, IF(? = \'aprovado\', NOW(), NULL))';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$venda_id, $metodo, $parcelas, $valor, $situacao, $situacao]);
    }


    //Registra a tentativa recusada (D-46). O pedido continua aguardando, e o prazo
    //da reserva NÃO é renovado. Devolve a lista de erros (D-43).
    public static function recusar($usuario_id, $metodo, $parcelas){
        $venda = Venda::pendente($usuario_id);
        if ($venda === null) {
            return ['Seu pedido expirou. Feche de novo a partir da sacola.'];
        }

        $itens    = Venda::itens($venda['id']);
        $total    = Venda::calcularTotal($venda, $itens);
        $parcelas = Pagamento::normalizarParcelas($metodo, $parcelas);

        $erro = Pagamento::validar($metodo, $parcelas, $total);
        if ($erro !== '') {
            return [$erro];
        }

        Pagamento::registrar($venda['id'], $metodo, $parcelas, $total, 'recusado');

        return [];
    }


    //Registra o estorno do pagamento aprovado (D-18). A devolução do dinheiro é
    //feita fora do sistema, junto ao provedor; aqui fica só o registro.
    //Chamado só dentro de Venda::cancelar() e Venda::devolver().
    public static function estornar($venda_id){
        $sql =
            'UPDATE pagamento SET situacao = \'estornado\'
            WHERE venda_id = ?
            AND situacao = \'aprovado\'';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$venda_id]);
    }
}
