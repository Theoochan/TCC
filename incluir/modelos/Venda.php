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
    //numa transação. Devolve a lista de erros.
    public static function confirmar($usuario_id, $metodo, $parcelas){
        conexao()->beginTransaction();

        //Idempotência: só acha o pedido se ele AINDA estiver aguardando.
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


    //O cliente desiste do pedido que ainda não pagou (D-01, D-53): a reserva se solta
    //na hora, e as peças, que continuam na sacola, voltam a ficar disponíveis para os
    //outros clientes. Devolve a lista de erros (D-43).
    public static function desistir($usuario_id){
        conexao()->beginTransaction();

        //A mesma trava do pagamento: se o cliente aprova numa aba e cancela em outra,
        //uma espera a outra, e a segunda não acha mais o pedido aguardando
        $venda = Venda::travarPendente($usuario_id);
        if ($venda === null) {
            conexao()->rollBack();
            return ['Você não tem pedido aguardando pagamento.'];
        }

        Venda::cancelarPendente($usuario_id);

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
    //Expirados e cancelados pelo D-31 ficam de fora: foram tentativas, não compras.
    //O cancelado pelo administrador (D-18) aparece: foi compra, e tem o pagamento
    //estornado — é o que o EXISTS confere (D-49).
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
            AND v.situacao <> \'expirado\'
            AND (
                v.situacao <> \'cancelado\'
                OR EXISTS (
                    SELECT 1 FROM pagamento pg
                    WHERE pg.venda_id = v.id
                    AND pg.situacao = \'estornado\'
                )
            )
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
            'cancelado'            => 'Cancelado',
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


    //O resumo da tela do pedido: peças, subtotal dos itens, total com frete e em
    //quantas vezes ele pode ser pago (D-03). O total continua vindo do calcularTotal().
    public static function resumo($venda, $itens){
        $pecas    = 0;
        $subtotal = 0;

        foreach ($itens as $item) {
            $pecas    = $pecas + $item['qtde_vendida'];
            $subtotal = $subtotal + $item['subtotal'];
        }

        $total = Venda::calcularTotal($venda, $itens);

        return [
            'pecas'    => $pecas,
            'subtotal' => round($subtotal, 2),
            'total'    => $total,
            'parcelas' => Pagamento::parcelasPermitidas($total),
        ];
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


    //Cancela o pedido não pago do cliente. Chamado dentro de Venda::abrirCheckout(),
    //que troca o pedido anterior pelo novo (D-31), e de Venda::desistir() (D-53).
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
    //Chamado dentro de Venda::confirmar() e de Venda::desistir().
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


    // ── Painel: fila, expedição, cancelamento e devolução (E8) ──────

    //Regra 1 do D-17, complementada pelo D-49: as situações que contam como venda.
    //Devolvido fica de fora, porque o dinheiro voltou ao cliente. É um pedaço de
    //SQL, como o sqlReservado, para a regra existir num lugar só.
    //Uso: 'WHERE ve.situacao IN ' . Venda::sqlVendida()
    public static function sqlVendida(){
        return '(\'pago\', \'separado\', \'enviado\', \'entregue\')';
    }


    //A fila do painel: os pedidos vendidos, separados por etapa, cada um com os
    //seus itens. Duas consultas, nenhuma dentro do laço (D-37).
    public static function fila(){
        $pedidos = Venda::pedidosDaFila();
        $itens   = Venda::itensDaFila();

        $fila = ['pago' => [], 'separado' => [], 'enviado' => [], 'entregue' => []];

        foreach ($pedidos as $pedido) {
            $pedido['itens'] = $itens[$pedido['id']] ?? [];
            $fila[$pedido['situacao']][] = $pedido;
        }

        return $fila;
    }


    //Os pedidos da fila, do mais antigo ao mais recente, com cliente, endereço
    //congelado, total e peças. Chamado só dentro de Venda::fila().
    public static function pedidosDaFila(){
        $sql =
            'SELECT
                ve.id,
                ve.situacao,
                ve.created_at,
                ve.destinatario,
                ve.cep,
                ve.endereco,
                ve.numero,
                ve.complemento,
                ve.cidade,
                ve.uf,
                ve.codigo_rastreio,
                ve.data_envio,
                u.nome AS cliente,
                ve.valor_frete + SUM(vi.subtotal) AS total,
                SUM(vi.qtde_vendida) AS pecas
            FROM venda ve
            JOIN usuario u ON u.id = ve.usuario_id
            JOIN venda_item vi ON vi.venda_id = ve.id
            WHERE ve.situacao IN ' . Venda::sqlVendida() . '
            GROUP BY ve.id
            ORDER BY ve.created_at';

        return conexao()->query($sql)->fetchAll();
    }


    //Os itens de todos os pedidos da fila, numa consulta só, separados pelo número
    //do pedido: $itens[12] é a lista de itens do pedido 12.
    //Chamado só dentro de Venda::fila().
    public static function itensDaFila(){
        $sql =
            'SELECT
                vi.venda_id,
                vi.qtde_vendida,
                v.tamanho,
                p.nome,
                c.nome AS cor_nome
            FROM venda_item vi
            JOIN venda ve ON ve.id = vi.venda_id
            JOIN variante_produto v ON v.id = vi.variante_produto_id
            JOIN produto p ON p.id = v.produto_id
            JOIN cor c ON c.id = v.cor_id
            WHERE ve.situacao IN ' . Venda::sqlVendida() . '
            ORDER BY p.nome';

        $itens = [];
        foreach (conexao()->query($sql)->fetchAll() as $linha) {
            $itens[$linha['venda_id']][] = $linha;
        }

        return $itens;
    }


    //Quantos pedidos pagos esperam separação: o primeiro número do painel (D-50).
    public static function contarASeparar(){
        $sql = 'SELECT COUNT(*) AS total FROM venda WHERE situacao = \'pago\'';

        return (int) conexao()->query($sql)->fetch()['total'];
    }


    //A situação atual do pedido, ou texto vazio se ele não existe.
    public static function situacao($venda_id){
        $sql = 'SELECT situacao FROM venda WHERE id = ?';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$venda_id]);

        $linha = $consulta->fetch();
        if ($linha === false) {
            return '';
        }

        return $linha['situacao'];
    }


    //Expedição (D-12): pago → separado e enviado → entregue. A passagem para
    //enviado pede o rastreio: é o registrarEnvio(). Devolve a lista de erros (D-43).
    public static function avancarSituacao($venda_id){
        $proximas = ['pago' => 'separado', 'enviado' => 'entregue'];
        $atual    = Venda::situacao($venda_id);

        if (! isset($proximas[$atual])) {
            return ['Este pedido não avança por aqui.'];
        }

        //"AND situacao = ?": se um clique anterior já avançou, este não muda nada
        $sql = 'UPDATE venda SET situacao = ? WHERE id = ? AND situacao = ?';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$proximas[$atual], $venda_id, $atual]);

        return [];
    }


    //Separado → enviado, com o código de rastreio e a data de envio (RF013).
    //O banco também exige o rastreio (ck_venda_rastreio). Devolve a lista de erros.
    public static function registrarEnvio($venda_id, $rastreio){
        $rastreio = trim($rastreio);

        if ($rastreio === '' || strlen($rastreio) > 50) {
            return ['Informe o código de rastreio, com até 50 caracteres.'];
        }

        if (Venda::situacao($venda_id) !== 'separado') {
            return ['Só pedido separado pode ser enviado.'];
        }

        $sql =
            'UPDATE venda SET situacao = \'enviado\', codigo_rastreio = ?, data_envio = NOW()
            WHERE id = ?
            AND situacao = \'separado\'';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$rastreio, $venda_id]);

        return [];
    }


    //D-18: pedido pago ou separado vira cancelado, o pagamento vira estornado e as
    //peças, que nunca saíram da loja, voltam ao estoque (D-49). Tudo numa transação;
    //a trava impede que dois cliques reponham o estoque duas vezes.
    public static function cancelar($venda_id){
        conexao()->beginTransaction();

        $venda = Venda::travar($venda_id);
        if ($venda === null || ! in_array($venda['situacao'], ['pago', 'separado'], true)) {
            conexao()->rollBack();
            return ['Só pedido pago ou separado pode ser cancelado.'];
        }

        $itens = Venda::itens($venda_id);

        Venda::mudarSituacao($venda_id, 'cancelado');
        Pagamento::estornar($venda_id);
        EntradaEstoque::reporPedido($venda_id, $itens);

        conexao()->commit();
        return [];
    }


    //D-18: pedido enviado ou entregue vira devolvido, e o pagamento vira estornado.
    //O estoque NÃO volta sozinho: a peça pode não estar em condição de revenda, e a
    //reentrada é decisão do administrador, pela entrada de estoque (motivo devolução).
    public static function devolver($venda_id){
        conexao()->beginTransaction();

        $venda = Venda::travar($venda_id);
        if ($venda === null || ! in_array($venda['situacao'], ['enviado', 'entregue'], true)) {
            conexao()->rollBack();
            return ['Só pedido enviado ou entregue pode ser devolvido.'];
        }

        Venda::mudarSituacao($venda_id, 'devolvido');
        Pagamento::estornar($venda_id);

        conexao()->commit();
        return [];
    }


    //O pedido, TRAVADO até o fim da transação, ou null.
    //Chamado só dentro de Venda::cancelar() e Venda::devolver().
    public static function travar($venda_id){
        $sql = 'SELECT id, situacao FROM venda WHERE id = ? FOR UPDATE';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$venda_id]);

        $linha = $consulta->fetch();
        if ($linha === false) {
            return null;
        }

        return $linha;
    }


    //Chamado só dentro de Venda::cancelar() e Venda::devolver().
    public static function mudarSituacao($venda_id, $situacao){
        $sql = 'UPDATE venda SET situacao = ? WHERE id = ?';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$situacao, $venda_id]);
    }
}
