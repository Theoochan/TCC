# Decisões

Destino de tudo que sai de [PENDENCIAS.md](PENDENCIAS.md). Este arquivo **só cresce**.

Serve a dois propósitos: manter a coerência do sistema ao longo do desenvolvimento,
e ser a fonte do capítulo de justificativas do TCC — banca não pergunta "o que você
fez", pergunta "por que assim e não de outro jeito".

Formato de cada entrada:

```
## D-nn — Título da decisão
**Pendência:** RQ-01 · **Data:** aaaa-mm-dd

**Contexto:** o que estava em aberto e por quê.
**Decisão:** o que foi decidido, em uma frase afirmativa.
**Alternativas descartadas:** o que mais estava na mesa e por que não.
**Consequências:** o que isso obriga, permite ou impede daqui em diante.
```

O campo **Alternativas descartadas** é o mais importante para a defesa: mostra que
houve escolha, não desconhecimento.

---

## D-01 — Estoque é reservado no início do checkout, não no carrinho
**Pendência:** RQ-04 · **Data:** 2026-08-17

**Contexto:** `variante_produto.qtdEstoque` existia no modelo sem nenhuma regra que o
governasse. Não havia definição de quando a peça deixa de estar disponível para outros
clientes, nem de quando a quantidade é efetivamente decrementada.

**Decisão:** ao iniciar o checkout, a quantidade dos itens é **reservada** por uma
janela de tempo determinada. A **baixa definitiva** no estoque ocorre na confirmação do
pagamento. O fim da janela sem confirmação, ou o cancelamento explícito, **libera** a
reserva. Adicionar item ao carrinho **não** reserva nada.

**Alternativas descartadas:**

- *Reservar ao adicionar ao carrinho.* Todo carrinho abandonado travaria peça. Num drop
  de 24 peças, uma dezena de curiosos com carrinho aberto esgotaria o estoque sem
  nenhuma venda ter ocorrido.
- *Baixar só na confirmação, sem reserva alguma.* Dois clientes podem pagar a última
  peça ao mesmo tempo, e um dos dois precisa ser estornado depois — pior experiência e
  trabalho manual.

**Consequências:**

- A disponibilidade exibida ao cliente passa a ser `qtdEstoque − reservado`, não
  `qtdEstoque` puro.
- Exige um processo agendado que varre reservas vencidas e as libera.
- A janela de reserva é o **mesmo** valor da validade da cobrança PIX (ver D-02): um
  número governa os dois, para que não possam divergir.
- `venda.status` passa a ter estados explícitos (ver D-02).

---

## D-02 — Pagamento é entidade própria, com confirmação assíncrona e N tentativas por venda
**Pendência:** RQ-05, MD-04 · **Data:** 2026-08-17

**Contexto:** o RF004 tratava "o cliente foi direcionado à tela de pagamento" como o fim
do fluxo, e `venda` carregava `formaRecebimento` e `qtdeParcelas` diretamente. PIX é
assíncrono — o cliente pode fechar a aba — e cartão pode ser recusado ou entrar em
análise. Não havia estado intermediário nem registro de tentativas.

**Decisão:** o pedido só avança **após confirmação** do pagamento pelo provedor.
`pagamento` é entidade própria e uma `venda` tem **N** pagamentos, um por tentativa.
`metodo` e `qtdeParcelas` pertencem ao pagamento, não à venda.

Máquina de estados da venda (atualizada por D-09 e D-12):

```
aguardando_pagamento → pago → separado → enviado → entregue
          │                                 │
          ├─ expirado                       └─ devolvido
          └─ cancelado
```

A venda nasce em `aguardando_pagamento`, no início do checkout — não existe estado
`carrinho`, pois o carrinho é entidade separada (D-09). As transições a partir de `pago`
são ações do administrador (D-12).

Máquina de estados do pagamento:

```
iniciado → aguardando → aprovado
                ├─ recusado
                ├─ expirado
                └─ estornado
```

**Alternativas descartadas:**

- *Um pagamento por venda, sobrescrito a cada tentativa.* A segunda tentativa apagaria o
  registro da primeira, perdendo a informação de que houve recusa — e "quantas vendas
  falham no cartão e convertem em PIX" é justamente o que um relatório quer saber.
- *Tratar "clicou em pagar" como pago.* Simples e errado: liberaria pedido não pago.

**Consequências:**

- `pagamento.dataConfirmacao` é a origem de dados do Relatório de Pagamentos Recebidos
  (seção 3.2.4), que antes não tinha de onde sair.
- A confirmação precisa ser **idempotente**: o provedor reenvia a mesma notificação
  várias vezes. Resolvido com unicidade em `pagamento.idExterno`.
- Saem de `venda`: `formaRecebimento` e `qtdeParcelas`.
- Consultar "como este pedido foi pago" passa a exigir join com a tentativa aprovada.

---

## D-03 — Parcelamento é atributo do pagamento, exclusivo do crédito, sem juros
**Pendência:** RQ-05, TP-04 · **Data:** 2026-08-17

**Contexto:** a regra dizia apenas "pagamento à vista ou a prazo (crédito)", sem definir
limites, juros, ou onde a informação mora. `qtdeParcelas` estava em `venda` como
`VARCHAR(45)`.

**Decisão:** **não existe tabela de parcelas.** O parcelamento é uma única coluna,
`pagamento.qtdeParcelas TINYINT`, permitida **apenas** quando `metodo = credito`; PIX e
débito são sempre `1`. **Sem juros** — a Wonner absorve a taxa e o valor cobrado é igual
ao valor do pedido. Limite:

```
maxParcelas = min(6, floor(valorTotal / 50))    -- mínimo 1
```

O sistema **não registra, não acompanha e não consulta** as parcelas individuais. O valor
por parcela é calculado para exibição (`valor / qtdeParcelas`) e nunca persistido.
`qtdeParcelas` tem três usos, todos de leitura: informar o provedor no momento da
cobrança, exibir no pedido, e analisar o comportamento de pagamento.

**Alternativas descartadas:**

- *Tabela `parcela` com cronograma de cobranças.* Erro conceitual: quem parcela é o
  emissor do cartão, não a loja. A Wonner recebe o valor de uma vez do adquirente. Uma
  tabela de parcelas a receber do cliente descreveria uma cobrança que o sistema não faz
  — `dataPagamento` nunca seria preenchido e `status` nunca sairia de "pendente".
- *Parcelamento com juros repassados.* Exigiria guardar valor do pedido e valor cobrado
  separadamente, além de matemática financeira sem contribuição para o trabalho.

**Consequências:**

- Do ponto de vista da Wonner, venda parcelada é venda à vista com taxa maior.
- O número de opções no seletor de parcelas é derivado do total, não fixo.
- Validação: `metodo != 'credito' AND qtdeParcelas > 1` é estado inválido.

---

## D-04 — Frete calculado por faixa de CEP, em tabela própria
**Pendência:** RQ-06 · **Data:** 2026-08-17

**Contexto:** a regra dizia "a entrega é realizada pela empresa Correios, a qual a taxa
está inclusa no frete calculado", mas nenhum RF descrevia o cálculo e o produto não tem
peso nem dimensões — sem os quais nenhuma transportadora calcula nada.

**Decisão:** o frete é obtido de uma tabela de faixas de CEP (faixa → valor → prazo),
mantida pelo administrador. A transportadora passa a ser detalhe operacional, não regra
de sistema.

**Alternativas descartadas:**

- *Integração com a API dos Correios.* Exigiria peso e dimensões em todo produto, e
  colocaria uma segunda dependência externa instável no caminho crítico da compra —
  ainda mais custosa por já haver uma integração de pagamento no escopo.
- *Frete fixo único.* Simples demais para ser realista: não distingue entregar em
  Umuarama de entregar no Amazonas.

**Consequências:**

- `produto` não precisa de peso nem dimensões.
- Nova tabela de faixas + tela de manutenção no painel administrativo.
- O valor do frete é congelado em `venda.valorFrete` no fechamento (a tabela pode mudar
  depois sem alterar pedidos passados).
- A RN sobre Correios é reescrita.

---

## D-05 — "Drop" é marketing, não entidade
**Pendência:** RQ-12 · **Data:** 2026-08-17

**Contexto:** toda a homepage do design é construída em volta de "Drop 03", com número
de edição, contagem regressiva e "edição limitada" — e o documento de requisitos não
menciona drop uma única vez.

**Decisão:** drop **não** vira entidade. O número do drop, o contador e os textos de
edição limitada são conteúdo configurável da vitrine, sem vínculo com o catálogo.

**Alternativas descartadas:**

- *Drop como coleção com data de início e fim.* Daria dimensão temporal ao catálogo
  (produto pertence a um drop, drop abre e fecha), o que é fiel ao design mas acrescenta
  entidade, regras de visibilidade por data e uma nova tela administrativa — sem
  sustentar nenhum requisito existente.

**Consequências:**

- O catálogo é atemporal: produto está ativo ou inativo, sem janela de venda.
- Se o negócio realmente operar por drops, isso volta como evolução.

---

## D-06 — Gateway atrás de uma porta, entregue em duas fases
**Pendência:** RQ-05 · **Data:** 2026-08-17 · **Revogada por:** D-46

**Contexto:** era preciso decidir entre integrar um gateway real em sandbox ou simular o
pagamento, sabendo que o objetivo é primeiro garantir os demais requisitos e só depois
fechar o pagamento de ponta a ponta, com teste ao vivo e sistema hospedado.

**Decisão:** o domínio conversa apenas com uma interface `GatewayPagamento`. Duas
implementações: `GatewayFake` (fase 1) e o provedor real (fase 2), intercambiáveis por
configuração. **O fake é assíncrono** — cria o pagamento em `aguardando` e a confirmação
chega por uma ação separada, exatamente como o webhook fará.

**Alternativas descartadas:**

- *Só o gateway real, desde o início.* Bloquearia todos os outros requisitos atrás de
  uma integração externa, e exigiria túnel HTTP público durante todo o desenvolvimento.
- *Só o simulado, para sempre.* Perderia o único problema técnico genuíno de um
  e-commerce (confirmação assíncrona idempotente), que é bom material de implementação.
- *Fake síncrono ("clicou → pago") na fase 1.* É a alternativa mais tentadora e a mais
  custosa: o sistema inteiro passaria a assumir pagamento instantâneo, e a fase 2
  exigiria refazer a máquina de estados, a reserva de estoque e as notificações. O fake
  precisa ser assíncrono desde o primeiro dia justamente para que a fase 2 seja uma
  troca de classe.

**Consequências:**

- O fake permanece em uso nos testes automatizados e na apresentação, para que a
  demonstração nunca dependa de rede.
- A idempotência da confirmação é implementada na fase 1, não adaptada na fase 2.
- Hospedagem entra junto com a fase 2, pois o webhook exige URL pública com HTTPS.

---

## D-07 — Fronteira de escopo confirmada
**Pendência:** RQ-17 · **Data:** 2026-08-17

**Contexto:** era preciso declarar explicitamente quais recursos usuais de e-commerce
ficam fora, para que a ausência de cada um seja escolha registrada e não omissão. Quatro
dos recursos avaliados apareciam nas telas desenhadas, o que torna o corte também uma
edição de design (ver D-08).

**Decisão:** ficam fora avaliações/comentários, cupom de desconto, favoritos, múltiplos
endereços por cliente, rastreio automático por API, recuperação de carrinho abandonado,
multi-vendedor, internacionalização e emissão de NF-e (ver tabela ao final).

**Mantido, contra a proposta inicial:** **produtos relacionados**, na forma de "produtos
da mesma categoria" — uma consulta por categoria, sem mecanismo de recomendação. O design
já reserva espaço para a seção em duas telas e a categoria vai existir de todo modo.

**Consequências:**

- Sem integração com a transportadora, a venda tem um campo de código de rastreio
  preenchido manualmente pelo administrador. A automação não foi cortada: foi **adiada
  para a fase 3** (D-10), e enquanto não existir, todo o acompanhamento de entrega é
  manual.
- Cortar múltiplos endereços **não** dispensa congelar o endereço de entrega no pedido
  (pendência MD-03), que é problema distinto.
- Cortar recuperação de carrinho abandonado **não** afeta a persistência do carrinho
  (ver D-09), que é requisito.

---

## D-08 — O design é alinhado ao documento, não o contrário
**Pendência:** RQ-18 · **Data:** 2026-08-17

**Contexto:** a varredura de `PDP.dc.html` e `Checkout.dc.html` encontrou quatorze
recursos presentes nas telas e ausentes do documento de requisitos. O design foi
produzido sem considerar o documento.

**Decisão:** onde design e requisitos divergem, **o documento prevalece** e o design é
corrigido. Exceções são apenas os achados que revelaram lacuna real do documento, listados
abaixo como incorporados.

**Incorporados ao documento** (o design estava certo, faltava requisito):

| Achado | Onde entra |
|---|---|
| Telefone do cliente | atributo de Usuário — o entregador precisa |
| SKU da variante | atributo de Variante Produto — código legível no admin e nos relatórios |
| Galeria de imagens | várias imagens por variante, ordenadas (fecha MD-02) — **revisto por D-33: a imagem passa a pertencer ao produto, qualificada pela cor** |
| Composição, cuidados, envio & devolução | campos de texto do Produto |
| Janela de reserva de 15 minutos | o design já exibia o cronômetro; fixa o prazo de D-01 |

**Corrigidos no design** (o documento estava certo):

| Achado | Correção |
|---|---|
| Checkout não pedia CPF | passa a exigir CPF — a regra de negócio sempre exigiu |
| Peça numerada ("nº 007 de 024") | remover a numeração por unidade; a menção ao acabamento manual pode ficar como texto |
| Retirada no atelier | remover — terceira modalidade de entrega sem requisito |
| Compra sem conta | remover a ambiguidade: conta é obrigatória (RF001 e a regra do CPF) |
| "10× sem juros" no checkout | alinhar em 6×, conforme D-03 (o PDP já exibia 6×) |
| Frete grátis e nº do drop | remover — já decidido em D-05 |
| "Troca grátis em 30 dias" | ajustar ao prazo que vier de RQ-10 (7 dias, CDC art. 49) |
| "PT / EN" | remover — internacionalização fora de escopo (D-07) |
| Newsletter | remover — captação de e-mail é marketing, sem requisito |

**Alternativas descartadas:**

- *Peça com numeração individual real.* Transformaria estoque de contador em item
  individual: cada unidade física viraria registro próprio, e reserva, baixa e devolução
  passariam a operar sobre unidades identificadas. É um modelo legítimo para artigos de
  luxo ou numerados, e desproporcional aqui — muda o núcleo do sistema para sustentar um
  texto de vitrine.
- *Retirada no atelier.* Um segundo caminho de entrega, sem CEP e sem frete, logo depois
  de simplificar deliberadamente o cálculo de frete (D-04).
- *Peso como campo de cálculo.* Permanece texto descritivo: D-04 dispensou peso.

---

## D-09 — Carrinho é persistente e independente da venda
**Pendência:** RQ-18 · **Data:** 2026-08-17 · **Revisto em:** 2026-10-19 (nota ao fim)

**Contexto:** o RF003 vinculava o item do carrinho "à tabela de venda", o que faz do
carrinho uma venda em estado inicial. Combinado com a expiração de D-01, isso destruiria
o carrinho junto com o checkout expirado — contrário à intenção de manter o carrinho
indefinidamente.

**Decisão:** o carrinho é entidade própria, pertence ao usuário e **não expira**. A venda
é criada **no início do checkout**, a partir de uma cópia dos itens do carrinho. Itens
saem do carrinho em apenas duas situações: **compra confirmada** ou **remoção pelo
cliente**. Expiração ou cancelamento do pedido não afetam o carrinho.

Como cada usuário tem um único carrinho, não há tabela de cabeçalho — apenas os itens,
com unicidade em (usuário, variante), o que também impede duplicar a mesma variante.

**Alternativas descartadas:**

- *Carrinho como venda em estado "carrinho", revertendo o status na expiração.* Não exige
  tabela nova, mas põe na tabela `venda` linhas que não são vendas: todo relatório passaria
  a depender de filtrar o status, cada carrinho abandonado consumiria um identificador de
  pedido (deixando lacunas na numeração), e uma "venda" que volta de estado contradiz a
  regra de histórico inalterável.
- *Carrinho como venda em rascunho, com um estado intermediário reversível.* Variante da
  anterior, que corrige o seu defeito principal: a venda nasce **aberta** (é o carrinho),
  passa a **em checkout** ao finalizar, e, se o pagamento expira, **volta a aberta** — de
  modo que a sacola sobrevive e o estado `expirado` nunca prende itens. Uma tabela de itens
  a menos e nenhuma cópia no checkout. Descartada pelo que custa ao esquema: as oito colunas
  que hoje são obrigatórias em todo pedido — destinatário, CEP, endereço, número, cidade, UF,
  valor do frete e prazo da reserva — teriam de aceitar `NULL`, porque um carrinho não tem
  nenhuma delas; o banco deixaria de garantir que um pedido pago tem endereço de entrega. A
  imutabilidade do pedido passaria a depender de cada operação sobre itens conferir o estado
  antes de alterar; o subtotal mudaria de sentido conforme o estado; e toda consulta de
  venda precisaria excluir os carrinhos abertos. As garantias que hoje estão na estrutura
  passariam a depender de `if`.

**Consequências:**

- O RF003 é reescrito: adicionar ao carrinho não cria venda.
- O carrinho exibe o preço vigente, sem congelamento — congelar é papel de
  `venda_item.subTotal`, no fechamento.
- A reserva de estoque continua ocorrendo apenas no checkout (D-01), nunca no carrinho.
- **Não há chave estrangeira entre venda e carrinho.** O item de venda é cópia do item de
  carrinho, não referência a ele: uma chave apontaria para um registro que deixa de existir
  no instante em que a compra se confirma, e manteria o pedido atrelado a um carrinho que
  segue sendo alterado. A ligação entre os dois é de processo, executada no checkout, e não
  aparece no modelo relacional — o que precisa estar dito, por ser a primeira coisa que se
  procura ao ler o diagrama.
- **`carrinho_item` e `venda_item` são tabelas distintas**, ainda que de forma semelhante.
  **Forma repetida não é duplicação** — duplicação é guardar o mesmo fato duas vezes, e aqui
  os fatos são "este usuário quer isto" e "este pedido vendeu isto por este preço". É a
  diferença entre a lista de compras e o cupom fiscal: mesma forma, um muda o tempo todo e
  é descartado, o outro é fixo e guardado para sempre. Unificá-las numa só tabela, com um
  discriminador de tipo, custaria, do mais grave ao menos grave:
  1. **Um filtro de tipo em toda consulta de venda**, sob pena de somar carrinhos ao
     faturamento. Os cinco relatórios de D-17 dependeriam disso, e esquecer o filtro em um
     deles não produz erro — produz um número maior, que parece certo.
  2. **A imutabilidade do pedido passaria a depender do código.** Hoje `venda_item` não tem
     nenhuma operação de alteração no sistema: ninguém precisa lembrar de não alterá-la.
     Numa tabela compartilhada com o carrinho, cada operação sobre itens teria de conferir o
     tipo antes de alterar.
  3. **A regra do congelamento sumiria do modelo.** Hoje se lê no esquema que o item de venda
     tem preço e o do carrinho não. Unificado, o subtotal seria obrigatório para metade das
     linhas e sem sentido para a outra — a regra viraria um `NULL` dependente do tipo.
  4. **Duas chaves estrangeiras anuláveis e mutuamente exclusivas** (usuário ou venda), com
     restrições de unicidade diferentes por tipo de linha. A exclusividade seria expressável
     por uma restrição `CHECK` — mas, segundo a documentação do MySQL 8, `CHECK` não é
     permitido em coluna usada em ação referencial da chave estrangeira, e o carrinho usa
     `ON DELETE CASCADE` sobre o usuário. Contornável, ao custo de abrir mão da exclusão em
     cascata. É o argumento mais fraco dos quatro, e o único que depende do banco escolhido.

  A síntese, que vale para as duas alternativas descartadas acima e para esta: **regra que a
  estrutura garante não depende de ninguém lembrar.**

