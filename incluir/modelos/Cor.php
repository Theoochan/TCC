<?php
class Cor{

    public static function listar(){

        $sql = 
            'SELECT 
                id,
                nome,
                hex,
                hex_secundario
            FROM cor
            ORDER BY nome';
        
        return conexao()->query($sql)->fetchAll();
    }

    //retorna estilo bicolor ou monocolor para a listagem de cores
    public static function amostra($cor)
{
    if ($cor['hex_secundario'] !== null) {
        return 'linear-gradient(135deg, '
             . $cor['hex'] . ' 50%, '
             . $cor['hex_secundario'] . ' 50%)';
    }

    return $cor['hex'];
}

    public static function buscar($id){
        $sql =
            'SELECT
                id,
                nome,
                hex,
                hex_secundario
            FROM cor
            WHERE id = ?';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$id]);

        $linha = $consulta->fetch();
        if ($linha === false) {
            return null;
        }

        return $linha;
    }


    //Cria a cor (sem 'id') ou altera (com 'id'). Devolve a lista de erros (D-43).
    //O segundo código só existe nas peças bicolores (D-33): vazio vira NULL.
    public static function salvar($dados){
        $id         = $dados['id'] ?? '';
        $nome       = trim($dados['nome'] ?? '');
        $hex        = strtolower(trim($dados['hex'] ?? ''));
        $secundario = strtolower(trim($dados['hex_secundario'] ?? ''));

        //A 2ª cor só vale com "Bicolor" marcado: o campo escondido também é enviado
        if (! isset($dados['bicolor'])) {
            $secundario = '';
        }

        $erros = Cor::validar($id, $nome, $hex, $secundario);
        if (count($erros) > 0) {
            return $erros;
        }

        if ($secundario === '') {
            $secundario = null;
        }

        if ($id === '') {
            $sql = 'INSERT INTO cor (nome, hex, hex_secundario) VALUES (?, ?, ?)';
            $valores = [$nome, $hex, $secundario];
        } else {
            $sql = 'UPDATE cor SET nome = ?, hex = ?, hex_secundario = ? WHERE id = ?';
            $valores = [$nome, $hex, $secundario, $id];
        }

        $consulta = conexao()->prepare($sql);
        $consulta->execute($valores);

        return [];
    }


    //Nome obrigatório e único; códigos no formato #rrggbb. Devolve a lista de erros.
    public static function validar($id, $nome, $hex, $secundario){
        $erros = [];

        if ($nome === '') {
            $erros[] = 'Informe o nome.';
        }

        if (! Cor::hexValido($hex)) {
            $erros[] = 'O código da cor deve ter o formato #0f1e3d.';
        }

        if ($secundario !== '' && ! Cor::hexValido($secundario)) {
            $erros[] = 'O segundo código deve ter o formato #0f1e3d, ou ficar vazio.';
        }

        $sql = 'SELECT COUNT(*) AS total FROM cor WHERE nome = ? AND id <> ?';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$nome, (int) $id]);

        if ((int) $consulta->fetch()['total'] > 0) {
            $erros[] = 'Já existe uma cor com este nome.';
        }

        return $erros;
    }


    //#rrggbb: sete caracteres, começando por # e seguidos de seis dígitos
    //hexadecimais (ctype_xdigit confere que são todos de 0-9 ou a-f).
    public static function hexValido($hex){
        return strlen($hex) === 7 && $hex[0] === '#' && ctype_xdigit(substr($hex, 1));
    }


    //Exclui a cor, só se nenhum produto sai nela. O banco recusaria (RESTRICT);
    //o modelo confere antes e explica (D-48). Devolve a lista de erros (D-43).
    public static function excluir($id){
        $sql = 'SELECT COUNT(*) AS total FROM produto_cor WHERE cor_id = ?';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$id]);

        if ((int) $consulta->fetch()['total'] > 0) {
            return ['Há produtos nesta cor. Ela não pode ser excluída.'];
        }

        $sql = 'DELETE FROM cor WHERE id = ?';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$id]);

        return [];
    }
}
