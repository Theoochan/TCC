<?php

class Venda{

    //Abre o pedido a partir da sacola. Devolve a lista de erros; vazia = aberto (D-43).
    //Usuário e frete são lidos ANTES da transação: leitura comum dentro dela fixaria
    //a "foto" do banco antes da trava (ver CarrinhoItem::anexarReservas).
    public static function abrirCheckout($usuario_id){
        $usuario = Usuario::buscar($usuario_id);
        $frete   = FaixaFrete::calcularPara($usuario['cep']);

        if ($frete === null) {
            return ['Ainda não entregamos no CEP do seu cadastro.'];
        }

        //A partir daqui, ou tudo é gravado, ou nada (commit / rollBack)
        conexao()->beginTransaction();

        Venda::expirarVencidas();
        Venda::cancelarPendente($usuario_id);

        $itens = CarrinhoItem::travar($usuario_id);
        $itens = CarrinhoItem::anexarReservas($usuario_id, $itens);
        $erros = CarrinhoItem::validarFechamento($itens);

        if (count($erros) > 0) {
            //Desfaz tudo desde o beginTransaction — inclusive o cancelamento do pendente
            conexao()->rollBack();
            return $erros;
        }

        $venda_id = Venda::criar($usuario, $frete);
        VendaItem::copiar($venda_id, $itens);

        //Grava tudo de uma vez e solta as travas
        conexao()->commit();
        return [];
    }


    //Aprova o pagamento do pedido pendente: grava a tentativa aprovada, baixa o
    //estoque, tira da sacola o que foi comprado e marca o pedido como pago — tudo
    //numa transação (regra 8). Devolve a lista de erros (D-43).
    public static function confirmar($usuario_id, $metodo, $parcelas){
        conexao()->beginTransaction();

        //Idempotência (D-46): só acha o pedido se ele AINDA estiver aguardando.
        //Dois cliques em "aprovar": o segundo espera a trava do primeiro e, quando
        //lê, o pedido já está pago — não acha nada e para aqui.
        $venda = Venda::travarPendente($usuario_id);
        if ($venda === null) {
            conexao()->rollBack();
            return ['Este pedido não está mais aguardando pagamento. Se expirou, feche de novo a partir da sacola.'];
        }

        $itens    = Venda::itens($venda['id']);
        $total    = Venda::calcularTotal($venda, $itens);
        $parcelas = Pagamento::normalizarParcelas($metodo, $parcelas);

        $erro = Pagamento::validar($metodo, $parcelas, $total);
        if ($erro !== '') {
            conexao()->rollBack();
            return [$erro];
        }

        Pagamento::registrar($venda['id'], $metodo, $parcelas, $total, 'aprovado');

        foreach ($itens as $item) {
            VarianteProduto::baixarEstoque($item['variante_produto_id'], $item['qtde_vendida']);
        }

        CarrinhoItem::descontarComprados($usuario_id, $itens);
        Venda::marcarPago($venda['id']);

        conexao()->commit();
        return [];
    }


    //O pedido aguardando pagamento do cliente, ou null. Pedido vencido não conta,
    //mesmo que ainda não tenha sido marcado 'expirado'.
    public static function pendente($usuario_id){
        $sql =
            'SELECT
                id,
                valor_frete,
                destinatario,
                cep,
                endereco,
                numero,
                complemento,
                cidade,
                uf,
                reserva_expira_em
            FROM venda
            WHERE usuario_id = ?
            AND situacao = \'aguardando_pagamento\'
            AND reserva_expira_em > NOW()';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$usuario_id]);

        $linha = $consulta->fetch();
        if ($linha === false) {
            return null;
        }

        return $linha;
    }


    //Os itens do pedido, com o subtotal congelado e o que a tela precisa mostrar.
    //Uma consulta só, no molde do CarrinhoItem::listar() (D-37).
    public static function itens($venda_id){
        $sql =
            'SELECT
                vi.variante_produto_id,
                vi.qtde_vendida,
                vi.subtotal,
                v.tamanho,
                p.nome,
                c.nome AS cor_nome,
                i.arquivo
            FROM venda_item vi
            JOIN variante_produto v ON v.id = vi.variante_produto_id
            JOIN produto p ON p.id = v.produto_id
            JOIN cor c ON c.id = v.cor_id
            LEFT JOIN imagem_produto i
                ON i.produto_id = v.produto_id
                AND i.cor_id = v.cor_id
                AND i.ordem = 1
            WHERE vi.venda_id = ?';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$venda_id]);

        return $consulta->fetchAll();
    }