**Nota de revisão (2026-10-19).** A decisão foi reexaminada ao iniciar a E4, diante da
proposta de unificar carrinho e venda com um estado intermediário reversível, e mantida.
Mudou o texto, não a decisão: (a) entrou como alternativa descartada a venda em rascunho
com estado reversível; (b) foi corrigida a afirmação anterior de que a exclusividade entre
as duas chaves estrangeiras "o banco não consegue garantir" — uma restrição `CHECK`
conseguiria, com a ressalva sobre ações referenciais acima; (c) os custos da unificação
foram ordenados por gravidade.

---

## D-10 — Entrega em três fases; preço é único por produto
**Pendência:** RQ-15 · **Data:** 2026-08-17 · **Revista por:** D-46 (fase 1 sem gateway; fase 2 sem provedor nem webhook)

**Contexto:** era preciso fixar a ordem de entrega, já que decisões anteriores (D-06,
hospedagem) pressupõem faseamento, e definir se o preço pode variar por variante ou por
promoção.

**Decisão:** o preço é **único por produto** — a variante não tem preço próprio e não há
preço promocional no MVP. A entrega segue três fases:

| Fase | Conteúdo | Condição de início |
|---|---|---|
| **1 — MVP** | Todos os requisitos com `GatewayFake` assíncrono; roda em ambiente local | — |
| **2 — Integração e implantação** | Provedor de pagamento real em sandbox, webhook, hospedagem com HTTPS, teste ao vivo com estoque fictício | MVP entregue |
| **3 — Fila de espera** | Ver lista abaixo | Fase 2 concluída |

**Fase 3 — "se der tempo".** Nenhum item constitui promessa de entrega; cada um **pode ser
riscado** se representar retrabalho significativo:

- Preço promocional — coluna anulável em produto + selo "-15%" na vitrine.
- Rastreio automático de entrega — consulta do código junto à transportadora e avanço
  automático do pedido para `entregue`, substituindo a marcação manual do administrador
  (D-12).
- Recuperação de senha pelo próprio usuário — link de uso único por e-mail, substituindo
  a redefinição manual pelo administrador (D-14).
- Notificações de pedido por e-mail — confirmação do pagamento e envio com o código de
  rastreio (D-14).
- Autosserviço de cancelamento e devolução — o cliente solicita pela própria conta, com
  verificação de elegibilidade por prazo e situação, e estorno automatizado junto ao
  provedor (D-18).
- Produtos da mesma categoria **sem o próprio produto** e limitados a quatro — na E2 a
  página de produto reaproveita `Produto::listar()`, que traz a categoria inteira, para não
  criar um método exclusivo de uma tela *(acrescentado em 2026-10-05)*. *Antecipado para
  o MVP pelo D-50, na camada 2 da E9.*

**Alternativas descartadas:**

- *Preço por variante.* Permitiria GG mais caro e promoção por cor, ao custo de mover o
  preço para a variante e replicá-lo em todas — sem nenhum requisito que o exija.
- *Preço promocional no MVP.* Uma coluna anulável e uma regra de exibição; barato, mas
  não sustenta nenhum requisito e o MVP não precisa vender com desconto.

**Consequências:**

- O selo "-15%" sai do design agora (DS-01) e só volta se a fase 3 acontecer.
- Fica registrado que a fase 3 é descartável: não constitui promessa de entrega.

---

## D-11 — Recorte da página de produto e da consulta de pedidos
**Pendência:** RQ-01, RQ-02 · **Data:** 2026-08-17

**Contexto:** o catálogo (RF007) e a busca (RF005) levavam a uma página de produto que
nenhum requisito descrevia, e a regra de histórico inalterável pressupunha uma tela de
pedidos que também não existia como requisito.

**Decisão:**

- **Página do produto:** apresenta galeria de imagens da variante, descrição, composição,
  cuidados, política de envio e devolução, seleção de cor e tamanho, preço, quantidade
  disponível e produtos da mesma categoria. Variantes **sem estoque aparecem riscadas** —
  visíveis e não selecionáveis.
- **Meus pedidos:** o cliente vê a **lista dos seus pedidos com o respectivo estado**, sem
  tela de detalhe. O código de rastreio é exibido junto ao estado quando existir, pois é a
  informação que o cliente busca depois do envio.

**Alternativas descartadas:**

- *Esconder tamanhos sem estoque.* O cliente não descobre que a peça existe no tamanho
  dele, e a loja perde o sinal de demanda. Riscar informa sem frustrar a navegação.
- *"Avise-me quando chegar".* Exigiria entidade de notificação de reposição e disparo
  automático na entrada de estoque.
- *Tela de detalhe do pedido.* Com a lista trazendo estado e rastreio, o detalhe repetiria
  o que o cliente já viu no checkout.

**Consequências:**

- A disponibilidade por variante precisa ser calculada na página (estoque menos reservas).
- O código de rastreio precisa existir na venda (ver D-12).

---

## D-12 — Painel administrativo: cadastros completos e expedição por estados
**Pendência:** RQ-03, RQ-08 · **Data:** 2026-08-17

**Contexto:** a seção 1.4.3 e os relatórios pressupunham um administrador sem requisito
que o amparasse, e a regra de histórico inalterável proibia alteração "pelo cliente" sem
dizer nada sobre o administrador.

**Decisão:**

- O administrador **gerencia todos os cadastros**: marca, categoria, produto, variante,
  imagens, faixas de frete e usuários.
- A expedição é um **fluxo de estados**, não uma edição de pedido:
  `pago` → `separado` → `enviado` → `entregue`. O pedido entra em `pago` automaticamente
  na confirmação; as demais transições são ações do administrador, e a passagem para
  `enviado` exige o código de rastreio.
- **Resposta ao RQ-08:** em pedido finalizado, o administrador pode **avançar o estado e
  registrar dados logísticos** (código de rastreio, datas). Não pode alterar itens,
  quantidades, preços, frete ou valores. O histórico comercial é imutável para todos; o
  histórico logístico é acrescentado, nunca reescrito.

**Alternativas descartadas:**

- *Um único estado "enviado" após o pagamento.* Elimina a fila de trabalho: o
  administrador não distingue o que ainda precisa ser embalado do que já está pronto
  aguardando a transportadora.
- *Marcar a entrega automaticamente por consulta ao rastreio.* Depende da API descartada
  em D-07; sem ela, a entrega é registrada manualmente.
- *Permitir ao administrador editar valores do pedido.* Anularia a regra de histórico
  inalterável, que é premissa do requisito NF002.

**Consequências:**

- `venda` ganha `codigoRastreio` e `dataEnvio`.
- Se na operação real a separação e a postagem ocorrerem no mesmo momento, o estado
  `separado` pode ser eliminado sem afetar o restante.
- Não há log de auditoria das ações do administrador — apenas as datas das transições.

---

## D-13 — E-mails transacionais: confirmação, envio e recuperação de senha
**Pendência:** RQ-13, RQ-14 · **Data:** 2026-08-17
> ⚠️ **Revogada por D-14:** o MVP não envia e-mail algum. Os três envios previstos aqui
> foram adiados para a fase 3.

**Contexto:** o RF001 cobria cadastro e autenticação mas não a redefinição de senha — sem
ela, o cliente que esquece a senha fica permanentemente sem acesso, já que a senha é
armazenada com hash. E o pedido não gerava nenhum comprovante, num negócio cujo desafio
declarado (seção 1.2) é justamente conquistar credibilidade.

**Decisão:** o sistema envia e-mail em três eventos: **pedido confirmado** (na confirmação
do pagamento), **pedido enviado** (com o código de rastreio) e **redefinição de senha**
(link de uso único com prazo de validade).

**Alternativas descartadas:**

- *Notificar em todas as transições.* E-mail de "separado" não informa nada útil ao
  cliente e treina o destinatário a ignorar as mensagens da loja.
- *Nenhuma notificação.* Deixaria o cliente sem comprovante da compra e sem o código de
  rastreio, que é a informação mais buscada no pós-venda.

**Consequências:**

- O envio deve ocorrer fora do ciclo da requisição, para que uma falha de e-mail não
  derrube a confirmação do pagamento.
- O e-mail de envio depende do administrador ter informado o rastreio (D-12).

---

## D-14 — Nenhum envio de e-mail no MVP
**Pendência:** RQ-13, RQ-14 · **Data:** 2026-08-17 · **Revoga:** D-13

**Contexto:** D-13 previa três e-mails — pedido confirmado, pedido enviado e recuperação
de senha. Revisto o escopo, as notificações de pedido foram consideradas dispensáveis; e
como a recuperação de senha depende do mesmo mecanismo de envio, manter apenas ela não
eliminaria a dependência de um serviço de e-mail.

**Decisão:** o MVP **não envia e-mail algum**. Os RF014 e RF015 saem do documento e ambos
os recursos vão para a **fase 3** (D-10):

- notificações de pedido (confirmação e envio);
- recuperação de senha pelo próprio usuário.

**Alternativas descartadas:**

- *Manter apenas a recuperação de senha.* Ela é mecanismo de autenticação, não
  notificação, e por isso foi mantida na primeira versão desta decisão. Ainda assim
  exigiria configurar entrega de e-mail no ambiente hospedado — a mesma dependência que
  se queria evitar — para atender a um caso de uso pouco frequente.

**Consequências:**

- **O cliente que esquecer a senha não tem como recuperá-la sozinho no MVP.** A senha é
  armazenada com hash e não é recuperável. Isso precisa de um caminho de contorno pelo
  administrador (ver pendência RQ-19), no mesmo padrão adotado para a expedição em D-12:
  manual na fase 1, automatizado na fase 3.
- O cliente não recebe comprovante da compra; a confirmação existe na tela após o
  pagamento e na consulta de pedidos (RF011).
- O código de rastreio chega ao cliente **somente** pela tela de pedidos (RF011) — que já
  o exibe por decisão de D-11, portanto não há lacuna de informação.
- O requisito de envio assíncrono deixa de existir. Nenhum provedor de e-mail é
  necessário, nem na fase 1 nem na fase 2.

---

## D-15 — A fase 3 são os requisitos "Desejáveis"; o MVP aceita a perda de conta
**Pendência:** RQ-19 · **Data:** 2026-08-17

**Contexto:** D-14 tirou todo envio de e-mail do MVP, o que deixa sem recuperação o
usuário que esquece a senha — ela é armazenada com hash e não é reversível. Era preciso
decidir o contorno, e ficou evidente que a lista da "fase 3" precisava de lugar no
documento acadêmico.

**Decisão:**

1. **O MVP aceita a perda de conta.** Não há redefinição de senha pelo administrador nem
   outro contorno. Quem perde a senha perde o acesso, e isso consta como limitação
   declarada no próprio RF014.
2. **Os recursos da fase 3 são expressos no documento como requisitos de prioridade
   "Desejável"**, não como ausências. A seção 1.4 já define desejável como "requisito que
   não compromete as funcionalidades básicas [...] e pode ser implementado em versões
   posteriores" — exatamente o significado da fase 3. RF014 e RF015 voltam ao documento
   com essa prioridade.
3. Dentro da fase 3, **a recuperação de senha é o item de maior prioridade**.

**Alternativas descartadas:**

- *Administrador redefine a senha com senha temporária trocada no primeiro acesso.* É a
  solução tecnicamente correta — o administrador nunca conhece a senha definitiva — e
  custa um campo booleano e uma verificação no login. Descartada porque acrescenta
  requisito ao MVP para atender a um caso de uso que, no cenário de demonstração, tem
  contas controladas pela própria equipe.
- *Administrador define a senha diretamente.* Faria o administrador conhecer a senha de um
  cliente, contrariando o acesso "seguro e privado" prometido pelo RF001.
- *Manter RF014 e RF015 fora do documento.* Um documento de requisitos que omite
  requisitos conhecidos é menos completo que um que os classifica como desejáveis. A
  classificação também é mais honesta: o recurso foi reconhecido, priorizado e postergado.

**Consequências:**

- O documento tem 15 requisitos funcionais, dos quais 3 são desejáveis (RF006, RF014,
  RF015) e portanto fora do MVP.
- A limitação de perda de conta está escrita no RF014, não escondida.
- Novos itens da fase 3 entram no documento como requisitos desejáveis, não como
  anotações de projeto.

---

## D-16 — `status` é desmembrado em `papel` e `situacao`, e todo estado é tipado
**Pendência:** RQ-07 · **Data:** 2026-08-17

**Contexto:** `usuario.status VARCHAR(45)` era usado para duas coisas independentes: o
papel do usuário (Admin ou Comprador) e sua situação (ativo ou inativo). Um administrador
pode estar inativo, e um único campo não representa dois eixos. O mesmo tipo aberto
aparecia em `variante_produto.status` e `venda.status`, permitindo "Pago", "pago" e "PAGO"
como valores distintos.

**Decisão:**

- `usuario` passa a ter **dois** atributos: `papel` (`admin` | `comprador`) e `situacao`
  (`ativo` | `inativo`).
- Todo atributo de estado no sistema é **tipado com lista fechada de valores**, nunca texto
  livre, e passa a se chamar `situacao` por uniformidade:

| Entidade | Atributo | Valores |
|---|---|---|
| usuario | `papel` | `admin`, `comprador` |
| usuario | `situacao` | `ativo`, `inativo` |
| variante_produto | `situacao` | `ativo`, `inativo` |
| venda | `situacao` | `aguardando_pagamento`, `pago`, `separado`, `enviado`, `entregue`, `expirado`, `cancelado`, `devolvido` |
| pagamento | `situacao` | `iniciado`, `aguardando`, `aprovado`, `recusado`, `expirado`, `estornado` |

**Alternativas descartadas:**

- *Tabela de perfis com relacionamento N:N.* Permitiria papéis múltiplos e novos papéis sem
  alterar o esquema. Com exatamente dois papéis previstos e nenhum requisito de acumulação,
  acrescenta uma tabela e uma junção a cada verificação de acesso.
- *Terceiro valor `bloqueado` em `usuario.situacao`.* O efeito prático é idêntico a
  `inativo` — impedir o acesso — e nenhum requisito distingue "saiu por conta própria" de
  "foi impedido pelo administrador". Um estado só se justifica por comportamento próprio.

**Consequências:**

- A verificação de acesso passa a consultar `papel`, e a de acesso permitido, `situacao`.
- O anonimato exigido pela LGPD (pendência RQ-09) provavelmente precisará de um valor
  próprio ou de um marcador adicional; fica para aquela decisão.
- Em MySQL, listas fechadas podem ser `ENUM`; a alternativa é `VARCHAR` com restrição
  `CHECK`. A escolha entra na decisão de DDL.

---

## D-17 — Cinco relatórios, especificados
**Pendência:** RQ-16 · **Data:** 2026-08-17

**Contexto:** o documento trazia **três listas diferentes** de relatórios — uma na seção
1.4.3-C, outra no diagrama geral (2.1) e outra no sumário da seção 3.2 —, e a seção 4.4
exige a consulta SQL de cada um. Além disso, nomes como "Relatório de Vendas por Cliente"
não determinam o que a consulta agrupa nem o que exibe.

**Decisão:** a lista definitiva tem cinco relatórios, cada um com objetivo, agrupamento e
colunas declarados:

| Relatório | Agrupa por | Exibe | Serve para |
|---|---|---|---|
| **Vendas por Cliente** | usuário | nº de pedidos, valor total, ticket médio, data do último pedido | identificar quem mais compra |
| **Produtos Vendidos** | produto (detalhando variante) | quantidade vendida, receita | saber o que mais vende |
| **Vendas por Tamanho** | tamanho da variante | quantidade vendida, participação percentual | dimensionar a próxima produção |
| **Estoque de Produtos** | variante | quantidade em estoque, reservada e disponível | repor antes de esgotar |
| **Pagamentos Recebidos** | período, método e nº de parcelas | valor confirmado | acompanhar a entrada de caixa |

Duas regras valem para todos:

1. **Somente pedidos pagos entram nos relatórios de venda** — situações
   `aguardando_pagamento`, `expirado` e `cancelado` são excluídas. Carrinho não aparece,
   pois não é venda (D-09).
2. **Os valores vêm do congelamento, não do cadastro** — `venda_item.subTotal`, nunca
   `produto.valor` corrente. Um reajuste de preço não pode alterar o histórico.

**Alternativas descartadas:**

- *Manter apenas os quatro da seção 1.4.3-C.* Deixaria de fora "Vendas por Tamanho", que é
  o relatório mais acionável para uma loja de roupas: informa como distribuir a próxima
  produção entre P, M, G e GG. Custa um agrupamento e já constava do diagrama geral.
- *Adotar a lista do diagrama geral (três relatórios).* Perderia "Vendas por Cliente" e
  "Pagamentos Recebidos", ambos previstos no texto e com objetivo declarado.

**Consequências:**

- O diagrama geral (2.1) precisa ser redesenhado com os cinco (pendência MD-07).
- A seção 3.2 passa a ter cinco subseções, e a 4.4 cinco consultas.
- "Pagamentos Recebidos" só é possível por causa de `pagamento.dataConfirmacao` (D-02);
  antes dela, o relatório não tinha origem de dados.

---

## D-18 — Arrependimento e devolução: regra declarada, execução manual
**Pendência:** RQ-10 · **Data:** 2026-08-17 · **Revisto em:** 2026-11-25 (nota ao fim) ·
**Revista por:** D-53 (o cliente cancela o próprio pedido não pago)

**Contexto:** o Código de Defesa do Consumidor (art. 49) dá ao consumidor sete dias para
desistir de compra feita fora do estabelecimento comercial. O documento citava a LGPD como
obrigação legal e omitia esta, embora sejam do mesmo naipe. Definido que fluxo
automatizado de cancelamento não é prioridade para o MVP, era preciso separar o que é
obrigação do que é funcionalidade.

**Decisão:**

1. **A regra é declarada** na seção 1.5: sete dias corridos a contar do recebimento. Ela
   vale independentemente de o sistema automatizá-la.
2. **A solicitação ocorre fora do sistema** (canal de atendimento) e é **registrada pelo
   administrador**, que altera a situação do pedido — mesmo padrão da expedição (D-12).
3. **O estorno é realizado junto ao provedor de pagamento**, por sua própria interface. O
   sistema registra a situação `estornado` do pagamento; não executa a devolução do valor.
4. **A reentrada do item devolvido ao estoque é decisão do administrador**, registrada como
   entrada de estoque — peça devolvida pode não estar em condição de revenda.
5. Transições permitidas:

| De | Para | Situação |
|---|---|---|
| `aguardando_pagamento` | `cancelado` | desistência antes do pagamento, ou fim do prazo de reserva (`expirado`) |
| `pago`, `separado` | `cancelado` | desistência antes do envio — exige estorno |
| `enviado`, `entregue` | `devolvido` | arrependimento ou devolução — exige estorno e decisão de reentrada em estoque |

**Alternativas descartadas:**

- *Autosserviço de cancelamento e estorno automático.* Avaliado caso a caso, o ganho não
  se sustenta: o caso trivial — pedido ainda não pago — já é resolvido pela expiração da
  reserva em 15 minutos (D-01), de modo que um botão economizaria minutos de espera a quem
  já desistiu de comprar; o caso intermediário — estorno antes do envio — depende do
  provedor real, que só existe na fase 2, e exige a mesma maquinaria assíncrona do
  pagamento para confirmar o estorno; e o caso mais frequente na prática — devolução após
  a entrega — tem a **inspeção física da peça** como gargalo, e nenhum software encurta
  esse ciclo. Adiado para a **fase 3** (D-10). Registrar a ocorrência manualmente custa
  dois botões na tela do RF013, que já existe.
- *Omitir a regra do documento por não haver funcionalidade correspondente.* A obrigação
  existe por lei; um documento de requisitos que a ignora descreve um sistema que a
  empresa não pode operar em conformidade. Declarar a política e executá-la manualmente é
  conformidade; não mencioná-la é omissão.
- *Estorno automático pelo sistema.* Movimentar dinheiro de volta por conta própria
  acrescenta risco desproporcional a um sistema que ainda não processa pagamento real.

**Consequências:**

