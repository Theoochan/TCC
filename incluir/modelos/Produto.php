<?php

class Produto{

    //A vitrine. Cada produto vem com a foto do card: a principal (ordem 1) da cor
    //que sqlCorDoCard() escolhe — o mesmo LEFT JOIN da sacola e dos pedidos.
    //Sem foto, arquivo e cor_id vêm NULL, e o urlImagem() usa a imagem de reserva.
    public static function listar($filtros = []){
        $sql =
            'SELECT
                p.id,
                p.nome,
                p.valor,
                i.arquivo,
                i.cor_id
            FROM produto p
            LEFT JOIN imagem_produto i
                ON i.produto_id = p.id
                AND i.cor_id = ' . Produto::sqlCorDoCard() . '
                AND i.ordem = 1';

        //O ? do sqlCorDoCard() vem antes do WHERE, então o valor dele vai primeiro
        $valores = [$filtros['cor'] ?? 0];

        //Só aparece na loja o produto com pelo menos uma variante ativa (D-48)
        $condicoes = ['p.id IN (SELECT produto_id FROM variante_produto WHERE situacao = \'ativo\')'];

        if (isset($filtros['categoria'])){
            $condicoes[] = 'p.categoria_id = ?';
            $valores[] = $filtros['categoria'];
        }

        //A cor também precisa ter variante ativa, não basta a combinação existir
        if (isset($filtros['cor'])){
            $condicoes[] = 'p.id IN (SELECT produto_id FROM variante_produto WHERE cor_id = ? AND situacao = \'ativo\')';
            $valores[] = $filtros['cor'];
        }

        if (isset($filtros['busca'])){
            $condicoes[] = '(p.nome LIKE ? OR p.descricao LIKE ? OR p.modelagem LIKE ?)';
            $termo = '%' . $filtros['busca'] . '%';
            $valores[] = $termo;
            $valores[] = $termo;
            $valores[] = $termo;
        }

        //Sempre há ao menos a condição da variante ativa
        $sql .= ' WHERE ' . implode(' AND ', $condicoes);

        $sql .= ' ORDER BY p.nome';

        $consulta = conexao()->prepare($sql);
        $consulta->execute($valores);

        return $consulta->fetchAll();
    }
    public static function buscar($id){
        $sql =
            'SELECT 
                p.id,
                p.categoria_id,
                p.nome,
                p.valor,
                p.descricao,
                p.modelagem,
                p.composicao,
                p.cuidados,
                p.envio_devolucao,
                c.nome as categoria_nome
            FROM produto p
            JOIN categoria as c on c.id = p.categoria_id
            WHERE p.id = ?';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$id]);
        
        $linha = $consulta->fetch();
        if ($linha === false) {
            return null;
        }

        return $linha;
        
    }

    //Cores disponíveis em um produto: só as que têm pelo menos uma variante ativa
    //(D-48). Lista vazia = o produto não está à venda, e a página responde 404.
    public static function coresDisponiveis($id){
        $sql =
            'SELECT
                c.id,
                c.nome,
                c.hex,
                c.hex_secundario
            FROM produto_cor pc
            JOIN cor c on c.id = pc.cor_id
            WHERE pc.produto_id = ?
            AND EXISTS (
                SELECT 1 FROM variante_produto v
                WHERE v.produto_id = pc.produto_id
                AND v.cor_id = pc.cor_id
                AND v.situacao = \'ativo\'
            )
            ORDER BY c.nome';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$id]);

        return $consulta->fetchAll();

    }


