<?php

class Categoria{

    //todas as categorias em ordem alfabética
    public static function listar(){
        $sql =
            'SELECT id, nome, descricao
            FROM categoria 
            ORDER BY nome';

        return conexao()->query($sql)->fetchAll();
    }
    //busca uma categoria pelo id
    public static function buscar($id){
        $sql =
            'SELECT id, nome, descricao
            FROM categoria 
            WHERE id = ?';
        $consulta = conexao()->prepare($sql);
        $consulta->execute([$id]);

        $busca = $consulta->fetch();

        if($busca === false){
            return null;
        }
        return $busca;
    }

    //Cria a categoria (sem 'id') ou altera (com 'id'). Devolve a lista de erros (D-43).
    public static function salvar($dados){
        $id        = $dados['id'] ?? '';
        $nome      = trim($dados['nome'] ?? '');
        $descricao = trim($dados['descricao'] ?? '');

        $erros = Categoria::validar($id, $nome);
        if (count($erros) > 0) {
            return $erros;
        }

        if ($descricao === '') {
            $descricao = null;
        }

        if ($id === '') {
            $sql = 'INSERT INTO categoria (nome, descricao) VALUES (?, ?)';
            $valores = [$nome, $descricao];
        } else {
            $sql = 'UPDATE categoria SET nome = ?, descricao = ? WHERE id = ?';
            $valores = [$nome, $descricao, $id];
        }

        $consulta = conexao()->prepare($sql);
        $consulta->execute($valores);

        return [];
    }


    //Nome obrigatório e único — sem contar a própria categoria, quando é alteração.
    public static function validar($id, $nome){
        if ($nome === '') {
            return ['Informe o nome.'];
        }

        $sql = 'SELECT COUNT(*) AS total FROM categoria WHERE nome = ? AND id <> ?';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$nome, (int) $id]);

        if ((int) $consulta->fetch()['total'] > 0) {
            return ['Já existe uma categoria com este nome.'];
        }

        return [];
    }


    //Exclui a categoria, só se nenhum produto a usa. O banco recusaria (RESTRICT);
    //o modelo confere antes e explica (D-48). Devolve a lista de erros (D-43).
    public static function excluir($id){
        $sql = 'SELECT COUNT(*) AS total FROM produto WHERE categoria_id = ?';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$id]);

        if ((int) $consulta->fetch()['total'] > 0) {
            return ['Há produtos nesta categoria. Mude a categoria deles antes de excluí-la.'];
        }

        $sql = 'DELETE FROM categoria WHERE id = ?';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$id]);

        return [];
    }
}