- Nenhuma tela nova no MVP: as transições entram no RF013, junto com a expedição.
- Reforça a necessidade de registrar **entrada de estoque** (pendência MD-05), que agora
  tem dois motivos: reposição e devolução.
- A menção "Troca grátis em 30 dias" no design precisa ser ajustada aos sete dias legais
  (pendência DS-01).
- Cancelar pedido pago sem estorno correspondente é inconsistência a evitar; no MVP, os
  dois passos são manuais e a responsabilidade é do operador.

**Nota de revisão (2026-11-25).** A decisão foi reexaminada na revisão de 25/11, diante da
proposta de autosserviço — o cliente pede a devolução pela conta, dentro do prazo, e o
administrador confirma, com o estoque reposto na confirmação —, e mantida. A revisão achou
outra falha: o sistema mandava o cliente a um canal de atendimento que ele não informava em
lugar nenhum. A correção está no D-52.

---

## D-19 — A garantia de recebimento sai das regras de negócio
**Pendência:** RQ-11 · **Data:** 2026-08-17

**Contexto:** a seção 1.5 trazia "o recebimento do produto é garantido pela Wonner". Regra
de negócio precisa ser verificável, e essa não diz prazo, nem o que ocorre se a entrega
falhar — não é implementável nem testável.

**Decisão:** a regra é **removida** da seção 1.5. O compromisso permanece como **política
comercial**, redigida no conteúdo do site (campo `envioDevolucao` do produto, D-08), e não
como requisito de sistema.

**Alternativas descartadas:**

- *Reescrever como prazo e política ("entrega em até X dias, senão reenvio ou reembolso").*
  Tornaria a regra verificável ao preço de criar obrigação nova: monitorar o prazo de cada
  pedido enviado, detectar atraso e disparar providência. Trabalho que nenhum requisito
  pedia.

**Consequências:**

- Nada deixa de funcionar: a regra não governava comportamento algum.
- A parte que era de fato verificável já existe: o prazo estimado por faixa de CEP
  (`faixa_frete.prazoDias`, RF009), exibido no checkout.
- Regras de negócio passam a conter apenas enunciados verificáveis; promessas comerciais
  ficam no conteúdo.

---

## D-20 — LGPD: consentimento registrado e anonimização a pedido legal
**Pendência:** RQ-09 · **Data:** 2026-08-17

**Contexto:** duas lacunas. A regra de LGPD exigia um checkbox de consentimento que não era
registrado em lugar nenhum do modelo — sem data, hora e versão dos termos, não há como
provar que o consentimento existiu, o que é justamente a obrigação da lei. E o direito de
eliminação (art. 18) contradiz frontalmente a regra de histórico inalterável: as duas não
podem valer ao mesmo tempo na forma em que estavam escritas.

**Decisão:**

1. **O consentimento é registrado**: `usuario` ganha `consentimentoEm` (data e hora) e
   `versaoTermos`, preenchidos no aceite. Duas colunas.
2. **Atendido pedido legal de eliminação, o cadastro é anonimizado, não excluído.** Os
   dados pessoais — nome, CPF, e-mail, telefone e endereço — são substituídos por valores
   sem identificação; os pedidos, valores e datas permanecem intactos.
   **Ressalva:** ficam retidos, pelo prazo legal aplicável, os dados cuja conservação seja
   exigida por obrigação legal ou necessária ao exercício de direitos em processo judicial,
   administrativo ou arbitral. A anonimização alcança o que estiver fora dessas hipóteses.
3. `usuario.situacao` ganha o valor **`anonimizado`**, distinto de `inativo`: uma conta
   anonimizada **não pode ser reativada**, pois os dados não são recuperáveis. O valor se
   justifica por ter comportamento próprio, critério fixado em D-16.
4. **A execução é manual**, pelo administrador, via cadastro de usuários (RF012) — mesmo
   padrão da expedição (D-12) e das devoluções (D-18).

**Alternativas descartadas:**

- *Excluir o registro do usuário.* A exclusão levaria consigo os pedidos, por integridade
  referencial, apagando registros de operações comerciais que a empresa precisa conservar.
  A anonimização atende ao direito do titular — o dado pessoal deixa de existir — sem
  destruir o registro fiscal.
- *Manter a regra de histórico inalterável sem ressalva.* Deixaria o sistema em
  descumprimento do art. 18 sempre que houvesse pedido de eliminação.
- *Anonimizar integralmente e de imediato, sem ressalva de retenção legal.* Foi a primeira
  redação desta decisão. O direito de eliminação, porém, não é absoluto: alcança
  primariamente dados tratados sob consentimento, e o art. 16 excetua o que precisa ser
  conservado por obrigação legal. Registros de operação comercial têm prazo de guarda
  próprio, e a defesa em processo judicial é base legal autônoma de tratamento. Anonimizar
  de imediato seria mais restritivo que a lei exige e privaria a empresa de identificar a
  contraparte de uma transação questionada judicialmente.
- *Rotina automatizada de anonimização, acionada pelo próprio titular.* Exigiria fluxo de
  verificação de identidade do solicitante — sem o qual qualquer um poderia destruir a
  conta de outro — para um evento raro.

**Consequências:**

- **Cuidado de implementação:** `email` e `cpf` são únicos (pendência TP-06). Os valores de
  substituição precisam ser únicos por registro, do tipo
  `anonimizado-{id}@invalido.local`, ou a anonimização do segundo usuário falha.
- **A anonimização alcança os pedidos.** Por D-22, o endereço de entrega e o nome do
  destinatário são copiados para cada venda, e são dados pessoais. A rotina precisa
  limpá-los em todas as vendas do titular, não apenas no cadastro do usuário.
- Os relatórios de Vendas por Cliente passam a poder exibir clientes anonimizados; os
  valores continuam corretos, apenas sem identificação.
- A ressalva de anonimização é acrescentada à regra de histórico inalterável, tornando
  explícita a convivência entre as duas obrigações.

---

## D-21 — Categoria e modelagem são dois eixos, não uma hierarquia
**Pendência:** MD-01 · **Data:** 2026-08-17

**Contexto:** o RF007 exige categorias "pré-definidas", e o que existia era
`produto.modelo VARCHAR(45)`, texto livre. Ao discutir, notou-se que "oversized" pareceria
naturalmente uma subcategoria de "Camisetas", o que sugeria hierarquia.

**Decisão:** duas dimensões independentes, ambas planas:

- **`categoria`** — entidade própria, relação **1:N** com produto (um produto pertence a
  uma categoria; uma categoria tem vários produtos). Sem hierarquia. Valores iniciais:
  Camisetas, Moletons, Acessórios.
- **`produto.modelagem`** — atributo do produto, com lista fechada de valores
  (`regular`, `oversized`, `cropped`, …), anulável para itens em que não se aplica
  (acessórios). É o antigo `modelo`, renomeado e tipado.

**Alternativas descartadas:**

- *Hierarquia de categorias (Camisetas → Oversized).* Produziria nós distintos com o mesmo
  significado — "Camisetas → Oversized" e "Moletons → Oversized" —, sintoma de ter
  modelado um atributo como nível hierárquico. Além disso exigiria tabela auto-relacionada
  e consulta recursiva. Com dois eixos independentes, "camisetas oversized" é a
  interseção de dois filtros, sem duplicação e sem recursão.
- *Eliminar `modelo`.* Foi a recomendação inicial, por parecer redundante com a categoria.
  A observação sobre oversized mostrou que descreve o corte da peça, ortogonal ao tipo, e
  portanto tem função própria.
- *Relação N:N entre produto e categoria.* A navegação da loja separa tipos de peça
  mutuamente exclusivos — um moletom não é uma camiseta —, o que dispensa a associativa.
- *`modelagem` em tabela de domínio própria.* Permitiria ao administrador acrescentar
  cortes sem alterar o esquema, ao custo de mais uma tabela e mais uma tela. Com lista
  fechada no esquema, acrescentar um valor exige migração — aceitável pela raridade.

**Consequências:**

- O RF005 (busca por "nome, cor, modelo, descrição") passa a buscar por categoria e
  modelagem.
- Os filtros do catálogo combinam os dois eixos livremente.
- `produto` ganha `categoria_id` e perde `modelo`, substituído por `modelagem`.

---

## D-22 — O endereço de entrega é copiado para o pedido
**Pendência:** MD-03 · **Data:** 2026-08-17

**Contexto:** o endereço existia apenas em `usuario`. Um cliente que muda de casa faria
todos os pedidos passados apontarem para o endereço novo — o mesmo problema que
`venda_item.subTotal` já resolvia para preço, e que seguia aberto para entrega.

**Decisão:** no fechamento do pedido, os dados de entrega são **copiados para `venda`**:
`destinatario`, `cep`, `endereco`, `numero`, `complemento`, `cidade` e `uf`. Alterações
posteriores no cadastro do usuário não afetam pedidos existentes.

O `destinatario` é registrado separadamente porque quem recebe pode não ser o titular da
conta.

**Alternativas descartadas:**

- *Tabela `endereco_entrega` referenciada pela venda.* Normalizaria um conjunto de valores
  que, por definição, nunca muda, e cobraria uma junção em toda consulta de pedido e na
  impressão de etiqueta.
- *Manter apenas a referência ao endereço do usuário.* É o defeito que a decisão corrige.

**Consequências:**

- **O endereço copiado é dado pessoal.** A anonimização prevista em D-20 precisa limpar
  também esses campos em cada venda do titular, não apenas o cadastro do usuário.
- Denormalização deliberada, com a mesma justificativa do `subTotal`: imutabilidade do
  registro histórico.

---

## D-23 — Entrada de estoque é um evento com quantidade, não uma linha por unidade
**Pendência:** MD-05 · **Data:** 2026-08-17

**Contexto:** "Entrada" constava como movimentação na seção 1.4.3-B e não existia em
nenhum diagrama. Sem ela, `qtdEstoque` é um número sem procedência, contrariando a
premissa de histórico íntegro do NF002. Havia dúvida sobre registrar uma linha por unidade
física ou uma linha por evento com quantidade.

**Decisão:** uma tabela `entrada_estoque` com **um registro por (variante, evento)**,
contendo a quantidade: `id`, `variante_id`, `qtde`, `motivo`
(`compra` | `devolucao` | `ajuste`), `observacao`, `created_at`.

`qtdEstoque` permanece como contador operacional, atualizado pelas entradas e pelas
baixas de venda, em vez de ser recalculado por soma a cada consulta.

A tela permite informar, em uma única submissão, a quantidade de **várias variantes do
mesmo produto** (P, M, G, GG), gerando um registro por variante com quantidade diferente
de zero.

**Alternativas descartadas:**

- *Uma linha por unidade física.* Só se justificaria se cada unidade tivesse identidade
  própria — número de série, custo individual —, o que D-08 descartou ao remover a
  numeração por peça. Seriam N linhas idênticas distintas apenas pelo identificador, e
  toda contagem passaria a `COUNT(*)` em vez de `SUM(qtde)`. É o mesmo critério já aceito
  em `venda_item`, onde três unidades vendidas são uma linha com quantidade três.
- *Cabeçalho e itens (`entrada` + `entrada_item`), espelhando venda.* Agruparia um
  recebimento físico inteiro como um único documento. Acrescenta uma tabela para um ganho
  que não é exigido por nenhum requisito, e atrapalha o caso de devolução, que é sempre de
  uma variante só.
- *Não registrar entradas, editando `qtdEstoque` diretamente.* Custo zero e histórico
  nenhum: impossível saber se um aumento de estoque foi compra, devolução ou correção de
  erro.

**Consequências:**

- Dois motivos sustentam a entidade: reposição de fornecedor e reentrada de devolução
  (D-18).
- `qtdEstoque` e a soma das movimentações podem divergir por falha de aplicação; a entrada
  é o registro de auditoria, o contador é o valor de trabalho.
- Novo requisito funcional para a tela de entrada.

---

## D-24 — A entidade Marca é removida
**Pendência:** MD-06 · **Data:** 2026-08-17

**Contexto:** o modelo trazia `marca` com relação `1 ── 1..*` para produto — multiplicidade
que, além de impedir cadastrar uma marca antes do primeiro produto, chamou atenção para a
entidade em si.

**Decisão:** `marca` é **removida** do modelo. A Wonner vende exclusivamente produtos
próprios, e D-07 descartou multi-vendedor; a tabela teria uma única linha permanentemente.

**Alternativas descartadas:**

- *Manter `marca` corrigindo a multiplicidade para `0..*`.* Preservaria a possibilidade de
  revender outras marcas no futuro, ao custo de uma tabela, uma chave estrangeira, uma
  tela de cadastro e uma junção nas consultas de produto — para um valor constante.

**Consequências:**

- `produto` perde `marca_idmarca`; a lista de cadastros da seção 1.4.3-A perde um item e o
  RF012 deixa de mencionar marca.
- Caso a revenda de terceiros entre em pauta, a entidade volta — junto com as demais
  mudanças que multi-marca exigiria.
- A multiplicidade `produto 1 ── 1..* variante` permanece: produto sem variante não é
  vendável.

---

## D-25 — Dinheiro em `DECIMAL(10,2)`
**Pendência:** TP-01 · **Data:** 2026-08-17

**Contexto:** `produto.valor`, `venda_item.subTotal` e `venda.valorFrete` estavam em
`DOUBLE`, e o diagrama de classes ainda trazia `subTotal` como `int`.

**Decisão:** todo valor monetário é `DECIMAL(10,2)`: `produto.valor`,
`venda_item.subtotal`, `venda.valor_frete`, `pagamento.valor` e `faixa_frete.valor`.
O limite de `DECIMAL(10,2)` — 99.999.999,99 — é folgado para o negócio.

**Alternativas descartadas:**

- *`DOUBLE`.* É ponto flutuante binário conforme IEEE 754: valores como 0,10 não têm
  representação exata, e somas de centavos acumulam erro. Um pedido pode fechar em
  1.299,9999998, e comparações de igualdade passam a falhar sem motivo aparente.
- *Inteiro em centavos.* Elimina o erro de arredondamento e é usado por sistemas
  financeiros, mas obriga a converter na entrada e na saída de todo valor, e torna
  ilegível qualquer consulta feita direto no banco.

**Consequências:**

- Fecha a divergência de tipo de `subTotal` entre os diagramas (pendência DV-02).
- Cálculos de parcela (`valor / qtdeParcelas`, D-03) exigem tratamento explícito de
  arredondamento na exibição — R$ 100,00 em 3× são 33,33 + 33,33 + 33,34.

---

## D-26 — Nomenclatura do banco: `snake_case` singular, `id` e `<entidade>_id`
**Pendência:** TP-03 · **Data:** 2026-08-17

**Contexto:** o modelo relacional trazia `variante Produto`, `idvariante Produto` e
`venda_has_variante Produto` — nomes com espaço, que exigem delimitador em toda consulta e
quebram a inferência automática do ORM.

**Decisão:**

- Tabelas em `snake_case`, **no singular**: `usuario`, `categoria`, `produto`,
  `variante_produto`, `imagem_variante`, `faixa_frete`, `carrinho_item`, `venda`,
  `venda_item`, `pagamento`, `entrada_estoque`.
- `venda_has_variante Produto` passa a chamar-se **`venda_item`**.
- Chave primária sempre `id`; chaves estrangeiras no formato `<entidade>_id`
  (`usuario_id`, `variante_produto_id`).

**Alternativas descartadas:**

- *Padrão do MySQL Workbench (`idusuario`, `usuario_idusuario`).* É o que estava no
  diagrama, mas obriga cada model do Eloquent a declarar a chave primária e cada
  relacionamento a informar explicitamente as chaves — configuração repetida sem ganho.
- *Tabelas no plural, convenção padrão do Eloquent.* Dispensaria declarar o nome da tabela
  nos models, mas afastaria o banco dos diagramas do documento, que estão no singular.
  Manter o singular custa uma linha por model — onze no total — e mantém banco e documento
  falando a mesma língua.

**Consequências:**

- Cada model declara `protected $table` com o nome singular.
- O DDL da seção 4.2 usa esses nomes; os diagramas 2.3 e 2.4 precisam ser refeitos com eles
  (pendência MD-07).

---

## D-27 — Tamanho em lista fechada
**Pendência:** TP-02 · **Data:** 2026-08-17

**Contexto:** `variante_produto.tamanho` estava declarado como `CHAR`, que sem comprimento
equivale a `CHAR(1)`: caberiam "P", "M" e "G", mas não "GG" nem "XG".

**Decisão:** lista fechada com os valores `PP`, `P`, `M`, `G`, `GG`, `XG` e `U` — este
último para peça de tamanho único, caso dos acessórios.

**Alternativas descartadas:**

- *`VARCHAR(5)` livre.* Resolveria o comprimento e deixaria o conteúdo à mercê da
  digitação: "G" e "g" seriam grupos distintos, e o relatório de Vendas por Tamanho (D-17),
  que agrupa exatamente por esse campo, apresentaria resultado errado. Mesmo critério
  fixado em D-16.
- *Tabela de domínio `tamanho`.* Permitiria acrescentar valores sem alterar o esquema, ao
  custo de mais uma tabela, mais uma tela e uma junção nas consultas de variante.

**Consequências:**

- Vender peça de numeração distinta — calça 38, 40 — exigiria migração. Não ocorre no
  catálogo atual, composto de moletons, camisetas e acessórios.
- O relatório de Vendas por Tamanho tem agrupamento estável e ordenável.

---

## D-28 — Datas, unicidade e auditoria
**Pendência:** TP-05, TP-06, TP-07, DV-02 · **Data:** 2026-08-17

**Contexto:** `dataVenda` era `DATE`, perdendo a hora da compra; nenhuma tabela tinha
registro de criação ou alteração, embora o NF002 prometesse histórico íntegro; e `cpf` e
`email` não tinham restrição de unicidade, apesar de serem, respectivamente, chave de
negócio e credencial de acesso.

**Decisão:**

1. **Toda tabela tem `created_at` e `updated_at`** (`DATETIME`).
2. **`dataVenda` é removida.** A data da compra é o `created_at` da venda. `data_envio`
   permanece como coluna própria, por ser outro evento.
3. **Restrições de unicidade:**

| Tabela | Coluna(s) | Por quê |
|---|---|---|
| usuario | `cpf` | chave de negócio — a regra exige CPF para comprar |
| usuario | `email` | credencial de acesso |
| variante_produto | `sku` | código operacional precisa identificar uma variante só |
| pagamento | `id_externo` | **garante a idempotência da confirmação** (D-02) |
| carrinho_item | (`usuario_id`, `variante_produto_id`) | impede duplicar a variante no carrinho (D-09) |
| venda_item | (`venda_id`, `variante_produto_id`) | impede a mesma variante duas vezes no pedido |

Nas duas últimas, a unicidade é uma **restrição**, não a chave primária: por D-26, toda
tabela tem `id` próprio, inclusive as associativas — o que também é coerente com a seção
1.4.3-B, que atribui `código` ao Item de Venda.

**Alternativas descartadas:**

- *Manter `dataVenda` ao lado de `created_at`.* Duas colunas com a mesma informação, que
  divergem no primeiro ajuste manual de dados.
- *Dispensar timestamps.* Sem registro de criação, não há como reconstituir quando um
  estado mudou, e a premissa de histórico íntegro do NF002 fica sem base.

**Consequências:**

- A unicidade de `pagamento.id_externo` é o mecanismo que impede a notificação reenviada do
  provedor de dar baixa em estoque duas vezes. Não é conveniência.
- A unicidade de `cpf` e `email` impõe cuidado à anonimização (D-20): os valores de
  substituição precisam ser distintos por registro.
- Fecha a divergência de tipo de `dataVenda` entre os diagramas (pendência DV-02).

---

## D-29 — Item de venda explícito e remoção de atributos redundantes
**Pendência:** DV-01, DV-03 · **Data:** 2026-08-17

**Contexto:** a seção 1.4.3-B colocava `codVarianteProd` dentro de Venda, contrariando os
próprios diagramas, que já traziam a associativa. Havia ainda atributos presentes em um
artefato e ausentes no outro.

**Decisão:**

