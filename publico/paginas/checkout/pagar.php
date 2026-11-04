<?php

//Recebe os botões de simulação da tela do pedido (D-46). Só ação, sem HTML; só por
//POST (D-44). O botão clicado é o único cujo name/value chega: 'resultado'.

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar('/checkout');
}

$usuario_id = $_SESSION['usuario_id'];
$metodo     = $_POST['metodo'] ?? '';
$parcelas   = $_POST['parcelas'] ?? 1;

//Lido antes, para o número do pedido no aviso
$venda = Venda::pendente($usuario_id);
//Sem pendente: já foi pago (segundo clique), ou venceu
if ($venda === null) {
    avisar('Este pedido não está mais aguardando pagamento.');
    redirecionar('/sacola');
}

if (($_POST['resultado'] ?? '') === 'aprovado') {
    $erros = Venda::confirmar($usuario_id, $metodo, $parcelas);

    if (count($erros) === 0) {
        //Vai para Meus pedidos, onde o pedido pago aparece no topo da lista
        avisar('Pedido nº ' . $venda['id'] . ' confirmado.');
        redirecionar('/pedidos');
    }
} else {
    $erros = Pagamento::recusar($usuario_id, $metodo, $parcelas);

    if (count($erros) === 0) {
        avisar('Pagamento recusado. Tente outra forma.');
        redirecionar('/checkout');
    }
}

avisar(implode(' ', $erros));
redirecionar('/checkout');