    //Os pedidos do cliente, do mais recente ao mais antigo, com total e peças.
    //Cancelados e expirados ficam de fora: foram tentativas, não compras.
    //Uma consulta só: total e peças vêm somados por pedido (D-37).
    public static function listarDoCliente($usuario_id){
        $sql =
            'SELECT
                v.id,
                v.created_at,
                v.situacao,
                v.reserva_expira_em,
                v.codigo_rastreio,
                v.valor_frete + COALESCE(SUM(vi.subtotal), 0) AS total,
                COALESCE(SUM(vi.qtde_vendida), 0) AS pecas
            FROM venda v
            LEFT JOIN venda_item vi ON vi.venda_id = v.id
            WHERE v.usuario_id = ?
            AND v.situacao NOT IN (\'cancelado\', \'expirado\')
            GROUP BY v.id
            ORDER BY v.created_at DESC';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$usuario_id]);

        return $consulta->fetchAll();
    }


    //O nome da situação para o cliente ler: aguardando_pagamento → Aguardando pagamento.
    public static function rotuloSituacao($situacao){
        $rotulos = [
            'aguardando_pagamento' => 'Aguardando pagamento',
            'pago'                 => 'Pago',
            'separado'             => 'Separado',
            'enviado'              => 'Enviado',
            'entregue'             => 'Entregue',
            'devolvido'            => 'Devolvido',
        ];

        return $rotulos[$situacao] ?? $situacao;
    }


    //Subtotais congelados mais o frete. Calculado, nunca gravado.
    public static function calcularTotal($venda, $itens){
        $total = $venda['valor_frete'];

        foreach ($itens as $item) {
            $total = $total + $item['subtotal'];
        }

        //Soma de decimais em ponto flutuante sai com resto (239.70000000000002);
        //arredondar para centavos evita que o piso das parcelas erre por isso
        return round($total, 2);
    }


    //Leva a 'expirado' os pedidos cuja reserva venceu. O estoque já voltou sozinho,
    //porque o sqlReservado só conta reserva vigente; isto atualiza a situação.
    public static function expirarVencidas(){
        $sql =
            'UPDATE venda SET situacao = \'expirado\'
            WHERE situacao = \'aguardando_pagamento\'
            AND reserva_expira_em <= NOW()';

        $consulta = conexao()->prepare($sql);
        $consulta->execute();
    }


    //D-31: um pedido não pago por cliente. O anterior é cancelado.
    //Chamado só dentro de Venda::abrirCheckout().
    public static function cancelarPendente($usuario_id){
        $sql =
            'UPDATE venda SET situacao = \'cancelado\'
            WHERE usuario_id = ?
            AND situacao = \'aguardando_pagamento\'';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$usuario_id]);
    }


    //Grava o pedido, com o endereço COPIADO do cadastro e o frete congelado, e a
    //reserva valendo por RESERVA_MINUTOS (D-01). Devolve o id do pedido novo.
    //Chamado só dentro de Venda::abrirCheckout().
    public static function criar($usuario, $frete){
        $sql =
            'INSERT INTO venda
                (usuario_id, valor_frete, destinatario, cep, endereco, numero,
                 complemento, cidade, uf, reserva_expira_em)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW() + INTERVAL ? MINUTE)';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([
            $usuario['id'],
            $frete['valor'],
            $usuario['nome'],
            $usuario['cep'],
            $usuario['endereco'],
            $usuario['numero'],
            $usuario['complemento'],
            $usuario['cidade'],
            $usuario['uf'],
            RESERVA_MINUTOS,
        ]);

        //O id que o AUTO_INCREMENT acabou de criar
        return conexao()->lastInsertId();
    }


    //O pedido pendente do cliente, TRAVADO até o fim da transação, ou null.
    //Chamado só dentro de Venda::confirmar().
    public static function travarPendente($usuario_id){
        $sql =
            'SELECT
                id,
                valor_frete
            FROM venda
            WHERE usuario_id = ?
            AND situacao = \'aguardando_pagamento\'
            AND reserva_expira_em > NOW()
            FOR UPDATE';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$usuario_id]);

        $linha = $consulta->fetch();
        if ($linha === false) {
            return null;
        }

        return $linha;
    }


    //Chamado só dentro de Venda::confirmar().
    public static function marcarPago($venda_id){
        $sql = 'UPDATE venda SET situacao = \'pago\' WHERE id = ?';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$venda_id]);
    }
}