    //Qual cor representa o produto no card — a regra fica aqui, num lugar só (D-50).
    //Uma cor à venda (D-48), com o mesmo critério do coresDisponiveis(): a filtrada
    //primeiro, senão a primeira em ordem alfabética, que é a que a página do produto
    //abre. "c.id = ? DESC": a comparação vale 1 ou 0, e o DESC põe o 1 antes.
    //Tem um ?: o id da cor filtrada (ou 0) vem PRIMEIRO no execute().
    //Quem usa precisa chamar o produto de "p".
    public static function sqlCorDoCard(){
        return
            '(SELECT c.id
            FROM produto_cor pc
            JOIN cor c ON c.id = pc.cor_id
            WHERE pc.produto_id = p.id
            AND EXISTS (
                SELECT 1 FROM variante_produto v
                WHERE v.produto_id = pc.produto_id
                AND v.cor_id = pc.cor_id
                AND v.situacao = \'ativo\'
            )
            ORDER BY c.id = ? DESC, c.nome
            LIMIT 1)';
    }


    //Outros produtos da mesma categoria, para o fim da página do produto: até
    //quatro, sem o próprio produto (antecipado da fase 3 pelo D-50).
    public static function relacionados($produto){
        $relacionados = [];

        foreach (Produto::listar(['categoria' => $produto['categoria_id']]) as $item) {
            if ($item['id'] != $produto['id'] && count($relacionados) < 4) {
                $relacionados[] = $item;
            }
        }

        return $relacionados;
    }


    //Os valores aceitos pela coluna modelagem.
    public static function modelagens(){
        return ['regular', 'oversized', 'cropped'];
    }


    //Todos os produtos, para o painel — inclusive os que não estão à venda —, com
    //a categoria e quantas variantes ativas cada um tem.
    public static function listarAdmin(){
        //A miniatura segue a regra do card da loja (sqlCorDoCard, sem filtro: 0).
        //Produto sem variante ativa não tem cor à venda, e vem sem foto.
        $sql =
            'SELECT
                p.id,
                p.nome,
                p.valor,
                c.nome AS categoria_nome,
                (SELECT COUNT(*) FROM variante_produto v
                 WHERE v.produto_id = p.id AND v.situacao = \'ativo\') AS variantes_ativas,
                i.arquivo
            FROM produto p
            JOIN categoria c ON c.id = p.categoria_id
            LEFT JOIN imagem_produto i
                ON i.produto_id = p.id
                AND i.cor_id = ' . Produto::sqlCorDoCard() . '
                AND i.ordem = 1
            ORDER BY p.nome';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([0]);

        return $consulta->fetchAll();
    }


    //Confere e limpa o formulário do produto, sem gravar. Devolve 'erros' e 'dados',
    //no formato do Usuario::validarCadastro().
    public static function validar($dados){
        $erros = [];

        $limpos = [
            'nome'            => trim($dados['nome'] ?? ''),
            'categoria_id'    => $dados['categoria_id'] ?? '',
            'descricao'       => trim($dados['descricao'] ?? ''),
            'modelagem'       => $dados['modelagem'] ?? '',
            'valor'           => str_replace(',', '.', trim($dados['valor'] ?? '')),
            'composicao'      => trim($dados['composicao'] ?? ''),
            'cuidados'        => trim($dados['cuidados'] ?? ''),
            'envio_devolucao' => trim($dados['envio_devolucao'] ?? ''),
        ];

        if ($limpos['nome'] === '') {
            $erros[] = 'Informe o nome.';
        }

        if ($limpos['descricao'] === '') {
            $erros[] = 'Informe a descrição.';
        }

        if (Categoria::buscar($limpos['categoria_id']) === null) {
            $erros[] = 'Escolha a categoria.';
        }

        if (! is_numeric($limpos['valor']) || $limpos['valor'] < 0) {
            $erros[] = 'Informe um preço válido.';
        }

        if ($limpos['modelagem'] !== '' && ! in_array($limpos['modelagem'], Produto::modelagens(), true)) {
            $erros[] = 'Escolha uma modelagem da lista.';
        }

        //Campo opcional vazio é gravado como NULL
        foreach (['modelagem', 'composicao', 'cuidados', 'envio_devolucao'] as $campo) {
            if ($limpos[$campo] === '') {
                $limpos[$campo] = null;
            }
        }

        return ['erros' => $erros, 'dados' => $limpos];
    }


    //Cria o produto. Exceção ao D-43, registrada no D-48: devolve 'erros' e também
    //o 'id' do produto novo, para a página seguir direto para a edição.
    public static function incluir($dados){
        $validacao = Produto::validar($dados);
        if (count($validacao['erros']) > 0) {
            return ['erros' => $validacao['erros'], 'id' => null];
        }

        $limpos = $validacao['dados'];

        $sql =
            'INSERT INTO produto
                (nome, categoria_id, descricao, modelagem, valor,
                 composicao, cuidados, envio_devolucao)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([
            $limpos['nome'], $limpos['categoria_id'], $limpos['descricao'],
            $limpos['modelagem'], $limpos['valor'], $limpos['composicao'],
            $limpos['cuidados'], $limpos['envio_devolucao'],
        ]);

        return ['erros' => [], 'id' => conexao()->lastInsertId()];
    }


    //Altera o produto. Devolve a lista de erros (D-43).
    public static function alterar($id, $dados){
        $validacao = Produto::validar($dados);
        if (count($validacao['erros']) > 0) {
            return $validacao['erros'];
        }

        $limpos = $validacao['dados'];

        $sql =
            'UPDATE produto SET
                nome = ?, categoria_id = ?, descricao = ?, modelagem = ?, valor = ?,
                composicao = ?, cuidados = ?, envio_devolucao = ?
            WHERE id = ?';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([
            $limpos['nome'], $limpos['categoria_id'], $limpos['descricao'],
            $limpos['modelagem'], $limpos['valor'], $limpos['composicao'],
            $limpos['cuidados'], $limpos['envio_devolucao'], $id,
        ]);

        return [];
    }


    //Exclui o produto, só se ele não tiver variantes — o cadastrado por engano.
    //Com variantes (vendido ou não), a saída é inativá-las (D-48). As combinações
    //produto-cor saem junto, e com elas as fotos, por CASCADE; os arquivos das
    //fotos são apagados do disco depois do commit. Devolve a lista de erros (D-43).
    public static function excluir($id){
        if (count(VarianteProduto::doProduto($id)) > 0) {
            return ['Este produto tem variantes. Inative-as para tirá-lo da loja.'];
        }

        $fotos = ProdutoCor::galeria($id);

        conexao()->beginTransaction();

        $sql = 'DELETE FROM produto_cor WHERE produto_id = ?';
        $consulta = conexao()->prepare($sql);
        $consulta->execute([$id]);

        $sql = 'DELETE FROM produto WHERE id = ?';
        $consulta = conexao()->prepare($sql);
        $consulta->execute([$id]);

        conexao()->commit();

        foreach ($fotos as $foto) {
            ImagemProduto::apagarArquivo($foto['arquivo']);
        }

        return [];
    }
}