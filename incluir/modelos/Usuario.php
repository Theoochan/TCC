<?php

class Usuario{


    public static function autenticar($email, $senha){

        $sql ='SELECT
                id,
                nome,
                email,
                senha,
                papel,
                situacao
            FROM usuario
            WHERE email = ?';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$email]);

        $usuario = $consulta->fetch();
        if ($usuario === false) {
            return null;
        }

        if ($usuario['situacao'] !== 'ativo') {
            return null;
        }

         if (password_verify($senha, $usuario['senha']) === false) {
            return null;
         }

         return $usuario;
    }


    //Os dados da conta. O checkout copia nome e endereço para a venda;
    //Minha conta mostra todos (D-51).
    public static function buscar($id){
        $sql =
            'SELECT
                id,
                nome,
                cpf,
                telefone,
                email,
                cep,
                endereco,
                numero,
                complemento,
                cidade,
                uf
            FROM usuario
            WHERE id = ?';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$id]);

        $linha = $consulta->fetch();
        if ($linha === false) {
            return null;
        }

        return $linha;
    }


    //Cria a conta de um comprador. Devolve a lista de erros encontrados;
    //lista vazia significa que a conta foi criada (D-43).
    public static function cadastrar($dados){
        $validacao = Usuario::validarCadastro($dados);

        if (count($validacao['erros']) > 0) {
            return $validacao['erros'];
        }

        $limpos = $validacao['dados'];

        //papel e situacao ficam com o padrão do banco: 'comprador' e 'ativo'.
        //Nenhum campo do formulário consegue definir o papel.
        $sql =
            'INSERT INTO usuario
                (nome, cpf, telefone, email, senha,
                 cep, endereco, numero, complemento, cidade, uf,
                 consentimento_em, versao_termos)
            VALUES
                (?, ?, ?, ?, ?,
                 ?, ?, ?, ?, ?, ?,
                 NOW(), ?)';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([
            $limpos['nome'],
            $limpos['cpf'],
            $limpos['telefone'],
            $limpos['email'],
            password_hash($limpos['senha'], PASSWORD_DEFAULT),
            $limpos['cep'],
            $limpos['endereco'],
            $limpos['numero'],
            $limpos['complemento'],
            $limpos['cidade'],
            $limpos['uf'],
            TERMOS_VERSAO,
        ]);

        return [];
    }


    //Altera nome, telefone e endereço da conta. CPF e e-mail não mudam. Pedidos já
    //fechados guardam o endereço antigo (D-22). Devolve a lista de erros (D-43, D-51).
    public static function alterar($id, $dados){
        $validacao = Usuario::validarDados($dados);

        if (count($validacao['erros']) > 0) {
            return $validacao['erros'];
        }

        $limpos = $validacao['dados'];

        $sql =
            'UPDATE usuario SET
                nome = ?, telefone = ?, cep = ?, endereco = ?,
                numero = ?, complemento = ?, cidade = ?, uf = ?
            WHERE id = ?';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([
            $limpos['nome'], $limpos['telefone'], $limpos['cep'], $limpos['endereco'],
            $limpos['numero'], $limpos['complemento'], $limpos['cidade'], $limpos['uf'],
            $id,
        ]);

        return [];
    }


    //Confere e limpa os campos que o cliente preenche no cadastro e pode alterar
    //depois em Minha conta: nome, telefone e endereço (D-51). erros vazio == tudo certo
    public static function validarDados($dados){
        $erros = [];

        $limpos = [
            'nome'        => trim($dados['nome'] ?? ''),
            'telefone'    => apenasDigitos($dados['telefone'] ?? ''),
            'cep'         => apenasDigitos($dados['cep'] ?? ''),
            'endereco'    => trim($dados['endereco'] ?? ''),
            'numero'      => trim($dados['numero'] ?? ''),
            'complemento' => trim($dados['complemento'] ?? ''),
            'cidade'      => trim($dados['cidade'] ?? ''),
            'uf'          => $dados['uf'] ?? '',
        ];

        $obrigatorios = [
            'nome'     => 'Informe o nome.',
            'endereco' => 'Informe o endereço.',
            'numero'   => 'Informe o número.',
            'cidade'   => 'Informe a cidade.',
        ];

        foreach ($obrigatorios as $campo => $mensagem) {
            if ($limpos[$campo] === '') {
                $erros[] = $mensagem;
            }
        }

        if (strlen($limpos['telefone']) !== 10 && strlen($limpos['telefone']) !== 11) {
            $erros[] = 'Informe o telefone com DDD.';
        }

        //Só o formato. Se entregamos no CEP, quem responde é a sacola e o
        //fechamento do pedido, onde o CEP de fato importa (D-51)
        if (strlen($limpos['cep']) !== 8) {
            $erros[] = 'O CEP precisa ter 8 dígitos.';
        }

        if (! in_array($limpos['uf'], listaUfs(), true)) {
            $erros[] = 'Escolha o estado.';
        }

        //Complemento vazio é gravado como NULL: a coluna aceita, e "não há" é NULL
        if ($limpos['complemento'] === '') {
            $limpos['complemento'] = null;
        }

        return [
            'erros' => $erros,
            'dados' => $limpos,
        ];
    }


    //Confere e limpa o formulário de cadastro: os campos que Minha conta também
    //altera, pelo validarDados(), e mais CPF, e-mail, senha e termos. erros vazio == tudo certo
    public static function validarCadastro($dados){
        $validacao = Usuario::validarDados($dados);
        $erros     = $validacao['erros'];
        $limpos    = $validacao['dados'];

        $limpos['cpf']   = apenasDigitos($dados['cpf'] ?? '');
        $limpos['email'] = trim($dados['email'] ?? '');
        //A senha não passa por trim: espaço pode ser intencional
        $limpos['senha'] = $dados['senha'] ?? '';

        $erroCpf = Usuario::validarCpf($limpos['cpf']);
        if ($erroCpf !== '') {
            $erros[] = $erroCpf;
        }

        $erroEmail = Usuario::validarEmail($limpos['email']);
        if ($erroEmail !== '') {
            $erros[] = $erroEmail;
        }

        //mb_strlen conta letras; strlen contaria bytes, e "ç" vale dois
        if (mb_strlen($limpos['senha']) < 8) {
            $erros[] = 'A senha precisa ter pelo menos 8 caracteres.';
        }

        if ($limpos['senha'] !== ($dados['confirmacao'] ?? '')) {
            $erros[] = 'A confirmação não confere com a senha.';
        }

        if (! isset($dados['termos'])) {
            $erros[] = 'É preciso aceitar os termos para criar a conta.';
        }

        return [
            'erros' => $erros,
            'dados' => $limpos,
        ];
    }


    //Devolve a mensagem de erro do CPF, ou texto vazio se ele for válido e
    //ainda não tiver conta. Recebe só dígitos: a limpeza acontece antes.
    public static function validarCpf($cpf){
        if (strlen($cpf) !== 11) {
            return 'O CPF precisa ter 11 dígitos.';
        }

        //Dígitos todos iguais passam na conta, mas não são CPF
        if ($cpf === str_repeat($cpf[0], 11)) {
            return 'CPF inválido.';
        }

        //Primeira volta confere o 10º dígito usando os 9 anteriores;
        //a segunda confere o 11º usando os 10 anteriores
        for ($tamanho = 9; $tamanho <= 10; $tamanho++) {
            $soma = 0;

            for ($i = 0; $i < $tamanho; $i++) {
                $soma = $soma + (int) $cpf[$i] * ($tamanho + 1 - $i);
            }

            $digito = ($soma * 10) % 11;
            if ($digito === 10) {
                $digito = 0;
            }

            if ($digito !== (int) $cpf[$tamanho]) {
                return 'CPF inválido.';
            }
        }

        $sql = 'SELECT id FROM usuario WHERE cpf = ?';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$cpf]);

        if ($consulta->fetch() !== false) {
            return 'Este CPF já está cadastrado.';
        }

        return '';
    }


    //Devolve a mensagem de erro do e-mail, ou texto vazio se ele for válido
    //e ainda não tiver conta.
    public static function validarEmail($email){
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return 'Informe um e-mail válido.';
        }

        $sql = 'SELECT id FROM usuario WHERE email = ?';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$email]);

        if ($consulta->fetch() !== false) {
            return 'Este e-mail já está cadastrado.';
        }

        return '';
    }
}