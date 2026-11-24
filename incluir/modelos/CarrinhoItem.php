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

        $variante = VarianteProduto::buscar($variante_id, $usuario_id);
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
                ' . VarianteProduto::sqlReservado() . ' AS reservado,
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

        //O primeiro ? é o do sqlReservado (as reservas dele não contam); o segundo, o WHERE
        $consulta = conexao()->prepare($sql);
        $consulta->execute([$usuario_id, $usuario_id]);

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


    //O resumo da sacola: peças, subtotal, frete pelo CEP do cadastro — o mesmo cálculo
    //do fechamento (D-04) —, total e em quantas vezes ele pode ser pago (D-03).
    //Fora da área de entrega, frete vem null e o total é só o dos itens (D-50).
    public static function resumo($usuario_id, $itens){
        $usuario  = Usuario::buscar($usuario_id);
        $frete    = FaixaFrete::calcularPara($usuario['cep']);
        $subtotal = round(CarrinhoItem::total($itens), 2);

        $pecas = 0;
        foreach ($itens as $item) {
            $pecas = $pecas + $item['qtde'];
        }

        //round: soma de decimais deixa resto (239.70000000000002), e as parcelas
        //dependem do total exato
        $total = $subtotal;
        if ($frete !== null) {
            $total = round($subtotal + $frete['valor'], 2);
        }

        return [
            'pecas'    => $pecas,
            'subtotal' => $subtotal,
            'frete'    => $frete,
            'total'    => $total,
            'parcelas' => Pagamento::parcelasPermitidas($total),
        ];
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

        $variante = VarianteProduto::buscar($variante_id, $usuario_id);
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


    //Lê a sacola TRAVANDO as variantes até o fim da transação (regra 10): outro
    //cliente que tente fechar pedido com a mesma peça espera aqui.
    //Chamado só dentro de Venda::abrirCheckout().
    public static function travar($usuario_id){
        $sql =
            'SELECT
                ci.variante_produto_id,
                ci.qtde,
                v.tamanho,
                v.qtd_estoque,
                v.situacao,
                p.nome,
                p.valor
            FROM carrinho_item ci
            JOIN variante_produto v ON v.id = ci.variante_produto_id
            JOIN produto p ON p.id = v.produto_id
            WHERE ci.usuario_id = ?
            FOR UPDATE';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$usuario_id]);

        return $consulta->fetchAll();
    }


    //Acrescenta a cada item da sacola as unidades reservadas por outros clientes.
    //Fica numa consulta SEPARADA e DEPOIS de travar(): as leituras comuns de uma
    //transação usam uma "foto" do banco tirada na primeira delas, e a foto precisa
    //ser de depois da trava, para ver a reserva de quem fechou pedido antes.
    //Chamado só dentro de Venda::abrirCheckout().
    public static function anexarReservas($usuario_id, $itens){
        $sql =
            'SELECT
                v.id,
                ' . VarianteProduto::sqlReservado() . ' AS reservado
            FROM carrinho_item ci
            JOIN variante_produto v ON v.id = ci.variante_produto_id
            WHERE ci.usuario_id = ?';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$usuario_id, $usuario_id]);

        $reservado = [];
        foreach ($consulta->fetchAll() as $linha) {
            $reservado[$linha['id']] = $linha['reservado'];
        }

        foreach ($itens as $i => $item) {
            $itens[$i]['reservado'] = $reservado[$item['variante_produto_id']];
        }

        return $itens;
    }


    //O que impede fechar o pedido. Um item com problema bloqueia o pedido inteiro.
    //Devolve a lista de erros; vazia = pode fechar.
    public static function validarFechamento($itens){
        if (count($itens) === 0) {
            return ['Sua sacola está vazia.'];
        }

        $erros = [];

        foreach ($itens as $item) {
            $nome = $item['nome'] . ' (' . $item['tamanho'] . ')';
            $disponivel = VarianteProduto::quantidadeDisponivel($item);

            if ($item['situacao'] !== 'ativo') {
                $erros[] = $nome . ' saiu de linha.';
            } elseif ((int) $item['qtde'] > $disponivel) {
                $erros[] = $nome . ': só há ' . $disponivel . ' disponível(is).';
            }
        }

        return $erros;
    }


    //Tira da sacola o que foi comprado: para cada item do pedido, a sacola perde a
    //quantidade comprada; chegando a zero, a linha sai. O que foi acrescentado
    //depois de fechar o pedido fica.
    //Primeiro o DELETE, depois o UPDATE: a tabela exige qtde > 0, então subtrair
    //antes deixaria uma linha com zero, que o banco recusa.
    //Chamado só dentro de Venda::confirmar().
    public static function descontarComprados($usuario_id, $itens){
        $apagar = conexao()->prepare(
            'DELETE FROM carrinho_item
            WHERE usuario_id = ? AND variante_produto_id = ? AND qtde <= ?');

        $subtrair = conexao()->prepare(
            'UPDATE carrinho_item SET qtde = qtde - ?
            WHERE usuario_id = ? AND variante_produto_id = ?');

        foreach ($itens as $item) {
            $apagar->execute([$usuario_id, $item['variante_produto_id'], $item['qtde_vendida']]);
            $subtrair->execute([$item['qtde_vendida'], $usuario_id, $item['variante_produto_id']]);
        }
    }
}
