<?php

class ImagemProduto{

    //Recebe a foto de um produto numa cor, com as barreiras do D-40.
    //Devolve a lista de erros (D-43).
    public static function enviar($produto_id, $cor_id, $arquivo){
        if (! ProdutoCor::existe($produto_id, $cor_id)) {
            return ['Escolha uma cor do produto.'];
        }

        $erro = ImagemProduto::validarArquivo($arquivo);
        if ($erro !== '') {
            return [$erro];
        }

        $nome = ImagemProduto::gravarArquivo($arquivo['tmp_name'], $produto_id, $cor_id);
        if ($nome === '') {
            return ['Não foi possível ler a imagem.'];
        }

        ImagemProduto::incluir($produto_id, $cor_id, $nome);

        return [];
    }


    //Confere o arquivo enviado: chegou inteiro, cabe no limite, tem extensão de
    //imagem e — o que importa — o CONTEÚDO é mesmo JPG ou PNG. A extensão o
    //usuário escolhe; o conteúdo, mime_content_type lê dos primeiros bytes.
    //Devolve a mensagem de erro, ou texto vazio.
    public static function validarArquivo($arquivo){
        $erro = $arquivo['error'] ?? UPLOAD_ERR_NO_FILE;

        if ($erro === UPLOAD_ERR_NO_FILE) {
            return 'Escolha uma foto.';
        }

        if ($erro === UPLOAD_ERR_INI_SIZE || $arquivo['size'] > IMAGEM_MAX_MB * 1024 * 1024) {
            return 'A foto pode ter até ' . IMAGEM_MAX_MB . ' MB.';
        }

        if ($erro !== UPLOAD_ERR_OK) {
            return 'Não foi possível receber a foto.';
        }

        $extensao = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
        if (! in_array($extensao, ['jpg', 'jpeg', 'png'], true)) {
            return 'Envie uma foto JPG ou PNG.';
        }

        if (! in_array(mime_content_type($arquivo['tmp_name']), ['image/jpeg', 'image/png'], true)) {
            return 'O arquivo não é uma imagem JPG ou PNG.';
        }

        return '';
    }


    //Re-codifica a imagem com o GD e grava em uploads/ com nome gerado (D-40).
    //Re-codificar desenha uma imagem nova a partir dos pixels: o que estivesse
    //escondido no arquivo original não sobrevive. Devolve o nome, ou '' se falhar.
    public static function gravarArquivo($caminho, $produto_id, $cor_id){
        if (mime_content_type($caminho) === 'image/png') {
            $imagem = imagecreatefrompng($caminho);
        } else {
            $imagem = imagecreatefromjpeg($caminho);
        }

        if ($imagem === false) {
            return '';
        }

        if (imagesx($imagem) > IMAGEM_LARGURA_MAX) {
            $imagem = imagescale($imagem, IMAGEM_LARGURA_MAX);
        }

        $nome = $produto_id . '-' . $cor_id . '-' . bin2hex(random_bytes(6)) . '.jpg';
        imagejpeg($imagem, ImagemProduto::pasta() . $nome, 85);

        return $nome;
    }


    //A foto nova vai para o fim da galeria daquela cor.
    //Chamado só dentro de ImagemProduto::enviar().
    public static function incluir($produto_id, $cor_id, $nome){
        $sql = 'SELECT COALESCE(MAX(ordem), 0) + 1 AS proxima FROM imagem_produto WHERE produto_id = ? AND cor_id = ?';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$produto_id, $cor_id]);
        $ordem = $consulta->fetch()['proxima'];

        $sql = 'INSERT INTO imagem_produto (produto_id, cor_id, ordem, arquivo) VALUES (?, ?, ?, ?)';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$produto_id, $cor_id, $ordem, $nome]);
    }


    //Exclui a foto: a linha do banco e o arquivo do disco. Devolve os erros (D-43).
    public static function excluir($produto_id, $cor_id, $ordem){
        $sql = 'SELECT arquivo FROM imagem_produto WHERE produto_id = ? AND cor_id = ? AND ordem = ?';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$produto_id, $cor_id, $ordem]);

        $foto = $consulta->fetch();
        if ($foto === false) {
            return ['Foto não encontrada.'];
        }

        $sql = 'DELETE FROM imagem_produto WHERE produto_id = ? AND cor_id = ? AND ordem = ?';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$produto_id, $cor_id, $ordem]);

        ImagemProduto::apagarArquivo($foto['arquivo']);

        return [];
    }


    //Apaga o arquivo do disco, se ele estiver lá. basename() impede que um nome
    //como "../config.php" saia da pasta de uploads.
    public static function apagarArquivo($nome){
        $caminho = ImagemProduto::pasta() . basename($nome);

        if (is_file($caminho)) {
            unlink($caminho);
        }
    }


    //Onde as fotos ficam: publico/uploads/, servidas direto pelo servidor web (D-40).
    public static function pasta(){
        return __DIR__ . '/../../publico/uploads/';
    }
}