1. **Item de Venda** passa a constar como movimentação própria: `código`, `codVenda`,
   `codVarianteProd`, `qtdeVendida`, `subTotal` (calculado). `venda` perde
   `codVarianteProd`.
2. **`venda.qntProduto` é removida.** É a soma das quantidades dos itens.
3. **`valorTotal` permanece calculado, não persistido** — é a soma dos subtotais mais o
   frete, ambos já congelados.
4. **`numero` e `complemento` entram** no cadastro de Usuário; existiam no modelo
   relacional e faltavam na lista de atributos.
5. **`dataNasc` é removida.**

**Alternativas descartadas:**

- *Manter `dataNasc`.* Nenhum requisito a utiliza. A LGPD adota o princípio da
  **necessidade** — o tratamento deve limitar-se ao mínimo indispensável à finalidade —,
  de modo que coletar data de nascimento sem uso declarado contraria a lei além de não
  servir a nada.
- *Persistir `valorTotal` na venda.* Seria um terceiro lugar guardando o que os subtotais e
  o frete já determinam, com risco de divergir deles.
- *Manter `qntProduto` como totalizador.* Mesmo defeito: um total que pode discordar das
  parcelas que o compõem.

**Consequências:**

- A seção 1.4.3-B passa a ter quatro movimentações: Venda, Item de Venda, Pagamento e
  Entrada de Estoque.
- O cadastro de usuário coleta menos dados pessoais, alinhado ao princípio da necessidade.

---

## D-30 — PHP sem framework, em lugar do Laravel
**Pendência:** — (decisão de projeto) · **Data:** 2026-08-17

**Contexto:** o repositório havia sido iniciado a partir do starter kit do Laravel
(Livewire, Flux, Fortify). Avaliou-se, porém, que o framework concentra abstrações cujo
funcionamento interno é desconhecido por quem desenvolve, o que produziria dependência de
assistência externa para diagnosticar qualquer comportamento inesperado — e, num trabalho
acadêmico, compromete tanto o aprendizado quanto a capacidade de sustentar o próprio código
em banca. Acrescente-se o prazo: aprender o framework e construir o sistema simultaneamente
não caberia no cronograma.

**Decisão:** o sistema é implementado em **PHP sem framework**, preservando integralmente a
arquitetura definida neste documento. Composer é utilizado apenas para carregamento
automático de classes (PSR-4), sem framework de aplicação. O acesso a dados é feito com PDO
e consultas preparadas.

**Alternativas descartadas:**

- *Laravel com o starter kit já configurado.* Entregaria autenticação, migrações, ORM,
  filas e agendador prontos. Nada disso, porém, é exigido pelo escopo em sua forma
  completa: não há e-mail no MVP (D-14), não se usa 2FA nem passkeys, e o DDL precisa ser
  escrito de todo modo por constar da seção 4.2. O ganho de tempo pressupõe domínio do
  framework, que não existe.
- *Micro-framework (roteador e injeção de dependência de terceiros).* Reduziria o
  encanamento a escrever, ao custo de reintroduzir comportamento não transparente
  exatamente na camada que se deseja compreender.

**Consequências:**

- Cinco proteções que o framework oferecia passam a ser responsabilidade explícita da
  aplicação: consultas preparadas contra injeção de SQL, `password_hash`/`password_verify`
  para senhas, escape de saída contra XSS, token anti-CSRF nos formulários e regeneração do
  identificador de sessão no login.
- Estrutura de diretórios, roteamento, camada de dados, validação e tratamento de erro
  passam a ser decisões explícitas do projeto, e não convenções herdadas.
- O DDL escrito à mão é o mesmo artefato exigido pela seção 4.2 do documento — código e
  documentação deixam de ser trabalhos separados.
- Nenhuma das decisões D-01 a D-29 é afetada: todas tratam de modelo de dados, regras de
  negócio e escopo, independentes de tecnologia.
- O requisito NF001 permanece válido: Tailwind CSS, DaisyUI e Alpine.js são tecnologias de
  interface, sem vínculo com o framework de aplicação.
- O código Blade produzido anteriormente (branch `design/homepage-1b`, no repositório da
  fase Laravel) permanece como referência de marcação e estilo, portável para template PHP
  sem alteração de CSS.

---

## D-31 — Um pedido pendente por cliente
**Pendência:** RQ-20 · **Data:** 2026-08-17

**Contexto:** como o carrinho permanece intacto durante o checkout (D-09), nada impedia o
cliente de iniciar um checkout, não pagar, e iniciar outro com os mesmos itens. Duas vendas
em `aguardando_pagamento` reservariam a mesma peça, travando o estoque em dobro até as duas
expirarem. Numa coleção de 24 peças, poucos clientes repetindo isso esgotariam o catálogo
sem nenhuma venda ter ocorrido.

**Decisão:** um cliente pode ter no máximo **um** pedido em `aguardando_pagamento`. Ao
iniciar um novo checkout, o pedido pendente anterior é levado a `cancelado` e sua reserva
liberada, na mesma transação em que o novo pedido é criado e reserva.

**Alternativas descartadas:**

- *Reaproveitar o pedido pendente, devolvendo o cliente ao checkout em andamento.* Nunca
  haveria duas reservas, mas o pedido pendente é uma cópia do carrinho de antes: se o
  cliente voltou justamente para trocar um tamanho, veria o pedido antigo, sem a alteração.
  Quebraria a regra de que o pedido é a cópia do carrinho **no momento do checkout**.
- *Permitir múltiplos pedidos pendentes.* É o defeito que a decisão corrige.

**Consequências:**

- A regra "o pedido é uma cópia do carrinho naquele momento" passa a valer sem exceção.
- O cancelamento e a criação precisam ocorrer na mesma transação, para que o estoque não
  fique momentaneamente reservado em dobro nem liberado indevidamente.
- Pedidos cancelados por esse motivo permanecem no histórico, como qualquer cancelamento.
- Convém um índice por `venda (usuario_id, situacao)`, para localizar o pendente do cliente
  ao iniciar o checkout.

---

## D-32 — Tailwind sem DaisyUI, e sem Node
**Pendência:** — (decisão de projeto) · **Data:** 2026-08-17
> ⚠️ **Revista por D-50:** o item 2 não se cumpre — o Tailwind fica pelo CDN, sem o CLI — e
> o Alpine.js sai do MVP.

**Contexto:** o NF001 previa Tailwind CSS, DaisyUI e Alpine.js. Com a saída do Laravel
(D-30), era preciso decidir como o Tailwind entra num projeto sem Node — e reavaliar o
DaisyUI diante da identidade visual já definida para a marca.

**Decisão:**

1. **DaisyUI sai do NF001.** Fica Tailwind CSS e Alpine.js.
2. O Tailwind entra pelo **CDN** enquanto as telas são provisórias, e passa ao **executável
   avulso do Tailwind CLI** na entrega E9 — sem Node, sem `package.json`. As classes
   escritas no HTML são idênticas nos dois modos, então a troca não altera marcação.

**Alternativas descartadas:**

- *Manter o DaisyUI.* Ele fornece componentes com aparência própria — botões, cartões,
  formulários —, o que atende quem não tem identidade visual definida. A Wonner tem quatro
  telas desenhadas, com tipografia e paleta próprias; usar DaisyUI significaria sobrescrever
  quase tudo que ele oferece, trocando trabalho de escrever por trabalho de desfazer.
- *Tailwind via npm.* É o caminho padrão e o que o Laravel usava, ao custo de reintroduzir
  Node, `package.json` e `node_modules` — exatamente o tipo de dependência opaca que D-30
  se propôs a evitar.
- *Escrever o CSS à mão, sem Tailwind.* Contrariaria o NF001, que já prometia Tailwind.

**Consequências:**

- Nenhuma dependência de Node no projeto.
- Enquanto o CDN estiver em uso, há uma dependência de internet para a página aparecer
  estilizada, e um instante de conteúdo sem estilo no carregamento. Aceitável em telas de
  teste, e resolvido na E9.
- As cores da marca são escritas como valor direto nas classes (`bg-[#0f1e3d]`) até a E9,
  quando ganham nome no arquivo de tema.
- As quatro famílias tipográficas da identidade continuam vindo do Google Fonts, fora do
  Tailwind.

---

## D-33 — Cor é entidade, e a imagem pertence ao produto
**Pendência:** — (revisão de D-08) · **Data:** 2026-08-17 · **Revoga parcialmente:** D-08

**Contexto:** D-08 prendeu a galeria à variante. Ao escrever a carga de dados (E1), a
consequência ficou visível: como variante é produto + cor + tamanho, as quatro variantes
do moletom navy — P, M, G e GG — apontavam para o **mesmo arquivo**, gerando quatro linhas
para uma única fotografia. A foto depende da cor, não do tamanho.

Ao avaliar a correção, apareceu um segundo problema com a mesma raiz: a página do produto
prevista no design exibe a cor como **amostra visual**, e o código hexadecimal dessa
amostra não teria onde morar sem se repetir em cada tamanho — a mesma duplicação, num
lugar pior.

**Decisão:**

1. **`cor` passa a ser entidade própria**, com `nome`, `hex` e `hex_secundario`.
   `variante_produto.cor` (texto) vira `cor_id` com chave estrangeira.
2. **`imagem_variante` passa a `imagem_produto`**, referenciando produto **e** cor. A
   unicidade passa a ser (`produto_id`, `cor_id`, `ordem`).
3. `hex_secundario` é anulável e atende às peças bicolores — caso da jaqueta em
   creme e navy —, cuja amostra é desenhada dividida.

**Alternativas descartadas:**

- *Manter a imagem na variante.* Não quebra nada em funcionamento, mas mantém o modelo
  afirmando algo falso — que a fotografia depende do tamanho — e obrigaria o administrador
  a associar a mesma foto a quatro variantes na tela da E7.
- *Mover a imagem para o produto, com a cor como coluna de texto.* Evita a entidade nova, e
  o risco de divergência entre os dois textos seria contornado por um campo de seleção
  alimentado pelas cores já existentes. Foi descartada porque não resolve o segundo
  problema: sem entidade, o código hexadecimal da amostra não tem onde ficar.
- *Mover a imagem para o produto, sem cor alguma.* O moletom navy e o creme exibiriam a
  mesma fotografia — pior que o defeito original.

**Consequências:**

- O esquema passa de 11 para **12 tabelas**, com 12 chaves estrangeiras e 14 restrições
  `CHECK`.
- Na carga de dados, as imagens caem de 30 linhas para 10.
- A página do produto pode exibir a amostra de cor de verdade, e a galeria troca de
  fotografias ao selecionar a cor, sem recarregar a página.
- A tela de imagens da E7 fica mais simples: o administrador escolhe produto e cor, e sobe
  a foto **uma** vez.
- O cadastro de cor entra no RF012. Como as cores mudam raramente, a tela pode ser mínima.
- **O momento foi escolhido:** a mudança ocorreu antes de existir qualquer dado, quando
  custa reescrever dois arquivos. Depois da E2 custaria também as consultas da vitrine, e
  depois da E7 a tela de upload.

---

## D-34 — Sem Composer: carregamento por `require` explícito
**Pendência:** — (revisão de D-30) · **Data:** 2026-09-03 · **Revoga parcialmente:** D-30

**Contexto:** D-30 tirou o Laravel, mas preservou o Composer "apenas para carregamento
automático de classes (PSR-4)". Ao montar a estrutura do projeto ficou visível que não há
o que gerenciar: o sistema não usa nenhuma biblioteca de terceiros. Acesso a dados, senha,
sessão e upload são recursos nativos do PHP; o gateway da fase 1 é classe própria (D-06);
o frete é tabela de faixas de CEP, sem serviço externo (D-04); não há envio de e-mail
(D-14); e o Tailwind entra por CDN e depois por executável avulso, sem Node (D-32).

Um gerenciador de dependências para zero dependências deixaria de fora sua função e
manteria só o efeito colateral — o autoload —, cujo preço é o contrato PSR-4: `namespace`
em cada arquivo, `use` em cada consumidor e um passo de instalação antes de o projeto rodar.

**Decisão:**

1. **O Composer sai do projeto.** Não há `composer.json` nem `vendor/`; rodar o sistema
   exige apenas PHP e MySQL.
2. **O carregamento é por `require` explícito, em dois lugares:** `publico/index.php`
   carrega configuração, conexão, funções e modelos; `incluir/modelos.php` é a lista de
   `require`, um por modelo.
3. **Não se usa `namespace`.** Cada modelo é uma classe de nome simples — `Produto`,
   `Venda` —, usada como agrupamento de métodos estáticos.

**Alternativas descartadas:**

- *Manter o Composer só para o autoload, como D-30 decidiu.* É o padrão do PHP moderno e
  dispensa repetir `require`. O que se ganha são as doze linhas da lista de modelos; o que
  se paga é `namespace` em todos os arquivos, `use` em todos os consumidores e um passo de
  instalação no README — permanentes, enquanto o ganho é escrito uma vez. Descartada pela
  troca, não por dificuldade: PSR-4 é convenção de nomes mais um `require`, e não tem nada
  de obscuro.
- *Autoload próprio com `spl_autoload_register`.* Dispensa o Composer em cinco linhas, mas
  economiza as mesmas doze e acrescenta um mecanismo a manter.
- *Um `require` em cada página, só do que ela usa.* Carrega menos por requisição, ao custo
  de cada página ter de lembrar de suas dependências — e esquecer produz erro só naquela
  rota.

**Consequências:**

- Instalar o projeto é copiar `config-exemplo.php`, rodar o DDL e subir o `php -S`.
- Criar um modelo é acrescentar uma linha em `incluir/modelos.php` — o mesmo gesto de criar
  uma rota, que é uma linha no array `$rotas`.
- Todos os modelos carregam em toda requisição, inclusive os que a página não usa. Com doze
  arquivos pequenos o custo é irrelevante.
- Nome de classe passa a ser global: dois modelos não podem se chamar igual. Como há um por
  tabela, e as tabelas já têm nome único, não há conflito.
- **A decisão é reversível a custo baixo.** Se a fase 2 exigir o SDK de um provedor de
  pagamento, basta `composer require` e uma linha `require 'vendor/autoload.php'` no
  `index.php`: o autoload do pacote convive com os `require` do projeto, sem converter
  nenhum arquivo existente para `namespace`.
- **De D-30 permanece tudo o mais:** PHP sem framework, PDO com consultas preparadas e as
  cinco proteções explícitas. Revoga-se apenas a frase que admitia o Composer. Nenhuma das
  decisões D-01 a D-29 e D-31 a D-33 é afetada.

---

## D-35 — Chave primária composta nas relações associativas
**Pendência:** — (decisão de modelo) · **Data:** 2026-09-03

**Contexto:** três relações do esquema existem apenas para ligar duas outras —
`carrinho_item` liga usuário e variante, `venda_item` liga venda e variante, e
`imagem_produto` liga produto e cor. Todas haviam sido criadas com chave substituta `id`
mais uma restrição `UNIQUE` sobre as colunas que de fato as identificam.

Isso declarava a mesma unicidade duas vezes: uma na chave primária, que não identificava
nada do negócio, e outra na restrição, que identificava. E fazia com que os seis
relacionamentos envolvidos aparecessem como **não identificadores** no diagrama — linha
tracejada —, contrariando a convenção de modelagem em que a relação associativa recebe
chave composta pelas estrangeiras que a formam.

**Decisão:** as três relações passam a ter chave primária composta, e a coluna `id` é
removida delas:

| Relação | Chave primária |
|---|---|
| `carrinho_item` | (`usuario_id`, `variante_produto_id`) |
| `venda_item` | (`venda_id`, `variante_produto_id`) |
| `imagem_produto` | (`produto_id`, `cor_id`, `ordem`) |

Em `imagem_produto`, `ordem` completa a chave por ser o que distingue duas fotografias da
mesma galeria.

A regra que decorre disso, e que vale para o resto do esquema: **chave composta nas
associativas terminais; chave substituta em quem é referenciado.**

**Alternativas descartadas:**

- *Manter chave substituta em todas as relações* — o estado anterior. O argumento a favor
  era a uniformidade: todo modelo do sistema buscaria o registro por `id`, com o mesmo
  formato de consulta. Descartada porque a uniformidade era aparente: nenhuma das três é
  referenciada por outra tabela, de modo que nada jamais as buscaria por `id`. A coluna
  existia sem consumidor, enquanto a identificação real ficava numa restrição secundária.
- *Estender a chave composta a `variante_produto`*, que também é identificada por uma
  combinação (`produto_id`, `cor_id`, `tamanho`). Seria coerente com a mesma convenção, mas
  `variante_produto` é referenciada por `carrinho_item`, `venda_item` e `entrada_estoque`:
  cada uma passaria a carregar três colunas para apontá-la, e a chave de `venda_item`
  chegaria a quatro. O custo recai sobre as tabelas vizinhas, não sobre ela.
- *Declarar a chave composta como `UNIQUE` e manter o `id` como primária*, que é o estado
  anterior sob outro nome. Não muda o diagrama, que é justamente o que se queria corrigir.

**Consequências:**

- Seis dos doze relacionamentos passam a ser identificadores e aparecem com **linha
  contínua** no diagrama: usuário e variante para `carrinho_item`, venda e variante para
  `venda_item`, produto e cor para `imagem_produto`.
- As restrições `UNIQUE` caem de 10 para 7. A unicidade que as três garantiam passou para a
  chave primária, sem perda.
- Contagens inalteradas: 12 tabelas, 12 chaves estrangeiras, 14 restrições `CHECK`.
- Os modelos da E4 e da E5 localizam item de carrinho e item de venda por **duas colunas**,
  não por `id` — o formulário que remove um item da sacola envia usuário e variante, e não
  um identificador único. É a única mudança que o código sente.
- `pagamento` e `entrada_estoque` mantêm `id`: não são associativas. Duas entradas de
  estoque da mesma variante no mesmo dia são eventos distintos e legítimos, assim como duas
  tentativas de pagamento da mesma venda.
- A justificativa entra na seção 2.4.1 do documento, sob "Chaves primárias compostas nas
  relações associativas".

---

## D-36 — Produto e cor em relação muitos-para-muitos
**Pendência:** — (decisão de modelo) · **Data:** 2026-09-03 · **Complementa:** D-33

**Contexto:** D-33 tornou `cor` entidade própria e passou a galeria de fotografias a
depender de produto **e** cor. A consequência só ficou visível ao revisar o modelo
relacional no MySQL Workbench: `variante_produto` e `imagem_produto` carregam ambas o par
(`produto_id`, `cor_id`), e o diagrama fecha um circuito — dois caminhos ligam produto a
cor, e nada obriga os dois a concordarem.

O defeito é de **legibilidade** antes de ser de integridade. O modelo obriga a descrição
"um produto tem várias cores, várias imagens e várias variantes": três braços paralelos que
não dizem como se relacionam entre si, e que deixam sem resposta as perguntas óbvias — a
imagem é de qual cor? A cor de um produto vem da variante ou da imagem? Falta o nível
intermediário, "o produto numa cor", que existe no negócio, é nomeado no dia a dia da loja
("o hoodie navy") e não tinha tabela.

Em consequência dessa ausência, nada impedia cadastrar imagem para uma combinação sem
variante alguma — uma fotografia de cor em que a peça não é fabricada.

**Decisão:**

1. A relação entre produto e cor é **muitos-para-muitos** — um produto sai em várias cores,
   e uma cor serve a vários produtos —, resolvida na relação associativa **`produto_cor`**,
   de chave primária (`produto_id`, `cor_id`).
2. `variante_produto` passa a referenciar `produto_cor` por **chave estrangeira composta**,
   em lugar das duas chaves estrangeiras separadas. As colunas não mudam, e `tamanho`
   permanece nela.
3. `imagem_produto` idem.
4. `tamanho` permanece `ENUM` na variante, sem entidade própria.

A hierarquia do catálogo passa a ser explícita, e **`variante_produto` é `produto_cor` mais
o tamanho**:

    produto        "Hoodie Own"          nome, preço, composição
      └ produto_cor  "Hoodie Own navy"     galeria de fotografias
          └ variante   "Hoodie Own navy M"   sku, estoque

**Alternativas descartadas:**

- *Manter o modelo como está e validar a combinação na aplicação.* Fecharia o furo de
  integridade com um `WHERE` na tela de imagens, ao custo de manter o circuito no diagrama
  — isto é, sem resolver o problema principal, que é a impossibilidade de descrever o
  modelo em uma cadeia coerente.
- *Guardar o arquivo da fotografia dentro de `produto_cor`, como atributo da associação.*
  É o caso canônico de classe associativa com atributo, e dispensaria uma tabela. Descartada
  porque a chave primária (`produto_id`, `cor_id`) admite **uma** linha por combinação, logo
  uma fotografia por cor, enquanto o RF010 pede a *galeria* de imagens — a própria carga de
  demonstração já traz duas fotografias do Varsity na mesma cor.
- *Prender a galeria apenas ao produto, sem cor.* Elimina o circuito e não cria tabela, mas
  as diferentes cores exibiriam as mesmas fotografias, o que contraria o RF010, de
  prioridade essencial, e tornaria decorativa a amostra de cor da página do produto.
- *Prender a galeria à variante, revogando o item 2 do D-33.* Elimina o circuito, mas repete
  o mesmo arquivo em cada tamanho e permite que a galeria de uma cor divirja entre tamanhos
  — estado sem sentido no negócio que o esquema passaria a admitir.
- *Guardar o tamanho em `produto_cor`.* A chave passaria a (`produto_id`, `cor_id`,
  `tamanho`), que é a definição de `variante_produto`: as duas tabelas colapsariam numa só,
  o par produto-cor voltaria a repetir-se uma vez por tamanho e a fotografia perderia
  novamente onde se prender.
- *Tratar `tamanho` como entidade, à semelhança de `cor`.* A simetria é aparente: `cor` é
  entidade porque carrega o código hexadecimal e é compartilhada com a galeria, enquanto
  `tamanho` não tem atributo próprio nem é referenciado por outra relação. Além disso, o
  `ENUM` do MySQL ordena pela sequência de declaração, de modo que `ORDER BY tamanho` já
  devolve PP, P, M, G, GG, XG, U — com entidade, seria necessária uma coluna de ordenação.
- *Acrescentar atributos a `produto_cor`* (`ordem` das amostras na página, `situacao` para
  descontinuar uma cor sem apagar variantes). Ampliam o escopo sem requisito que os exija;
  a descontinuação já é atendida por `variante_produto.situacao`.

**Consequências:**

- O esquema passa de 12 para **13 tabelas**. As chaves estrangeiras permanecem **12**:
  quatro simples são substituídas por duas compostas, e duas novas ligam `produto_cor` a
  produto e a cor. As 14 restrições `CHECK` e as 7 `UNIQUE` não mudam.
- O banco passa a garantir, sem auxílio da aplicação, que variante e imagem só existam para
  uma combinação de produto e cor declarada.
- O diagrama deixa de ter circuito: produto e cor se ligam por um caminho só.
- A descrição do modelo passa a ser uma cadeia — "um produto sai em determinadas cores; cada
  produto-cor tem sua galeria e seus tamanhos; o tamanho com estoque é a variante".
- Duas relações identificadoras novas — produto e cor para `produto_cor` —, somadas às seis
  de D-35, dão **oito** relacionamentos de linha contínua no diagrama.
- A carga de demonstração ganha nove linhas, uma por combinação existente.
- Na E7, a tela de variante passa a inserir a combinação em `produto_cor` quando ela ainda
  não existir, na mesma transação, de modo que o administrador não vê um cadastro a mais; a
  tela de imagens passa a oferecer somente as cores já declaradas para aquele produto.
- Na E2, a consulta das cores de um produto lê `produto_cor` diretamente, dispensando o
  `SELECT DISTINCT` sobre `variante_produto`.
- O cadastro de Produto-Cor entra na seção 1.4.3-A, que passa a ter oito cadastros.

---

## D-37 — Controlador dividido entre o roteador e o topo da página
**Pendência:** — (decisão de arquitetura) · **Data:** 2026-09-03

**Contexto:** com a saída do Laravel, D-30 registrou que "estrutura de diretórios,
roteamento, camada de dados, validação e tratamento de erro passam a ser decisões
explícitas do projeto". A do controlador, porém, foi tomada **por construção**, ao montar o
esqueleto na E0, e nunca foi escrita. O `README` afirmava "estrutura MVC simples" sem que
houvesse pasta de controladores em lugar nenhum — uma afirmação sem lastro visível, e a
primeira pergunta de quem abre o repositório.

**Decisão:** não há camada separada de controladores. As quatro tarefas de um controlador
ficam divididas em dois lugares:

| Tarefa | Onde |
|---|---|
| Receber a requisição e resolver a rota | `publico/index.php`, pelo array `$rotas` |
| Verificar acesso | `publico/index.php`, por `protegido.php` / `protegido-admin.php` |
| Ler o formulário e chamar **uma** operação do modelo | o topo do arquivo em `publico/paginas/` |
| Definir o que a tela exibe | o próprio arquivo da página |

> ⚠️ **Esclarecido em 2026-10-05:** "chamar **uma** operação do modelo" vale para **ações que
> alteram dados** — a palavra "formulário" aponta para isso. Uma ação é um método só; se
> mexer em várias tabelas, esse método faz tudo numa transação, conforme o item 4 de D-38.
> Leituras para montar a tela podem ser várias, **nunca dentro de um laço**. A E2 mostrou que,
> lida ao pé da letra, a regra proibiria toda página de listagem: a vitrine e a página de
> produto fazem três leituras cada. A alternativa — um método por tela, como
> `Produto::paginaDeProduto()` — foi descartada por fazer o modelo conhecer a montagem das
> páginas, contra o critério de alocação de D-38.

A fronteira entre controlador e view, dentro do arquivo da página, é o `require` do
`topo.php`: **acima dele não há HTML; abaixo dele não há regra.**

São os padrões **Front Controller** (`index.php`) e **Page Controller** (cada página),
descritos por Fowler em *Patterns of Enterprise Application Architecture* — a organização
tem nome, e não é improviso.

**Alternativas descartadas:**

- *Camada separada de controladores, um arquivo por tela, com as views em pasta própria.* É
  a organização do framework abandonado, e a que se esperaria de "MVC". Descartada pelo
  mecanismo de repasse: sem *output buffering*, ou o controlador define as variáveis e
  inclui a view — e então o controlador **é** a página com outro nome, sem ganho algum —, ou
  se escreve uma função `renderizar($view, $dados)` apoiada em `extract()`, que cria
  variáveis a partir de chaves de array. Variável que aparece sem nunca ter sido escrita é
  precisamente o mecanismo invisível que D-30 e D-34 recusaram. Custo adicional: onze
  arquivos para abrigar, na maioria das telas, duas ou três linhas.
- *Controlador em classe, com um método por ação.* Depende do mesmo repasse e acrescenta
  instanciação e despacho, sem resolver nada que as duas linhas no topo da página já
  resolvam.
- *Manter a divisão como está, sem registrá-la.* Era o estado anterior. Deixava a
  arquitetura documentada apenas no `CLAUDE.md`, que é instrução para assistente e não
  justificativa acadêmica.

**Consequências:**

- Rota nova continua sendo uma linha no array `$rotas` mais um arquivo em `paginas/`.
- O que separa controlador de view é **disciplina, não estrutura**: o arquivo permite
  misturar, e só a regra "`if` sobre a requisição, nunca sobre a regra" impede.
- **Página gorda passa a ser sintoma de regra vazada do modelo**, e a correção é devolvê-la
  ao modelo — não criar uma camada onde ela possa morar confortavelmente. É o principal
  efeito prático desta decisão, e vale sobretudo para a E5.
- Lógica compartilhada por duas rotas se resolve com uma função em `funcoes.php`, não com
  herança de controlador.
- **Gatilho de revisão:** a decisão se reabre se o topo de alguma página passar de vinte
  linhas mesmo depois de as regras estarem no modelo, ou se duas rotas precisarem da mesma
  lógica de requisição.
- O `README` passa a descrever a divisão, em lugar de afirmar "MVC" sem detalhar.

---

## D-38 — Modelos: um por entidade, no padrão Table Data Gateway

**Pendência:** — (decisão de arquitetura) · **Data:** 2026-09-12 · **Complementa:** D-30, D-37

**Contexto:** D-37 decidiu onde mora o controlador; faltava dizer como se organiza a camada
de modelo. A regra "um modelo por tabela" existia desde a reconstrução em PHP, mas sem
critério declarado para as operações que tocam **mais de uma tabela** — que são a maioria,
já que quase toda consulta tem `JOIN`.

A lacuna apareceu na E2, ao escrever a página de produto: onde ficam "em que cores este
produto sai" (lê `produto_cor` e `cor`) e "que tamanhos esta cor tem" (lê
`variante_produto`)? Duas assinaturas chegaram a ser propostas — `Cor::listarPorProduto()` e
`VarianteProduto::listar($produtoId, $corId)` — **contradizendo a seção 2.3**, que já
distribui as operações próprias de cada classe. O diagrama de classes é entregável do
trabalho: código e seção 2.3 divergirem é defeito, não detalhe.

**Decisão:**

1. O padrão adotado é o **Table Data Gateway** (Fowler, *Patterns of Enterprise Application
   Architecture*): uma classe por entidade, somente métodos estáticos, todo o SQL dentro,
   devolvendo arrays simples. **Não é Active Record** — nenhum objeto representa uma linha
   nem sabe salvar-se; a classe é a porta de entrada da tabela, não a linha.
2. As classes são as da **seção 2.3**, inclusive `ProdutoCor`: ser classe associativa não a
   dispensa de modelo, porque o D-36 estabeleceu "o produto numa cor" como nível que existe
   no negócio e a 2.3 lhe atribui duas operações próprias.
3. **Critério de alocação: a operação pertence à classe sobre a qual a pergunta é feita** —
   não à classe daquilo que é devolvido. Por isso `coresDisponiveis()` é de `Produto`,
   embora devolva linhas de `cor`: a pergunta é sobre o produto.
4. Operação que **atravessa tabelas** mora na entidade **dona da regra**, e não se reparte
   entre modelos. `Venda::confirmar()`, na E5, grava o pagamento, baixa o estoque de várias
   variantes e muda a situação numa transação só, porque a regra é da venda.
5. A **seção 2.3 é a fonte dos nomes de método**. Divergência entre ela e o código corrige-se
   em um dos dois, nunca se tolera.
6. O diagrama exprime as operações sem as chaves identificadoras (`galeria()`), porque em UML
   o objeto carrega a própria identidade; o código, sem instâncias, as recebe por parâmetro
   (`ProdutoCor::galeria($produtoId, $corId)`). A frase de correspondência entra na 2.3
   quando o diagrama for redesenhado — registrado em `DG-01`.

**Alternativas descartadas:**

- *Um único modelo `Produto` com variante, cor e imagem dentro.* Mais cômodo enquanto se
  escreve a página de produto — um arquivo aberto em vez de três. Contradiz a 2.3 e, até a
  E7, faria `Produto.php` responder por quatro tabelas, somando o CRUD de variante e as
  operações de estoque. Separar depois seria retrabalho com as páginas já dependendo dos
  nomes antigos.
- *Agregados de Domain-Driven Design, com repositórios e raiz de agregado.* É o mesmo
  agrupamento da alternativa anterior, feito com rigor: `Produto` como raiz, variante e
  imagem alcançáveis só através dela. Descartada por custo de estrutura — repositórios,
  entidades sem modificadores públicos, fronteiras de agregado —, que é precisamente a
  complexidade recusada em D-30. Seu benefício real, invariantes que não podem ser violadas,
  é obtido onde importa pelo item 4.
- *Critério "o dono é a classe do que se devolve".* Proposto na discussão e descartado por
  duas falhas: poria `coresDisponiveis()` em `Cor`, contra a 2.3, e não decide nada em
  consulta com `JOIN` — `Produto::buscar()` lê `produto` e `categoria` e devolve as duas.
- *Não criar modelo para `produto_cor`, por ser associação pura.* Também proposto e
  descartado: associação pura seria uma tabela sobre a qual não se pergunta nada, e a 2.3
  lhe dá `galeria()` e `tamanhosDisponiveis()`. A decisão é **por operação, não por tabela** —
  ligação que de fato não tiver operação própria pode não receber classe.
- *Ajustar o diagrama para exibir as chaves como parâmetros.* Levaria a chave primária a
  quase toda operação de quase toda classe — `baixarEstoque(varianteId)`,
  `calcularTotal(vendaId)` —, afastando o diagrama da convenção UML e poluindo justamente o
  artefato cuja função é descrever o domínio.

**Consequências:**

- A E2 usa seis modelos: `Produto`, `Categoria`, `Cor`, `ProdutoCor`, `VarianteProduto`,
  `ImagemProduto`.
- Os nomes vêm da 2.3: `Produto::coresDisponiveis()`, `ProdutoCor::galeria()`,
  `ProdutoCor::tamanhosDisponiveis()`, `VarianteProduto::disponivel()`.
- O padrão tem nome publicado, o que dá resposta pronta a "que padrão de projeto é este?" e
  permite citar a fonte na apresentação.
- Na E5, `Venda::confirmar()` concentra a transação; nenhuma página orquestra tabelas.
- **Gatilho de revisão:** a decisão se reabre se alguma classe passar a ter operação cuja
  pergunta não seja sobre ela, ou se a 2.3 e o código divergirem por um motivo que não seja
  erro de transcrição.

---

## D-39 — Vitrine única, com a categoria aplicada como filtro

**Pendência:** — (decisão de interface) · **Data:** 2026-09-25 · **Altera:** `ENTREGAS.md` E2

**Contexto:** o plano da E2 previa "vitrine com produtos agrupados por categoria" — uma
página inicial com uma seção por categoria, cada uma listando os seus produtos. Ao começar
a entrega, o desenho em `docs/design/Homepage.dc.html` mostrou outra coisa: o bloco "Escolha
seu campo." é uma **navegação** de escolha única, com um cartão por categoria, e o bloco
"Fall Rivalry." é uma **listagem** de produtos. São duas peças distintas, não seções.

**Decisão:**

1. Uma única tela de vitrine, na rota `/`, listando todos os produtos.
2. A categoria entra como **filtro**, por parâmetro: `/?categoria=N`. As categorias vêm do
   banco e desenham a navegação; o link "Tudo" é a ausência do parâmetro.
3. Categoria inexistente **redireciona** para `/`, porque é refinamento de uma página que
   existe de qualquer modo. Contrasta com `/produto?id=N`, onde o identificador **é** o
   recurso e o inexistente devolve 404.
4. Um método só no modelo, com filtro opcional: `Produto::listar($categoria_id = null)`.

**Alternativas descartadas:**

- *Agrupar por categoria na mesma página.* Exige converter as linhas planas do banco em
  lista-dentro-de-lista no PHP — um laço de agrupamento com verificação de chave existente.
  Com seis produtos cabe; com sessenta vira um paredão sem navegação. E não corresponde ao
  desenho, que separa navegação de listagem.
- *Rota própria por categoria* (`/categoria?id=N`, com página em `paginas/`). Tornaria a
  categoria um recurso, e então o identificador inválido seria 404 em vez de redirecionamento.
  Custa uma rota e uma página a mais para exibir o mesmo conteúdo da vitrine, com o mesmo
  modelo.
- *Filtro por várias categorias ao mesmo tempo* (`WHERE categoria_id IN (?, ?)`). Nenhum
  requisito pede, e a navegação do desenho é de escolha única. Exigiria gerar os marcadores
  conforme a quantidade recebida — tentar passar `"1,2"` num único `?` devolve silenciosamente
  só a primeira categoria, sem erro algum.
- *Devolver 404 na categoria inexistente.* Coerente se a categoria fosse recurso; como é
  filtro, transformaria um parâmetro errado em beco sem saída, quando há uma leitura honesta
  disponível — "esse filtro não existe, então não há filtro".

**Consequências:**

- A página inicial **é** a vitrine; não existe tela separada de categoria.
- A URL com a categoria é compartilhável e funciona sem JavaScript.
- `Categoria::buscar()` passa a ter duas funções na página: validar o filtro e nomear o
  título e o `<title>`.
- O filtro opcional em `Produto::listar()` é o mesmo formato que a busca da E2 vai usar para
  combinar nome, cor e modelagem — filtros opcionais que se acumulam no mesmo `$valores`.
- O `ENTREGAS.md` E2 passa a descrever vitrine única com filtro, em lugar de agrupamento.

---

## D-40 — Imagens em arquivo servido pelo servidor web, com nome gerado pelo sistema

**Pendência:** — (decisão de arquitetura) · **Data:** 2026-09-25 · **Complementa:** D-33, D-36

**Contexto:** o esquema já guarda `imagem_produto.arquivo` como `VARCHAR(255)` e o
`CLAUDE.md` já aponta `publico/uploads/` como destino, mas nunca se registrou **por que**, nem
quem nomeia o arquivo, nem o que se valida ao receber. A lacuna apareceu ao escrever a
galeria da E2: o banco referencia dez arquivos e nenhum existe no disco. E ela precisa estar
fechada antes da tela de envio da E7, porque `publico/uploads/` é alcançável pela web — uma
pasta de envio sem validação, dentro da raiz do site, é execução remota de código.

**Decisão:**

1. **O banco guarda o nome; o disco guarda o arquivo.** `imagem_produto.arquivo` continua
   `VARCHAR(255)`.
2. **O servidor web entrega o arquivo diretamente**, sem passar pelo PHP:
   `<img src="/uploads/...">`. É o correto porque as imagens do catálogo são **públicas** —
   não há permissão a verificar.
3. **O nome é gerado pelo sistema**, nunca o enviado pelo navegador, no formato
   `<produto_id>-<cor_id>-<aleatório>.jpg`. O prefixo agrupa e facilita depurar; o sufixo
   aleatório garante unicidade.
4. **Validação no envio (E7)**, nesta ordem: extensão contra lista branca, verificação do
   tipo **real** do conteúdo (não o declarado), limite de tamanho, e **re-codificação** da
   imagem com redimensionamento para no máximo 1200px de largura. A re-codificação reduz o
   peso de megabytes para centenas de quilobytes **e** destrói qualquer conteúdo embutido no
   arquivo original.
5. Em produção, um `.htaccess` dentro de `uploads/` nega execução de `.php`, `.phtml` e
   `.phar` — terceira barreira, independente das duas anteriores.
6. **As dez imagens da carga de demonstração são versionadas**, com prefixo `demo-`; o que o
   administrador enviar pela E7 não é. Elas são dados de demonstração, como o `dml.sql`, e
   sem elas o repositório não sobe demonstrável em outra máquina.

   > ⚠️ **Revisto em 2026-10-05, antes de aplicado:** o prefixo `demo-` foi trocado por
   > adição forçada das dez imagens (`git add -f`), com o `.gitignore` inalterado. Arquivo já
   > rastreado não é afetado pelo `.gitignore`, então o resultado é o mesmo — demonstração
   > versionada, envios da E7 ignorados — sem renomear nada no `dml.sql` nem no banco. As
   > imagens versionadas são marcadores provisórios, a substituir pelas fotografias com o
   > mesmo nome de arquivo.
7. Todos os arquivos ficam soltos em `uploads/`, sem subpastas por produto.

**Alternativas descartadas:**

- *Guardar a imagem no banco, em coluna `BLOB`.* Ganha consistência transacional — linha e
  imagem entram e saem juntas, sem arquivo órfão — e backup único pelo `mysqldump`. Descartada
  porque cada imagem passaria a custar um processo PHP e uma leitura do MySQL, em vez de ser
  entregue pelo servidor web a custo quase nulo; porque o cache do navegador
  (`Last-Modified`, `ETag`, resposta 304) deixaria de ser automático e teria de ser escrito à
  mão; e porque mil fotografias inflariam o banco em centenas de megabytes, ocupando com
  imagem a memória que deveria estar guardando linhas.
- *Entregar o arquivo através do PHP, com a pasta fora da raiz web.* Permitiria verificar
  quem pode ver cada imagem. Descartada pelo mesmo custo por requisição, para proteger
  conteúdo que é público por definição. Seria a escolha certa para nota fiscal ou documento
  do cliente — nada disso existe no MVP.
- *Manter o nome do arquivo enviado pelo administrador.* Duas fotografias chamadas `foto.jpg`
  sobrescrevem-se; nomes com acento, espaço ou `../` viram problema de caminho; e o nome
  vindo de fora é o vetor do envio malicioso.
- *Nome derivado apenas da chave primária* (`<produto_id>-<cor_id>-<ordem>.jpg`). Elegante e
  sem colisão, mas reordenar a galeria mudaria `ordem` e obrigaria a renomear arquivos no
  disco; e substituir uma fotografia manteria o nome, fazendo o navegador continuar exibindo
  a antiga pelo cache. O sufixo aleatório resolve os dois, e a coluna `arquivo` existe
  justamente para o nome não precisar ser calculado.
- *Uma subpasta por produto.* Necessária na casa das dezenas de milhares de arquivos; com a
  escala deste trabalho, só acrescenta caminho a montar sem benefício mensurável.
- *Armazenamento de objetos com rede de distribuição* (S3 e afins). É o que se faria em
  produção real, e o servidor da aplicação nunca tocaria nas imagens. Fora do escopo: exige
  serviço pago, credenciais e uma biblioteca externa, contra D-30 e D-34.

**Consequências:**

- O desempenho não depende de quantas imagens existem, e sim de **quantas uma página
  carrega**. A consulta da galeria é busca por prefixo da chave primária — medido com
  `EXPLAIN`: `type=ref`, `key=PRIMARY`, uma linha examinada.
- O risco de lentidão na vitrine é **N+1 de consulta**, não de arquivo: buscar a capa dentro
  do laço de produtos faria uma consulta por produto. A capa deve vir em consulta única,
  casada em PHP.
- `loading="lazy"` nas imagens da vitrine, para o navegador só baixar o que está perto da
  tela.
- **Arquivo órfão é aceito.** A chave estrangeira apaga a linha em cascata, mas nada apaga o
  arquivo. A E7 deve remover o arquivo junto, e sobras eventuais não quebram nada — ocupam
  disco. É o preço de não usar `BLOB`, e está sendo pago conscientemente.
- A E7 ganha a responsabilidade de redimensionar, o que exige a extensão GD do PHP —
  disponível por padrão na maioria das instalações, a conferir antes da entrega.

---

## D-41 — Busca por texto no produto, com categoria e cor como filtros

**Pendência:** — (decisão de interface) · **Data:** 2026-10-05 · **Complementa:** D-39 ·
**Altera:** `ENTREGAS.md` E2

**Contexto:** o plano da E2 previa "busca por nome, cor, categoria, modelagem e descrição".
Havia duas leituras possíveis: uma caixa de texto que procura a palavra em todos esses
campos, ou uma caixa de texto para o produto ao lado de filtros de escolha para categoria e
cor. A medição no banco real mostrou que a primeira tem custos que não aparecem à primeira
vista.

**Decisão:**

1. A busca é **mais um filtro da vitrine**, em `/?busca=termo`, como a categoria no D-39 —
   sem rota nem página próprias.
2. O texto é procurado só em colunas da tabela `produto`: `nome`, `descricao` e `modelagem`.
3. **Categoria e cor são filtros de escolha**, desenhados a partir das listas do banco
   (`Categoria::listar()` e `Cor::listar()`), e chegam por identificador: `categoria=N` e
   `cor=N`. A cor é filtrada por
   `id IN (SELECT produto_id FROM produto_cor WHERE cor_id = ?)`.
4. Os três se combinam em qualquer mistura — `/?categoria=2&cor=1&busca=hoodie`. O `WHERE` é
   montado uma única vez, juntando as condições presentes com `implode(' AND ', ...)`.
5. Busca é `GET`. Termo vazio ou só de espaços equivale a não buscar. O termo passa por
   `escapar()` ao reaparecer na tela.
6. Cor inexistente na URL redireciona para a vitrine sem o filtro, pelo mesmo princípio do
   D-39: filtro inválido não é erro de página.

**Alternativas descartadas:**

- *Uma caixa só, procurando a palavra também no nome da categoria e da cor.* Buscar cor por
  texto obriga a juntar `produto` com `produto_cor`, e um produto com duas cores vira duas
  linhas — medido: "moletom" devolveu o Hoodie duas vezes. Resolve-se com `DISTINCT` ou
  subconsulta, mas o problema maior é de precisão: "creme" trouxe também o Varsity, cuja cor
  se chama "Creme/Navy". Com filtro de escolha, Creme e Creme/Navy são opções distintas e o
  cliente escolhe a que quer.
- *Página própria em `/busca`.* Não se combina com os filtros da vitrine sem repetir neles a
  mesma lógica, e duplica o card, o título e o estado vazio que a vitrine já tem.
- *`JOIN` com `produto_cor` e `DISTINCT` para filtrar a cor.* Mudaria o `FROM` de todo o
  `Produto::listar()` por causa de um filtro opcional. A subconsulta mantém a consulta
  principal como está e entra como mais uma condição.
- *Índice `FULLTEXT`.* `LIKE '%termo%'` não usa índice e lê a tabela inteira; com seis
  produtos é instantâneo, com dezenas de milhares seria a resposta de produção. Fora do
  escopo do MVP.

> ⚠️ **Ajustado em 2026-10-07, antes de implementado:**
>
> - A assinatura passa a `Produto::listar($filtros = [])`, com as chaves `categoria`, `cor` e
>   `busca`. Três parâmetros posicionais obrigariam chamadas como `listar(null, $cor_id,
>   null)`; com o array, cada chamada diz o que filtra, e filtro novo não muda a assinatura.
>   `isset()` trata a chave ausente e a chave com `null` da mesma forma — sem filtro.
> - Descartado um método genérico que gerasse as condições a partir de uma lista de
>   colunas: os três filtros têm formatos de SQL diferentes (igualdade, subconsulta, `LIKE`
>   em três colunas), e nome de coluna vindo de chave de array teria de ser colado na
>   consulta — o mesmo problema da lista branca. As chaves ficam escritas dentro do método.
> - Os links da vitrine são montados por `urlVitrine($categoria_id, $cor_id, $busca)`, em
>   `funcoes.php`, sobre `http_build_query()`: troca um filtro, mantém os outros, omite os
>   `null` e codifica `&` e espaço no termo buscado.
> - A caixa de busca fica no **cabeçalho**, em todas as páginas, e envia sempre para a
>   vitrine sem carregar os filtros atuais. Buscar no meio do checkout abandona a etapa,
>   o que o desenho já tolera: a reserva expira em 15 minutos (D-01) e um checkout novo
>   cancela o pendente (D-31).

**Consequências:**

- `Produto::listar($categoria_id = null, $cor_id = null, $busca = null)` — três filtros
  opcionais no mesmo formato de condição e valor em par. *(Ver o ajuste acima: a assinatura
  passou a ser um array de filtros.)*
- Os parênteses em volta dos `OR` da busca de texto são obrigatórios: no SQL o `AND` tem
  precedência, e sem eles o filtro de categoria vazaria sem erro.
- A collation `utf8mb4_unicode_ci` ignora acento e maiúscula sem código algum — medido:
  "bone" encontra "Boné", "NAVY" encontra "Navy".
- `Cor::listar()`, escrito antes de ter uso, passa a desenhar o filtro de cor.
- O `ENTREGAS.md` E2 passa a descrever busca de texto mais filtros, em lugar de busca em
  todos os campos.

---

## D-42 — Galeria com foto principal e miniaturas, por recarga, e imagem genérica de reserva

**Pendência:** — (decisão de interface) · **Data:** 2026-10-05 · **Complementa:** D-33, D-40

**Contexto:** o desenho da página de produto traz a galeria como **carrossel** — miniaturas
numeradas, setas de avanço e zoom —, o que exige JavaScript. A troca de cor já foi resolvida
por recarga, com Alpine.js anotado como melhoria adiável no `ENTREGAS.md`. Faltava decidir
como exibir mais de uma fotografia e o que mostrar quando não há fotografia. Na carga de
demonstração, só o Varsity tem duas fotos; as outras oito combinações de produto e cor têm
uma.

**Decisão:**

1. **Foto principal e miniaturas.** A principal é escolhida por parâmetro,
   `/produto?id=1&cor=5&foto=2`, em que `foto` é o `ordem` da imagem — o componente da chave
   que distingue uma fotografia da outra (D-35). Clicar numa miniatura recarrega a página.
2. A página escolhe a principal **procurando na lista já carregada** por
   `ProdutoCor::galeria()`, como faz com a cor; `foto` ausente ou inválida cai na primeira.
3. As miniaturas só aparecem com mais de uma fotografia. Trocar de cor zera a escolha da
   foto, porque o link da amostra leva só `id` e `cor`.
4. **Uma imagem genérica do site**, `publico/img/sem-imagem.jpg` ("Ops! Imagem
   indisponível."), cobre dois casos distintos: combinação sem fotografia cadastrada, que o
   PHP percebe pela galeria vazia, e fotografia cadastrada cujo arquivo sumiu do disco, que
   só o navegador perceberia ao falhar o download.
5. **`urlImagem($arquivo)`, em `incluir/funcoes.php`**, monta o endereço da imagem e devolve
   a genérica quando o nome vem vazio ou o arquivo não existe em `uploads/` — o disco é
   conferido antes de imprimir o `<img>`, sem JavaScript.
6. Toda imagem tem `alt` com produto, cor e posição ("Hoodie "Own" — Navy, foto 1 de 1"),
   que é também o que o navegador exibe se o arquivo não carregar.

**Alternativas descartadas:**

- *Carrossel do desenho, com Alpine.js.* Fiel ao desenho, mas traz JavaScript para a primeira
  versão. Fica para a mesma etapa que tirará a recarga da troca de cor, por cima do que já
  funciona sem ele.
- *Empilhar todas as fotografias, uma abaixo da outra.* Sem JavaScript e sem recarga, comum
  em lojas de moda. Preterida para manter a forma do desenho — uma foto em destaque — e
  deixar a troca para o Alpine sem mudar a estrutura da página.
- *Bloco de HTML com o aviso, em lugar de um arquivo de imagem.* Dispensaria o arquivo, mas
  só serve quando o PHP sabe que não há foto; o arquivo sumido do disco precisa de um
  endereço de imagem para colocar no `src`.
- *`Imagem::buscar()` como método de modelo.* `buscar` significa, no projeto, ir ao banco pela
  chave, e classe em `modelos/` significa SQL de uma tabela. Montar um endereço não consulta
  banco — é formatação, da mesma família de `dinheiro()`.
- *Zoom.* Fora do escopo do MVP.

**Consequências:**

- `ProdutoCor::galeria($produto_id, $cor_id = null)` — mesmo formato de
  `tamanhosDisponiveis()`, com o `$cor_id` opcional para quando o Alpine chegar.
- `publico/img/` passa a existir, versionada, para arquivos do próprio site — distinta de
  `uploads/`, que guarda fotografias de produto.
- `urlImagem()` serve à galeria agora e, depois, à capa da vitrine, ao carrinho (E4) e aos
  pedidos (E6); se a pasta mudar, muda em um lugar.
- `file_exists()` custa uma consulta ao sistema de arquivos por imagem impressa —
  irrelevante na escala do trabalho.

---

## D-43 — A validação do formulário é do modelo, não da página
**Pendência:** — (decisão de arquitetura) · **Data:** 2026-10-13 · **Complementa:** D-37, D-38

**Contexto:** D-37 fixou que o controlador fica no topo da página, sob a regra "`if` sobre a
requisição, nunca sobre a regra". Faltava dizer de que lado cai a validação de formulário —
"o campo está vazio", "o CPF não tem onze dígitos", "este e-mail já está em uso". A pergunta
ficou concreta ao planejar o cadastro da E3, o primeiro formulário que grava, e a resposta
vale também para os sete formulários de CRUD da E7.

**Decisão:** a validação inteira fica no **modelo**. A operação recebe os dados da
requisição e devolve um **array de mensagens de erro — array vazio significa sucesso**. À
página cabem três coisas: um `if` sobre o método da requisição, a chamada da operação, e um
`if` sobre o resultado.

```php
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $erros = Usuario::cadastrar($_POST);

    if (count($erros) == 0) {
        avisar('Conta criada. Entre com seu e-mail e senha.');
        redirecionar('/entrar');
    }
}
```

Havendo erros, a página os exibe e repreenche os campos com o que foi digitado.

**Alternativas descartadas:**

- *Validar na página, deixando ao modelo apenas a gravação.* É o caminho que parece natural,
  já que o formulário chega pela requisição. Descartada porque a validação **não é
  divisível**: "este CPF já está cadastrado" exige `SELECT`, e SQL na página é proibido — de
  modo que parte das regras ficaria na página e parte no modelo, sem um lugar único para
  procurar quando o formulário recusasse indevidamente. Some-se que a página passaria a ter
  uma dúzia de `if` antes da única chamada ao modelo, contrariando "cada página chama uma
  operação".
- *Classe de validação separada, com as regras declaradas por campo.* É o que os frameworks
  oferecem. Custa uma camada e um vocabulário novo — regras escritas como texto, mensagens
  indexadas por chave — para um ganho que só aparece com muitos formulários semelhantes; e
  as regras que dependem do banco continuariam fora dela.
- *Lançar exceção a cada erro encontrado.* Interrompe no primeiro, de modo que o usuário
  corrige um campo por vez, recarregando a página a cada tentativa.

**Consequências:**

- Toda operação de gravação do sistema passa a ter a mesma assinatura: recebe o array da
  requisição, devolve o array de erros.
- Regras de formato e regras que dependem do banco — unicidade de CPF e de e-mail — ficam
  lado a lado, no mesmo método.
- As mensagens são **texto corrido, não marcação**: a regra "nenhum HTML nos modelos"
  continua valendo integralmente.
- A página repreenche os campos a partir de `$_POST`, e todo valor repreenchido passa por
  `escapar()`.
- Vale para a E3 e para os sete formulários da E7.
- **No cadastro, a validação se divide em três métodos de `Usuario`**: `validarCadastro()`
  confere e limpa o formulário inteiro, devolvendo `erros` e `dados` separados; para os
  dois campos que dependem do banco, chama `validarCpf()` e `validarEmail()`, que conferem
  formato **e** duplicidade. O `cadastrar()` apenas chama o primeiro e grava — sem
  desempacotar campo por campo. A página conhece só o `cadastrar()`.
- **O cadastro revela se um e-mail ou CPF já tem conta**, ao recusar a duplicidade com
  mensagem própria. A mitigação usual — aceitar sempre e avisar o dono por e-mail —
  depende de envio de e-mail, fora do MVP (D-14). A mensagem única do login continua
  valendo: ela ainda esconde se a falha foi de senha ou de conta inativa.

---

## D-44 — Verificação de CSRF no ponto de entrada, e ação que altera estado só por POST
**Pendência:** — (decisão de arquitetura) · **Data:** 2026-10-19 · **Complementa:** D-30, D-37

**Contexto:** o token anti-CSRF é uma das cinco proteções que o D-30 tornou responsabilidade
explícita da aplicação. Ao implementá-lo na E3, ficou a escolher **onde** o token é
conferido — e, por consequência, como tratar as ações que hoje são simples links.

**Decisão:**

1. O token é gerado por `tokenCsrf()` e conferido por `tokenValido()`, ambas em
   `incluir/funcoes.php`. O token é sorteado com `random_bytes`, guardado na sessão e
   comparado com `hash_equals`, que não vaza o valor por diferença de tempo.
2. A conferência acontece **no `index.php`**, logo após o `session_start()` e antes de
   qualquer página carregar: todo `POST` sem token válido recebe 403. Cada formulário só
   precisa conter o campo escondido.
3. **Ação que altera estado é `POST`, nunca link.** O "Sair" do cabeçalho passou de link a
   formulário com botão, e `sair.php` recusa `GET`.

**Alternativas descartadas:**

- *Conferir o token em cada página que recebe formulário.* Permitiria mensagem própria e
  preservaria o que foi digitado quando o token expira. Descartada porque cada formulário
  novo precisaria lembrar da conferência — e a E7 traz sete. Esquecer uma é falha de
  segurança silenciosa; perder um formulário por inatividade é incômodo visível e raro. É o
  mesmo argumento que já pôs a verificação de acesso no `index.php` (D-37).
- *Conferir depois de carregar a página.* Uma página que desenhasse o formulário antes da
  conferência criaria o token e passaria no próprio teste.
- *Manter "Sair" como link.* Link é `GET`, e a conferência só alcança `POST`: qualquer site
  deslogaria o usuário com um `<img src="/sair">`. O dano é pequeno, mas é o exemplo
  clássico do ataque, e deixá-lo funcionando desmentiria a proteção.
- *Comparar o token com `===`.* Funciona, mas responde mais rápido quando o erro está no
  começo do valor, o que em tese permite descobri-lo por medição. `hash_equals` custa a
  mesma linha.

**Consequências:**

- Todo formulário que grava contém `<input type="hidden" name="token" value="...">` — e
  nada mais: a conferência é automática.
- Quem deixa um formulário aberto além da validade da sessão (24 minutos sem atividade, pela
  configuração padrão do PHP) e envia recebe 403 e perde o que digitou.
- Daqui em diante, toda ação que altera dados é `POST` — vale para "remover item da sacola"
  na E4 e para toda ação do painel na E7.

---

## D-45 — Estoque na sacola: aviso só quando baixo, e limite no campo
**Pendência:** — (decisão de interface) · **Data:** 2026-10-26 · **Complementa:** D-09 · **Altera:** `ENTREGAS.md` E4

**Contexto:** a regra 11 da seção 2.4.1 já previa "avisos de estoque baixo", fixando que
toda quantidade mostrada ao cliente é a **disponível**, nunca `qtd_estoque`. Faltava decidir
quando e como mostrar. A sacola da E4 só avisava diante de problema — esgotado, fora de
linha, quantidade maior que o disponível —, e nada dizia ao cliente que um item estava
perto de acabar.

**Decisão:**

1. A sacola mostra **"Últimas N unidade(s)"** quando o disponível está entre 1 e o limite
   `ESTOQUE_BAIXO`, constante de `config.php`, hoje **3**. O aviso sai de
   `CarrinhoItem::avisoEstoque()`, que devolve o texto ou vazio, no mesmo molde de
   `aviso()`. Aparece em tom neutro, e só quando não há problema: o tijolo fica reservado
   para o que impede a compra.
2. O campo de quantidade recebe `max` igual ao disponível, e o navegador barra o valor acima
   antes do envio. É conforto: a conferência que protege continua em
   `CarrinhoItem::alterarQuantidade()`.
3. O número sai de `VarianteProduto::quantidadeDisponivel()`, como manda a regra 11.

**Alternativas descartadas:**

- *Mostrar sempre o número disponível* ("4 disponíveis"). Informação completa, mas expõe a
  qualquer visitante o estoque inteiro da loja, item por item, sem ganho para quem compra
  quando há folga.
- *Só o limite no campo, sem texto.* O cliente descobriria o limite ao tentar aumentar a
  quantidade, sem saber por quê.
- *O mesmo indicador na página de produto.* Sem JavaScript, a página não sabe que tamanho foi
  marcado até o envio, e teria de mostrar um aviso por tamanho sob os botões. Fica para a
  camada de Alpine.js da E9.

**Consequências:**

- Com o disponível em zero, o `max` fica abaixo do `min` e o campo não aceita valor: o único
  caminho para o item esgotado é **Remover**, que é o que o aviso "Esgotado no momento" pede.
- Na E5, quando `quantidadeDisponivel()` passar a descontar reservas, aviso e limite
  acompanham sem alteração.

---

## D-46 — Pagamento simulado na tela do pedido, sem gateway
**Pendência:** — (mudança de escopo) · **Data:** 2026-10-26 · **Revoga:** D-06 · **Revê:** D-10 ·
**Altera:** RF008, `ENTREGAS.md` E5

**Contexto:** o D-06 previa uma interface `GatewayPagamento` com duas implementações — um
`GatewayFake` assíncrono na fase 1 e um provedor real com webhook na fase 2. Ao iniciar a E5,
dois fatos pesaram. Primeiro, a complexidade: interface e implementações intercambiáveis
são orientação a objetos que o restante do projeto não usa, já que as classes são apenas
agrupamento de métodos estáticos (D-38). Segundo, o prazo: a banca é em **1º de dezembro de
2026** e a disponibilidade para o código é de cerca de **duas horas por semana** — umas dez
horas entre esta decisão e a defesa, com quatro entregas de código ainda abertas.

**Decisão:**

1. **Não há gateway** — nem fake, nem real. O pagamento é simulado na própria tela do
   pedido, por dois botões: **aprovar** e **recusar**.
2. **A venda continua em dois tempos.** Fechar o pedido cria a venda em
   `aguardando_pagamento` e **reserva** o estoque por 15 minutos (D-01); a simulação de
   pagamento confirma ou recusa. Permanecem o pedido pendente único (D-31), a verificação
   de disponibilidade sob bloqueio (regra 10), a baixa e a mudança de situação na mesma
   transação (regra 8) e a expiração da reserva.
3. **Cada tentativa é uma linha em `pagamento`**, com método e parcelas (D-03). Uma recusa
   permite tentar de novo, e as duas tentativas ficam registradas.
4. **A idempotência passa a ser garantida pela situação do pedido:** a confirmação só age
   se a venda ainda estiver em `aguardando_pagamento`. Confirmar duas vezes baixa o estoque
   uma vez.
5. A coluna `pagamento.id_externo` **permanece no esquema, sempre nula**. Removê-la
   reabriria o DDL e os documentos que o descrevem, sem ganho para o prazo; ela fica como o
   ponto onde um provedor real se encaixaria.

**Alternativas descartadas:**

- *Manter o `GatewayFake` com interface, como no D-06.* Três conceitos novos de uma vez —
  interface, instância e polimorfismo — na entrega mais densa do projeto, para uma
  intercambialidade que, sem a fase 2, nunca seria exercida.
- *Gateway como classe de métodos estáticos.* Preservaria a separação do D-06 dentro da
  regra de complexidade, mas mantém uma camada cujo único propósito era a troca pelo
  provedor real — que deixa de existir.
- *Venda em um clique, já paga.* O mais simples: um `INSERT` e um `UPDATE`. Descartada
  porque eliminaria a reserva, a expiração, o pedido pendente único, a idempotência e a
  tabela de pagamentos — exatamente o que o projeto tem de tecnicamente defensável, e o
  critério de demonstração da E5: deixar expirar e ver o estoque voltar, recusar e tentar
  de novo.

**Consequências:**

- O **RF008** deixa de falar em confirmação "enviada pelo provedor": a confirmação é
  simulada na tela do pedido, e continua idempotente e sujeita a expiração.
- A **fase 2 do D-10** perde o provedor de pagamento e o webhook; restam hospedagem com
  HTTPS e o teste ao vivo.
- Saem da E5 o `GatewayFake` e a ação compartilhada com o webhook. A verificação "disparar a
  confirmação duas vezes" continua valendo, agora pela situação do pedido.
- Na banca, a pergunta "e o pagamento real?" tem resposta: o esquema já tem o lugar
  (`id_externo`), e a fronteira entre pedido e cobrança está no método de confirmação — é
  ali que um provedor se ligaria.

---

## D-47 — Comportamento do checkout
**Pendência:** — (decisão de comportamento e de implementação) · **Data:** 2026-10-26 ·
**Complementa:** D-01, D-31, D-46 · **Altera:** `ENTREGAS.md` E2 e E5 ·
**Revista por:** D-53 (o botão de desistir do pedido, aqui descartado, entra)

**Contexto:** com o gateway retirado (D-46), faltava fixar como o checkout se comporta em
cada momento — fechar, pagar, recusar, expirar — e como a reserva entra na conta do
disponível sem que dois clientes reservem a mesma peça.

**Decisão:**

1. **Fechar o pedido** exige sacola não vazia, cada item com a quantidade disponível e CEP do
   cadastro com faixa de frete. **Um item com problema bloqueia o pedido inteiro.** O
   endereço de entrega é sempre o do cadastro, copiado para a venda.
2. **Um pedido não pago por cliente**, venha o novo pedido de onde vier: fechar outro cancela
   o anterior (D-31). Voltar à sacola pelo link "Alterar pedido" não cancela nada.
3. **A recusa não renova o prazo** da reserva: recusar de propósito não pode servir para
   segurar uma peça indefinidamente.
4. **Parcelas só no crédito**, com o campo escondido por CSS (`peer`) fora dele. Como campo
   escondido continua sendo enviado, o servidor força 1 parcela fora do crédito.
5. **Aprovado o pagamento, a sacola perde o que foi comprado**: para cada item do pedido,
   subtrai-se a quantidade comprada, e a linha sai se chegar a zero. O que foi acrescentado
   depois de fechar o pedido permanece.
6. **A reserva conta só contra os outros clientes.** A sacola, a página de produto e a
   conferência ao alterar quantidade descontam as reservas de terceiros, não as do próprio
   cliente.
7. **Expiração sem script.** A reserva vencida deixa de contar no mesmo instante, porque a
   conta do disponível só considera reserva com prazo vigente. O pedido é marcado `expirado`
   ao abrir o próximo pedido (`Venda::expirarVencidas()`), e a tela do pedido já trata o
   vencido como inexistente.
8. **Horário fixo no lugar do cronômetro**: "suas peças estão reservadas até 14:32". O
   relógio que corre exige JavaScript e fica para a camada de Alpine.js da E9.
9. **A trava antes da contagem.** O checkout lê a sacola com `SELECT ... FOR UPDATE` (regra
   10) e só **depois**, em outra consulta, conta as reservas; usuário e frete são lidos
   antes da transação. No nível de isolamento padrão do MySQL, as leituras comuns de uma
   transação usam uma "foto" do banco tirada na primeira delas — e ela precisa ser de
   depois da trava, para enxergar a reserva de quem fechou o pedido imediatamente antes.
10. **Operação grande vira orquestrador.** `Venda::abrirCheckout()` e `Venda::confirmar()`
    só chamam passos com nome, cada um com uma tarefa. Os passos usam a mesma conexão
    (`conexao()` devolve sempre o mesmo PDO), e por isso participam da mesma transação.
    `confirmar()` mora em `Venda`, e não em `Pagamento`, porque altera quatro tabelas (D-38).

**Alternativas descartadas:**

- *Fechar o pedido só com os itens disponíveis.* Surpreende quem não leu a mensagem: o
  cliente pagaria um pedido diferente do que montou.
- *Botão "desistir do pedido".* O D-01 prevê o cancelamento explícito, mas sem ele a reserva
  se solta sozinha no prazo; e fechar outro pedido já cancela o anterior.
- *Apagar a linha inteira da sacola na compra.* Jogaria fora a quantidade que o cliente
  acrescentou depois de fechar o pedido.
- *Rotina de expiração agendada.* Exigiria configurar o agendador de tarefas em cada máquina
  de desenvolvimento, para um efeito que a consulta já produz sozinha.
- *Contar as reservas na mesma consulta da trava*, numa subconsulta. Mais curto, mas a
  subconsulta é leitura comum e poderia usar a "foto" anterior à trava — o bloqueio deixaria
  de impedir a reserva dupla justamente quando ela importa.
- *Listar na tela as tentativas recusadas.* O critério da E5 é que fiquem registradas; isso
  se confere no banco.

**Consequências:**

- A regra 5 passou a viver em `VarianteProduto::sqlReservado()`, um trecho de SQL usado por
  quatro consultas. A nota da E2 que dizia que só `quantidadeDisponivel()` mudaria estava
  errada: mudaram também as consultas que o alimentam.
- A E6 precisa chamar `Venda::expirarVencidas()` antes de listar os pedidos, senão mostra
  como "aguardando" um pedido já vencido.
- Pedido aberto às 23h55 vence às 00h10: o horário fixo não traz a data, o que é aceitável
  numa janela de 15 minutos.

---

## D-48 — Painel enxuto, e só fica na loja o que tem variante ativa
**Pendência:** — (mudança de escopo e decisão de comportamento) · **Data:** 2026-11-04 ·
**Revê:** RF009, RF012 · **Complementa:** D-40, D-43 · **Altera:** `ENTREGAS.md` E7

**Contexto:** a E7 é a maior entrega restante. O RF012 pede incluir, alterar, excluir e
pesquisar para sete cadastros, e o RF009 o cadastro de faixas de frete com a regra de não
sobreposição. Com a banca em 1º/12 e cerca de duas horas semanais de código (o mesmo
motivo do D-46), e com a E8 ainda devendo as consultas de relatório de que depende a
seção 4.4, o painel completo não cabia. Ao planejar a entrega apareceu também uma lacuna
de comportamento: produto não tem situação — só a variante tem — e a vitrine mostrava
produto sem nenhuma variante ativa, inclusive o recém-cadastrado, cuja página quebrava.

**Decisão:**

1. **O painel cobre** produto, variante, entrada de estoque (RF016), fotos, categoria e cor.
2. **Ficam fora do MVP:** a pesquisa (as listas têm poucas linhas e cabem inteiras na
   tela); reordenar fotos (a ordem é a do envio); o cadastro de faixas de frete e a regra 3
   (a carga de dados cobre de `01000000` a `99999999`); e o cadastro de usuários (o cliente
   se cadastra sozinho; papel e situação são mantidos pelo banco).
3. **Só aparece na loja o produto com pelo menos uma variante ativa**, e a página do
   produto mostra só as cores com variante ativa; sem nenhuma, responde 404. "Inativar um
   produto" passa a ser inativar as variantes dele.
4. **A exclusão é conferida antes pelo modelo**, que devolve a mensagem; a restrição
   `RESTRICT` do banco continua como segunda barreira.
5. **Excluir variante** só funciona sem venda e sem entrada de estoque — a cadastrada por
   engano. **Excluir produto** só funciona sem variantes, e leva junto as combinações
   produto-cor e as fotos, inclusive os arquivos. Categoria e cor só saem se ninguém as usa.
6. **`Produto::incluir()` devolve `erros` e `id`** — exceção ao D-43 —, para a tela seguir
   direto para a edição do produto recém-criado, onde se cadastram as variantes.
7. **Fotos de até `IMAGEM_MAX_MB` (2 MB)**, o mesmo limite do `upload_max_filesize` do
   `php.ini` usado em desenvolvimento.

**Alternativas descartadas:**

- *O painel completo do RF012.* Não cabia no prazo junto com a E8, e os quatro cortes têm
  cobertura: a lista inteira faz o papel da pesquisa, a carga de dados cobre o frete, o
  autocadastro cobre os usuários, e excluir e reenviar a foto substitui reordenar.
- *Deixar o banco recusar a exclusão e capturar o erro (`try`/`catch`).* Fiel ao "o banco
  recusa" do critério original, mas traz um conceito novo para o que o padrão do D-43 já
  resolve: conferir e devolver a mensagem.
- *Excluir o produto em cascata, com variantes, entradas de estoque e vendas.* Apagaria o
  histórico de estoque e quebraria pedidos; inativar tira da loja sem apagar nada.
- *Voltar à lista depois de criar o produto*, mantendo o D-43 sem exceção. Mais um clique
  em todo cadastro, para chegar à tela onde o produto de fato fica completo.
- *Subir o limite do `php.ini` para fotos de celular.* É configuração de máquina, a repetir
  em cada ambiente; fica para quando a hospedagem for definida.

**Consequências:**

- O **RF009** e o **RF012** foram revistos no `TCC.md` para o que o MVP entrega.
- O critério da E7 passa a "o sistema recusa, e a mensagem explica que se deve inativar; o
  banco é a segunda barreira".
- Arquivo acima do `post_max_size` (8 MB) faz o PHP descartar o formulário inteiro,
  inclusive o token, e a resposta é 403 sem explicação. Sem JavaScript não há como avisar
  antes — limitação conhecida. *Corrigido em 2026-11-23: o `index.php` reconhece o envio
  descartado (POST com conteúdo e `$_POST` e `$_FILES` vazios) antes da verificação de CSRF
  e mostra a página 413, com o limite de foto. Avisar antes do envio continua impossível sem
  JavaScript.*
- A foto PNG é re-codificada como JPEG (D-40): áreas transparentes ficam pretas. Para foto
  de produto, aceitável.
- O `ENTREGAS.md` registra a E7 com o escopo desta decisão.

---

## D-49 — Expedição, cancelamento e relatórios
**Pendência:** — (decisão de comportamento) · **Data:** 2026-11-23 ·
**Complementa:** D-12, D-17, D-18 · **Exceção a:** D-38 · **Altera:** `ENTREGAS.md` E8

**Contexto:** a E8 põe em código a expedição do D-12, as ocorrências do D-18 e os cinco
relatórios do D-17. Três lacunas apareceram. O D-18 deixa ao administrador a reentrada da
peça **devolvida**, mas não diz nada do pedido **cancelado antes do envio**, cujas peças
nunca saíram da loja. A regra 1 do D-17 exclui `aguardando_pagamento`, `expirado` e
`cancelado`, e é omissa quanto a `devolvido` e ao pagamento `estornado`. E "Meus pedidos"
escondia todo pedido `cancelado`, porque até aqui só o D-31 cancelava — a tentativa trocada
por outra —, enquanto o cancelamento do D-18 é de uma compra paga.

**Decisão:**

1. **Fila em `/admin/pedidos`**, por etapa e do mais antigo ao mais recente: *A separar*
   (`pago`), *A enviar* (`separado`), *Enviados* e *Entregues*. Ficam fora os pedidos nunca
   pagos e os encerrados (`cancelado`, `devolvido`); os entregues ficam porque é deles que
   parte a devolução. Itens e endereço num bloco `<details>`, que abre sem JavaScript.
2. **Uma ação por etapa:** *Separar*; *Enviar*, com o código de rastreio (até 50
   caracteres) e a data de envio gravada pelo sistema; *Marcar como entregue*. O `UPDATE`
   confere a situação atual (`AND situacao = ?`): um clique repetido não muda nada.
3. **Cancelar** (pedido pago ou separado) e **Registrar devolução** (enviado ou entregue)
   ficam à parte das ações de etapa, em tijolo. Cada um é uma transação que muda o pedido e
   registra o pagamento como `estornado`, com o pedido travado (`FOR UPDATE`) antes de
   conferir a situação. O estorno em si é feito fora do sistema (D-18).
4. **No cancelamento, as peças voltam ao estoque sozinhas**: uma entrada de estoque `ajuste`
   por item, com a observação "Cancelamento do pedido nº X", na mesma transação. Na
   devolução, não — a reentrada continua decisão do administrador (D-18, item 4).
5. **Complemento à regra 1 do D-17:** contam como venda só `pago`, `separado`, `enviado` e
   `entregue`; `devolvido` também sai. "Pagamentos Recebidos" conta só pagamento
   `aprovado`; o `estornado` sai. A lista de situações vive num lugar só,
   `Venda::sqlVendida()`, usada pela fila e pelos relatórios.
6. **Os cinco relatórios ficam na classe `Relatorio`**, exceção ao "um modelo por tabela"
   do D-38: cada relatório cruza várias tabelas e não pertence a nenhuma delas, e o arquivo
   é também o conteúdo da seção 4.4. Em "Vendas por Cliente" o valor do pedido é itens +
   frete; em "Produtos Vendidos" a receita é só dos itens.
7. **"Meus pedidos" mostra o cancelado que tem pagamento estornado** — o cancelado pelo
   administrador. O cancelado pelo D-31 continua oculto, como o expirado.
8. **Sem filtro de período** nos relatórios: mostram todo o histórico, e "Pagamentos
   Recebidos" já agrupa por mês.

**Alternativas descartadas:**

- *Reposição manual também no cancelamento*, pela entrada de estoque, como na devolução. A
  peça cancelada antes do envio nunca saiu da prateleira: exigir o lançamento deixaria o
  estoque errado — e o produto indisponível na loja — até alguém lembrar.
- *Contar `devolvido` como venda.* O dinheiro voltou ao cliente, e o relatório de vendas
  passaria a divergir do de pagamentos.
- *Espalhar as consultas pelos modelos das tabelas* (Usuario, Produto, VarianteProduto,
  Pagamento), fiel ao D-38. "Vendas por Cliente" não é do usuário nem da venda; espalhadas,
  as cinco perderiam o lugar único que a seção 4.4 cita.
- *Uma situação nova no ENUM para o cancelamento de compra paga* (`desistido`, por exemplo).
  Mexeria no esquema, no `CHECK` e na tabela do D-18 para distinguir o que o pagamento
  estornado já distingue.
- *Escrever a lista de situações por extenso em cada consulta.* Cada SQL ficaria inteira
  para ler, mas a regra se repetiria em seis lugares.
- *Pedir confirmação ("tem certeza?") antes de cancelar.* Sem JavaScript, exigiria uma tela
  intermediária; separar e destacar o botão resolve o clique por engano mais barato.
- *Filtro de período.* Formulário e datas em todas as consultas, para uma loja com poucos
  meses de histórico.

**Consequências:**

- `Venda::rotuloSituacao()` ganha "Cancelado".
- O cancelamento fica no histórico do estoque, pela observação da entrada; a devolução só
  aparece nele quando o administrador lança a reentrada.
- Continua sem log de quem cancelou ou devolveu — vale a consequência do D-12.
- "Pagamentos Recebidos" agrupa o mês pelo texto `2026-11` (`DATE_FORMAT`), que com o ano na
  frente também ordena certo.
- A seção 4.4 (`DOC-04`) sai de `incluir/modelos/Relatorio.php`.

---

## D-50 — Acabamento em camadas, sem JavaScript, e só o que o sistema entrega
**Pendência:** DS-01 · **Data:** 2026-11-23 · **Revê:** D-32 (item 2), NF001 ·
**Altera:** `ENTREGAS.md` E9

**Contexto:** a E9 previa traduzir as quatro telas desenhadas (homepage, produto, checkout e
sobre), aplicando antes as correções do DS-01; uma camada de Alpine.js (troca de cor sem
recarga, cronômetro, carrossel, entrar em janela); e trocar o Tailwind do CDN pelo
executável do Tailwind CLI (D-32). A oito dias da banca, com cerca de duas horas semanais
de código — o mesmo motivo do D-46 e do D-48 —, não cabia tudo. Os desenhos, além disso,
são anteriores aos cortes de escopo: mostram drop com contagem regressiva, frete grátis,
cupom, selos de desconto e de novidade, newsletter e PT/EN, recursos que o sistema não
tem. E o painel, funcional desde a E7 e a E8, nunca passou por acabamento.

**Decisão:**

1. **Acabamento em cinco camadas**, uma área do sistema por vez: base, loja, compra,
   painel e conta. Em cada uma, o desenho é comparado com o que o sistema entrega, e fica
   só o que existe de fato.
2. **Nada do desenho que prometa recurso inexistente:** sem faixa de anúncio, selo de
   desconto ou de novidade, contagem de drop, cupom, favoritos, newsletter, PT/EN, Drops,
   Lookbook e Sobre no menu, coluna Ajuda, redes sociais e CNPJ fictício. A frase da marca
   perde o "Drop a drop.".
3. **Alpine.js sai do MVP**: a loja continua funcionando inteira por recarga. Os quatro
   usos previstos ficam como estão — troca de cor por recarga (E2), horário fixo da reserva
   (D-47), galeria com miniaturas (D-42) e entrar em página própria.
4. **A página Sobre não é feita.**
5. **O DS-01 fecha sem editar os `.dc.html`**: a tradução, feita agora, deixa de fora o que
   foi cortado. Os arquivos ficam como referência histórica da identidade visual.
6. **O Tailwind continua pelo CDN.** Na banca, a rede da sala é testada antes, com o celular
   como roteador de reserva.
7. **Classes da casa** — `.botao`, `.botao-contorno`, `.campo` e `.aviso` —, no `<style>` do
   `topo.php`, ao lado de `.titulo` e `.rotulo`. Definem cor, fonte e espaçamento; a página
   acrescenta só posição e largura. Cada tela passa a usá-las quando a camada dela chega.
8. **Largura por tipo de tela:** larga (`max-w-6xl`) por padrão, para a loja e o painel;
   estreita (`max-w-3xl`) quando a página define `$estreita = true` antes do topo.
9. **A foto do card de produto** é a principal (`ordem` 1) de uma cor à venda: a cor
   filtrada na vitrine, se houver; senão, a primeira em ordem alfabética, que é a cor com
   que a página do produto abre. O link do card abre o produto nessa cor. A regra fica em
   `Produto::sqlCorDoCard()`, e a foto vem pelo mesmo `LEFT JOIN` da sacola e dos pedidos,
   numa consulta só para a vitrine inteira.
10. **"Mais em <categoria>" sem o próprio produto, até quatro** — item da fase 3 (D-10)
    antecipado, porque o acabamento passa por essa tela e um produto sugerindo a si mesmo
    destoa na demonstração. Custa um método curto, `Produto::relacionados()`.
11. **Capa, faixa e manifesto só na vitrine inicial**, sem filtro nem busca. A capa é só
    tipografia — as fotos dos banners não foram geradas — e ocupa a largura do conteúdo.
12. **O frete aparece na sacola**, pelo mesmo cálculo do fechamento (`FaixaFrete::calcularPara()`
    com o CEP do cadastro), e o total da sacola já o inclui. Sem faixa para o CEP, a sacola
    avisa e mostra o total só dos itens; o botão "Fechar pedido" continua, e quem recusa é o
    `Venda::abrirCheckout()`. O resumo vem do modelo: `CarrinhoItem::resumo()` na sacola e
    `Venda::resumo()` na tela do pedido.
13. **Indicadores no topo do painel** — vendido, pedidos, ticket médio, variantes com
    estoque baixo e pedidos a separar. Os quatro primeiros são somados das linhas que os
    relatórios já trazem (`Relatorio::indicadores()`), sem consulta nova; "a separar" vem
    de um `COUNT` próprio (`Venda::contarASeparar()`), porque os relatórios não olham a
    fila, e leva à fila. A fila ganha contadores por etapa, e a lista de produtos do painel,
    a miniatura pela mesma regra do card da loja.

**Alternativas descartadas:**

- *Traduzir os desenhos inteiros, como estão.* Reproduziria recursos cortados: a banca
  perguntaria pelo cupom que aparece na tela e não funciona.
- *Manter o visual simples, sem traduzir os desenhos.* Considerado e recusado: um visual
  agradável pesa na apresentação, e o painel, mostrado na demonstração da E8, estava cru.
- *Corrigir antes os `.dc.html`, como o DS-01 previa.* Trabalho num arquivo que não é código
  nem documento entregue, para evitar um engano que a tradução atenta já evita.
- *Manter o Alpine para algum dos quatro usos.* Cada um traz conceito novo (diretivas,
  estado no navegador) para uma melhoria de conforto; e a loja sem JavaScript é uma
  propriedade defensável, não uma falta.
- *Tailwind CLI.* Resolve o estilo sem internet, mas as fontes continuam vindo do Google; o
  roteador do celular cobre os dois.
- *Manter as classes do Tailwind repetidas em cada tela.* Nenhum passo novo, mas o mesmo
  botão escrito em cerca de vinte lugares sai do padrão a cada ajuste.
- *Favicon com o emblema.* A banca não vê.
- *Buscar a foto do card com `ProdutoCor::galeria()` e `coresDisponiveis()`, que já
  existem.* Respondem um produto por vez: na vitrine seriam duas consultas por card, dentro
  do laço — o que o D-37 proíbe.
- *Foto do card pela menor entre as fotos do produto (`MIN(arquivo)`).* Uma linha de SQL,
  mas a cor sai da ordem do nome do arquivo: pode mostrar cor fora da loja (D-48) e não
  acompanha o filtro.
- *Capa de ponta a ponta da tela.* Exige sair da largura do conteúdo com um truque de CSS
  que, no Windows, cria rolagem lateral.
- *Gráficos de biblioteca no painel (Chart.js).* É JavaScript, cortado no item 3; a barra
  de "Vendas por tamanho" é um `<div>` com a largura do percentual.
- *A fila em quatro colunas lado a lado.* Em cerca de 280 px por coluna, o campo de
  rastreio não cabe.
- *Na sacola, só a frase "o frete é calculado no fechamento".* Escondia do cliente um valor
  que o sistema já sabe calcular — a sacola exige login, e o CEP está no cadastro —, e o CEP
  fora da área só aparecia no clique de fechar.

**Consequências:**

- O NF001 foi revisto no `TCC.md`: Tailwind, sem Alpine.
- O item 2 do D-32 (CDN trocado pelo CLI na E9) não se cumpre; a consequência "dependência
  de internet" permanece.
- Classe da casa é CSS comum e vale por cima do Tailwind: se a página repetir cor ou
  espaçamento num elemento `.botao`, o da classe ganha.
- O DS-01 sai do `PENDENCIAS.md`.
- As fotos de produto da demonstração foram trocadas pelas novas, convertidas com o mesmo
  tratamento do D-40 e com os mesmos nomes: o `dml.sql` não muda.
- A condição "cor à venda" (variante ativa) passa a aparecer em três consultas — o filtro
  do `listar()`, o `coresDisponiveis()` e o `sqlCorDoCard()`. Juntá-las num pedaço só fica
  para depois, para não mexer agora em consulta que funciona.
- O "ou até N×" da sacola é calculado sobre o total com frete — o mesmo valor que o
  checkout parcela —, então a sacola nunca promete mais parcelas do que o checkout permite.

---

## D-51 — Minha conta: o cliente altera os próprios dados, e o CEP sem entrega é barrado só na compra
**Pendência:** — (achado da revisão de 25/11) · **Data:** 2026-11-25 ·
**Complementa:** D-04, D-22, D-47 · **Altera:** `ENTREGAS.md` (E11)

**Contexto:** a revisão de 25/11 encontrou um cliente sem saída. Cadastrado com um CEP que
nenhuma faixa de frete atende, ele monta a sacola, mas o fechamento recusa o pedido (D-47,
item 1) e não há tela para corrigir o CEP. O cadastro só confere o formato — 8 dígitos —, e
nenhuma decisão previa que o cliente alterasse os próprios dados, embora o RF001 prometa o
acesso do usuário "aos seus respectivos dados" e a LGPD (art. 18, III) dê ao titular o direito
de corrigir dado desatualizado.

**Decisão:**

1. **Tela "Minha conta" (`/conta`)**, com login. O cliente altera nome, telefone e endereço
   (CEP, endereço, número, complemento, cidade e UF). CPF e e-mail aparecem, mas não se
   alteram. **No topo, a conta é um ícone só**, no lugar do link "Loja", que repetia o
   emblema central — este já leva à vitrine. O nome "Minha conta" fica no `aria-label`, para
   o leitor de tela, e o traço fica tijolo no hover. **"Entrar" e "Sair" saem do topo:** sem
   login, o mesmo ícone leva à tela de entrar, pela verificação que a rota já tem, e o login
   devolve a pessoa a Minha conta; com login, o "Sair" fica na própria Minha conta.
2. **O cadastro continua conferindo só o formato do CEP.** Se a loja entrega nele, quem
   responde é a sacola, que já mostra o aviso (D-50, item 12), e o fechamento do pedido, que
   recusa (D-47, item 1) — os dois momentos em que o CEP de fato importa. O aviso da sacola
   ganha o link para Minha conta.
3. **Pedido já fechado não muda** com a alteração: o endereço é o copiado no fechamento
   (D-22). A tela avisa que o endereço novo vale para os próximos pedidos.
4. **Uma regra, um lugar.** Os campos comuns ao cadastro e à alteração são conferidos por
   `Usuario::validarDados()`; o `validarCadastro()` o chama e acrescenta CPF, e-mail, senha e
   termos. A caixa de endereço dos dois formulários é um arquivo só,
   `incluir/formulario-endereco.php`.
5. **A conta alterada é sempre a da sessão**: o `id` vem de `$_SESSION`, nunca do formulário,
   e ninguém altera a conta de outro mudando um campo escondido.

**Alternativas descartadas:**

- *Recusar no cadastro o CEP sem faixa de frete.* Foi a primeira proposta. Prenderia a conta
  à tabela de faixas do dia do cadastro, e a conta não serve só para comprar. Avisar no
  momento em que o CEP importa é mais próximo do que acontece numa loja real.
- *Restrição no banco para o CEP.* O `CHECK` não consulta outra tabela; seria preciso um
  gatilho (*trigger*) — regra escondida fora dos modelos.
- *Alterar também o e-mail.* É o login; exigiria conferir que nenhuma outra conta usa o novo,
  excluída a própria. Cortado pelo prazo.
- *Trocar a senha.* Outro formulário, com senha atual, nova e confirmação. Cortado pelo prazo;
  a perda de senha continua coberta pelo D-15.
- *Alterar o CPF.* Identifica o comprador para responsabilização (RF001) e não muda.
- *Copiar a caixa de endereço na página nova.* Nenhum arquivo a mais, mas as mesmas cerca de
  60 linhas em dois lugares, que deixariam de ser iguais no primeiro ajuste.
- *"Minha conta" em texto, entre os links da direita.* Foi a primeira versão. A coluna da
  direita já tinha pedidos, painel, sair e sacola, enquanto o "Loja" da esquerda repetia o
  emblema.
- *Ícone com texto, e "Entrar" no lugar dele sem login.* O ícone sozinho deixa o topo mais
  limpo; e o caminho sem login já existe — a rota exige login e manda para a tela de
  entrar —, sem um `if` a mais no topo.
- *Manter "Entrar" e "Sair" no topo, ao lado do ícone.* Seriam duas portas para o mesmo
  lugar: o ícone já é a entrada da conta, com ou sem login, e sair é ação da conta.

**Consequências:**

- `Usuario::buscar()` passa a trazer CPF, telefone e e-mail; o checkout continua usando só
  nome e endereço.
- As mensagens de erro do cadastro mudam de ordem: as de telefone, CEP e estado, conferidas
  pelo `validarDados()`, vêm antes das de CPF e e-mail. O texto de cada uma não muda.
- `alterar()` é operação de cadastro, já prevista para toda classe na seção 2.3 do `TCC.md`:
  a tabela de operações próprias não muda.
- Quem já está com CEP fora da área sai do impasse sozinho, pela tela nova.
- O "Sair" que o D-44 transformou em formulário `POST` só muda de lugar, do cabeçalho para
  Minha conta: continua `POST`, com o token, e o `sair.php` não muda. Na página, é um
  formulário à parte do de alteração, porque o HTML não aceita formulário dentro de outro.

---

## D-52 — O cliente é avisado de que troca e devolução são pelo atendimento
**Pendência:** — (achado da revisão de 25/11) · **Data:** 2026-11-25 ·
**Complementa:** D-18 · **Altera:** `ENTREGAS.md` (E12)

**Contexto:** o D-18 manda o pedido de devolução para um "canal de atendimento", fora do
sistema, e o administrador o registra. Mas o site não informava canal nenhum: nem no rodapé,
nem nos pedidos. O texto "Envio & Devolução" do produto dava o prazo, sem dizer com quem
falar. A revisão de 25/11 também propôs trocar o contorno por autosserviço; o D-18 foi
mantido (ver a nota de revisão dele), e ficou esta falha para corrigir.

**Decisão:**

1. **O canal é um e-mail**, `ATENDIMENTO_EMAIL` no `config.php`. O sistema só mostra o
   endereço, num link `mailto:` que abre o programa de e-mail do cliente; não envia nada
   (D-14).
2. **O rodapé ganha a coluna "Atendimento"**, em todas as páginas: o e-mail e o prazo de
   trocas e devoluções.
3. **Meus pedidos avisa nos pedidos enviados e entregues**: para devolver, escrever ao
   atendimento dentro do prazo, com o número do pedido.
4. **O prazo vem de `ARREPENDIMENTO_DIAS`**, a constante do D-18 que até aqui não era usada.

**Alternativas descartadas:**

- *Autosserviço: o cliente pede pela conta e o administrador confirma, com o estoque reposto
  na confirmação.* Foi a proposta da revisão. Revogaria os itens 2 e 4 do D-18 e mudaria o
  esquema — uma situação nova, `devolucao_solicitada`, e a data de entrega gravada —, a
  poucos dias da banca. E o gargalo continua sendo a conferência física da peça, que o
  sistema não encurta (D-18).
- *Gravar a data de entrega, para o administrador conferir o prazo.* Uma coluna e um passo a
  mais na expedição; a data de recebimento já está no rastreio da transportadora, cujo
  código o pedido guarda.
- *Telefone ou WhatsApp.* Exigiria inventar um número; o e-mail basta.
- *O aviso só no texto "Envio & Devolução" do produto.* É conteúdo que o administrador edita,
  e o cliente que quer devolver procura no pedido, não no produto.

**Consequências:**

- Nova constante no `config.php`, sem a qual o rodapé de todas as páginas quebra: entra
  também no `config-exemplo.php`.
- A regra "Arrependimento e devolução" da seção 1.5 do `TCC.md` diz onde o cliente encontra
  o canal.
- O sistema continua sem conferir o prazo: quem confere é o administrador, pelo rastreio
  (D-18).

---

## D-53 — O cliente cancela o próprio pedido que ainda não pagou
**Pendência:** — (achado da revisão de 26/11) · **Data:** 2026-11-26 ·
**Revê:** D-47 (alternativa "botão desistir do pedido"), D-18 (o "caso trivial" do
autosserviço) · **Altera:** `ENTREGAS.md` (E13)

**Contexto:** o D-01 previa duas formas de soltar a reserva: o fim da janela sem
confirmação, ou o cancelamento explícito. Só a primeira foi feita. O D-47 descartou o botão
de desistir, e o D-18 tratou o pedido não pago como caso trivial, porque um botão
"economizaria minutos de espera a quem já desistiu de comprar". A revisão de 26/11 mostrou o
que esse argumento deixava de fora: a reserva tira as peças da loja para **os outros
clientes**. Com o Varsity M, que tem uma unidade na carga, quem desiste prende a única peça
por até 15 minutos sem comprá-la — e o cliente não tinha como desistir, só esperar ou fechar
outro pedido.

**Decisão:**

1. **Só o pedido aguardando pagamento.** O pedido pago continua cancelado pelo atendimento
   e registrado pelo administrador (D-18, D-52).
2. **O botão "Cancelar pedido" fica na tela do pedido** (`/checkout`), abaixo do horário da
   reserva, em tijolo e longe dos botões de pagamento, como o cancelamento do painel. É
   `POST`, com o token (D-44).
3. **`Venda::desistir()` trava o pedido pendente antes de cancelar**, com o mesmo
   `travarPendente()` do pagamento: se o cliente aprova numa aba e cancela em outra, uma
   espera a outra, e a segunda não acha mais o pedido aguardando. O cancelamento é o
   `cancelarPendente()` que o D-31 já usava.
4. **As peças continuam na sacola** (D-47, item 5), e a página volta para ela com o aviso.
   A reserva se solta na hora, porque a conta do disponível só considera pedido aguardando
   (regra 5).
5. **O pedido cancelado some de Meus pedidos**, como o cancelado pelo D-31: foi tentativa,
   não compra (D-49, item 7).

**Alternativas descartadas:**

- *Manter só a expiração* (D-47). É a decisão revista: o motivo era o tempo de quem desistiu,
  e o custo real é a peça presa para os outros.
- *Conferir com `pendente()` e cancelar, sem transação.* Três linhas a menos; mas, se o
  pagamento for aprovado em outra aba entre a conferência e o cancelamento, a tela diria
  "pedido cancelado" de um pedido pago.
- *O botão também em Meus pedidos, ao lado de "Pagar".* "Pagar" já leva à tela do pedido,
  onde o botão está.
- *Pedir confirmação ("tem certeza?").* Sem JavaScript, uma tela a mais — o D-49 recusou o
  mesmo no painel.
- *Cancelar também o pedido pago pela conta.* Exige estorno e é o autosserviço que o D-18
  mantém fora do sistema.

**Consequências:**

- O D-01 passa a se cumprir inteiro: as duas formas de soltar a reserva existem.
- `Venda` ganha a operação própria `desistir()`, que entra na tabela da seção 2.3 do
  `TCC.md` e no diagrama de classes (DG-01).
- Nenhuma mudança no banco: o pedido cancelado pelo cliente é `cancelado` sem pagamento
  estornado, como o cancelado pelo D-31.

---

## Fora de escopo

Recursos avaliados e deliberadamente não incluídos. Estar aqui é uma escolha defendida,
não um esquecimento — declarar o limite do escopo é o que impede a pergunta "e por que
não tem X?" de virar uma falha.

| Recurso | Motivo |
|---|---|
| Frete grátis acima de valor | Interage com cálculo de frete e com devolução parcial. Estava só no design, nunca foi requisito. (D-05) |
| Drop como entidade | Ver D-05. |
| Peso e dimensões de produto | Consequência de D-04: sem cálculo por transportadora, não têm uso. |
| Parcelamento com juros | Ver D-03. |
| Controle das parcelas do cliente | Quem parcela é o emissor do cartão. A loja recebe o valor integral do adquirente; se o cliente não honrar a fatura, é problema entre ele e o banco. (D-03) |
| Conciliação financeira dos repasses | Conferir se o dinheiro prometido pelo gateway entrou na conta bancária é tesouraria, não venda. O sistema conhece a aprovação da cobrança, não o extrato. |
| Avaliações e comentários de produto | Não afeta o ciclo de venda, e loja recém-aberta não tem avaliação nenhuma. (D-07) |
| Cupom de desconto | Exige tabela de cupons, regras de validade, acumulação e valor mínimo. Custo alto, sem contribuição acadêmica. (D-07) |
| Lista de desejos / favoritos | Conforto do usuário, sem efeito no ciclo de venda. (D-07) |
| Múltiplos endereços por cliente | Um endereço por cliente resolve. O que importa é congelar o endereço no pedido, que é outro problema. (D-07) |
| Recuperação de carrinho abandonado | Exige tarefa agendada e e-mail de marketing. Não confundir com carrinho persistente, que é requisito. (D-07, D-09) |
| Multi-vendedor / marketplace | A Wonner é uma marca única; multi-vendedor mudaria o modelo na raiz. (D-07) |
| Internacionalização (PT / EN) | Estava no design, nunca foi requisito. (D-07) |
| Emissão de NF-e | Exige certificado digital e integração fiscal. O CPF é coletado para identificação e responsabilização, não para emissão pelo sistema. (D-07) |
| Numeração individual das peças | Transformaria estoque de contador em item individual, alterando reserva, baixa e devolução. (D-08) |
| Retirada no atelier | Modalidade de entrega paralela, sem CEP e sem frete, sem requisito que a ampare. (D-08) |
| Compra sem conta (visitante) | Conta é obrigatória: RF001 e a regra do CPF pressupõem cadastro. (D-08) |
| Newsletter | Captação de e-mail é marketing, não venda. (D-08) |
| "Avise-me quando chegar" em variante esgotada | Exigiria entidade de notificação de reposição e disparo na entrada de estoque. (D-11) |
| Tela de detalhe do pedido para o cliente | A lista com estado e código de rastreio cobre a necessidade. (D-11) |
| Log de auditoria das ações do administrador | Apenas as datas das transições de estado são registradas. (D-12) |
| DaisyUI | Biblioteca de componentes com aparência própria, que seria sobrescrita pela identidade visual da marca. (D-32) |
| Preenchimento automático do endereço pelo CEP | Exigiria consulta a serviço externo dentro do cadastro, com a falha e a demora dele; e, sem JavaScript, um botão que recarrega a página no meio do formulário. Nenhum RF pede, e o D-04 já evitara serviço externo para o frete. (D-04, RF001) |

_Não confundir com a **fase 3** (D-10, D-15): itens desta tabela não serão feitos; os da
fase 3 são requisitos de prioridade "Desejável", reconhecidos e postergados._
