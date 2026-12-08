# Entregas até o MVP

Plano de execução da **fase 1** definida em [D-10](DECISOES.md): todos os requisitos
essenciais e importantes, com pagamento simulado, rodando em ambiente local.

Fora daqui: a fase 2 (hospedagem; o provedor de pagamento real e o webhook saíram com o D-46) e a fase 3
(RF006, RF014, RF015, preço promocional, rastreio automático).

Cada entrega termina em algo **demonstrável** — não em "código escrito". Se não dá para
abrir no navegador e mostrar funcionando, a entrega não fechou.

Tamanho é relativo: **P** cabe numa sessão, **M** em duas ou três, **G** é a maior parte
de uma semana.

Status no título de cada entrega: **✅** feita · **🔄** em andamento · **⬜** não começada.
Na entrega em andamento, cada item traz `[x]` ou `[ ]`.

---

## E0 — Esqueleto ✅

**Feito.** Commit `262f4b2` na `main`.

Front controller com as rotas num array, páginas separadas do layout (`topo.php` e
`rodape.php`), configuração fora da raiz web, conexão PDO criada sob demanda, funções de
escape e formatação, e a verificação de acesso feita no roteador — não na página. Sem
Composer: o carregamento é por `require` explícito (D-34).

**Demonstra:** `GET /` responde 200 renderizando a página dentro do layout; `/nao-existe`
responde 404; arquivos estáticos são servidos.

---

## E1 — Banco de dados e acesso a dados · P ✅

**Feita.** Commit `4894884`.

| | |
|---|---|
| **Requisitos** | — (infraestrutura) |
| **Fecha no documento** | seção 4.3 (Script DML) |

- [x] Executar `docs/ddl.sql` e conferir que sobem sem erro as 13 tabelas, as 12 chaves
  estrangeiras e as 14 restrições `CHECK`
- [x] `incluir/conexao.php` — conexão PDO única por requisição, consultas preparadas
- [x] Carga de demonstração: categorias, cores, produtos, combinações produto-cor, variantes,
  imagens, entradas de estoque, faixas de frete e um usuário administrador — é o "estoque
  fictício" da apresentação **e** o Script DML da seção 4.3
- [x] Primeiro Model lendo dados reais: `incluir/modelos/Categoria.php`, com `Categoria::listar()`
  e `Categoria::buscar($id)`
- [x] Página inicial listando as categorias vindas do banco

**Demonstra:** a home exibe categorias que vieram do MySQL.

**Verificar:** derrubar e recriar o banco do zero com um comando; a home continua
funcionando.

*Corrigido em 30/11: o `dml.sql` ganhou `SET NAMES utf8mb4` — sem ele, a carga pelo console
do Windows gravava os acentos errados ("Bon├®" no lugar de "Boné"). O Varsity M passou a ter
uma unidade, a peça única da demonstração (D-53), e o bloco de recarga comentado ganhou
`produto_cor`, `venda`, `venda_item` e `pagamento`, na ordem que a chave estrangeira aceita.*

---

## E2 — Catálogo · G ✅

| | |
|---|---|
| **Requisitos** | RF007 catálogo · RF010 detalhe do produto · RF005 busca |
| **Models** | Categoria, Produto, Cor, ProdutoCor, VarianteProduto |

- [x] **Vitrine única**, com a categoria aplicada como filtro em `/?categoria=N` (D-39)
- [x] Página de produto: ficha com nome, preço, descrição, composição, cuidados e envio
- [x] Seleção de cor, com amostra bicolor para o Varsity (D-33)
- [x] Seleção de tamanho, com **o indisponível riscado** (D-11)
- [x] Galeria com foto principal e miniaturas, por recarga, que salta para a cor selecionada,
  e imagem genérica quando não há foto (D-33, D-42)
- [x] Produtos da mesma categoria no rodapé da página de produto, reaproveitando
  `Produto::listar()` — a lista inclui o próprio produto; excluí-lo está na fase 3 (D-10).
  *Antecipado na camada 2 da E9 (D-50).*
- [x] Busca por texto (nome, descrição, modelagem) e filtro por cor, combináveis com o de
  categoria na mesma vitrine (D-41)
- [x] Layout e tokens da marca (navy, creme, areia, tijolo; Cinzel, Oswald, Libre Caslon,
  JetBrains Mono) — a base visual, não o acabamento

A disponibilidade hoje é `qtd_estoque > 0`, concentrada em `VarianteProduto::disponivel()`.
O desconto das reservas vigentes (regra 5 da seção 2.4.1) entra na **E5**, alterando só esse
método. *Corrigido na E5 (D-47): mudaram também as consultas que alimentam o método, que
passaram a trazer as unidades reservadas por `VarianteProduto::sqlReservado()`.*

A troca de cor e a troca de foto da galeria recarregam a página. Substituí-las por
Alpine.js, sem recarga — e com o carrossel do desenho na galeria —, é melhoria posterior: a
loja funciona sem JavaScript, e essa camada é adiável sem quebrar nada.

**Demonstra:** navegar do catálogo até um produto, escolher tamanho, ver um tamanho
esgotado riscado, buscar por "moletom".

**Verificar:** com estoque zerado numa variante, o tamanho aparece riscado e não é
selecionável.

---

## E3 — Contas · M ✅

| | |
|---|---|
| **Requisitos** | RF001 cadastro e autenticação |
| **Models** | Usuario |

- [x] Cadastro com CPF, telefone, endereço e **registro do consentimento** (data, hora, versão
  dos termos — D-20). Validação no modelo, em `validarCadastro`, `validarCpf` (dígito
  verificador) e `validarEmail` (D-43); o texto dos termos ainda é rascunho (DOC-08)
- [x] Login e logout com `password_hash` / `password_verify`
- [x] Token anti-CSRF: o formulário leva o campo escondido, e o `index.php` confere todo
  `POST` antes de carregar a página; "Sair" passou a ser `POST` (D-44)
- [x] `session_regenerate_id(true)` no login
- [x] Verificação de papel: as rotas iniciadas por `/admin` exigem `papel = 'admin'`, pela
  verificação que o `index.php` já faz com `incluir/protegido-admin.php`. Exercitada pela
  página provisória do painel, `paginas/admin/inicio.php`, cujo conteúdo chega na E7
- [x] Verificação de situação: `inativo` e `anonimizado` não acessam

**Demonstra:** criar conta, sair, entrar de novo; tentar abrir uma rota de administração
como comprador e receber 403.

**Verificar:** formulário sem token CSRF é rejeitado; senha não aparece em texto no banco;
CPF duplicado é recusado pela restrição de unicidade.

---

## E4 — Carrinho · M ✅

| | |
|---|---|
| **Requisitos** | RF003 inserir itens · RF002 calcular valores |
| **Models** | CarrinhoItem |

- [x] Adicionar variante com quantidade; a mesma variante **soma** em vez de duplicar.
  Tamanho escolhido por rádio, sem JavaScript; a quantidade total na sacola não passa do
  disponível, conferido por `VarianteProduto::quantidadeDisponivel()`; visitante sem login
  vê "Entre para comprar" e volta ao produto depois de entrar
- [x] Alterar quantidade e remover item, ambos por `POST` (D-44); a sacola avisa estoque
  baixo e limita o campo de quantidade ao disponível (D-45)
- [x] Carrinho **persistente**: sobrevive a logout e a novos acessos (D-09)
- [x] Exibe o preço **vigente** do catálogo, sem congelar nada — o subtotal é calculado na
  consulta, a cada exibição
- [x] Contador de itens no cabeçalho — conta **peças**, não linhas; a leitura é feita pelo
  `topo.php`, para nenhuma página precisar lembrar

**Demonstra:** adicionar peças, sair, voltar no dia seguinte e encontrar a sacola como
estava.

**Verificar:** alterar o preço do produto no banco muda o valor exibido no carrinho — é o
comportamento correto, e é o contraste com o que acontece no pedido.

---

## E5 — Checkout e pagamento simulado · G ✅

**A entrega mais difícil, e a que concentra o risco do projeto.**

| | |
|---|---|
| **Requisitos** | RF004 realizar compra · RF008 confirmar pagamento |
| **Models** | Venda, VendaItem, Pagamento |

- [x] Iniciar checkout: cancelar o pendente anterior (D-31), copiar os itens do carrinho,
  **congelar** o subtotal, copiar o endereço, calcular o frete pela faixa de CEP, gravar
  `reserva_expira_em` com 15 minutos
- [x] **Verificação de disponibilidade sob bloqueio da variante** (regra 10) — sem isso, dois
  clientes simultâneos reservam a mesma peça
- [x] Seleção de método e de parcelas, com o teto calculado pelo valor do pedido (D-03)
- [x] Pagamento **simulado** na tela do pedido, por dois botões — aprovar e recusar —, sem
  gateway; cada tentativa é uma linha em `pagamento` (D-46)
- [x] Confirmação **idempotente** pela situação do pedido: só age se a venda ainda estiver
  em `aguardando_pagamento` (D-46)
- [x] Na confirmação: baixa de estoque e mudança de situação **na mesma transação** (regra 8),
  e os itens comprados saem do carrinho
- [x] Expiração: a reserva vencida deixa de contar na hora, e o pedido é levado a `expirado`
  ao abrir o próximo pedido — sem script (D-47)
- [x] Horário até quando a reserva vale, na tela do pedido; o relógio que corre fica para a
  E9 (D-47)

**Demonstra:** comprar de ponta a ponta; deixar expirar e ver o estoque voltar; recusar o
pagamento e tentar de novo, com as duas tentativas registradas.

**Verificar:**
- [x] confirmar o mesmo pedido duas vezes → o estoque baixa uma vez só
- [x] abrir dois checkouts do mesmo cliente → o primeiro fica `cancelado`
- [x] com uma peça em estoque, dois clientes tentando ao mesmo tempo → um recebe erro claro

---

## E6 — Meus pedidos · P ✅

| | |
|---|---|
| **Requisitos** | RF011 consultar pedidos |

- [x] Lista dos pedidos do cliente, mais recente primeiro, com a situação — cancelados e expirados ficam de fora, e o pedido aguardando traz o link para pagar
- [x] Código de rastreio exibido junto da situação, quando houver (D-11)

**Demonstra:** o cliente entra e vê o pedido que acabou de pagar.

---

## E7 — Painel: cadastros e estoque · G ✅

| | |
|---|---|
| **Requisitos** | RF012 gerenciar cadastros · RF016 entrada de estoque |
| **Models** | Produto, VarianteProduto, ProdutoCor, ImagemProduto, EntradaEstoque, Categoria, Cor |

Escopo revisto pelo D-48: cadastro de faixas de frete (RF009) e a regra 3, cadastro de
usuários, pesquisa e reordenação de fotos ficaram fora do MVP.

- [x] Cadastros de categoria, cor, produto e variante, com incluir, alterar e excluir; a lista
  inteira na tela faz o papel da pesquisa (D-48)
- [x] Envio e exclusão de foto por produto e cor, com as barreiras do D-40 — extensão, tipo
  real do conteúdo, tamanho e re-codificação em até 1200 px; a ordem é a do envio (D-48)
- [x] Produto sem nenhuma variante ativa fica fora da loja: some da vitrine e a página
  responde **404**; inativar o produto é inativar as variantes dele (D-48)
- [x] Tela de entrada de estoque aceitando **várias variantes do mesmo produto numa submissão**
  (RF016) — P, M, G, GG de uma vez, numa transação
- [x] Redefinição de senha não existe: o MVP aceita a perda de conta (D-15)

**Demonstra:** cadastrar um produto do zero — categoria, produto, três variantes, imagens,
estoque — e ele aparece na vitrine.

**Verificar:** tentar excluir um produto que já foi vendido → o sistema recusa, e a mensagem
explica que se deve inativar; a restrição `RESTRICT` do banco é a segunda barreira (D-48).
---

## E8 — Painel: pedidos e relatórios · M ✅

| | |
|---|---|
| **Requisitos** | RF013 processar pedido |
| **Fecha no documento** | seção 4.4 (consultas dos relatórios) |

- [x] Fila de pedidos pagos, com avanço de situação: separado → enviado → entregue
  (`/admin/pedidos`, D-49)
- [x] Registro do código de rastreio, obrigatório para enviar (garantido por `CHECK`)
- [x] Registro de cancelamento e devolução (D-18); no cancelamento, as peças voltam ao
  estoque sozinhas (D-49)
- [x] Os **cinco relatórios** de D-17, cada um com sua consulta SQL — que é também o conteúdo
  da seção 4.4 (`incluir/modelos/Relatorio.php`, no `/admin`)

**Demonstra:** levar um pedido de `pago` a `entregue`; abrir os cinco relatórios com dados
reais.

**Verificar:** os relatórios de venda **não** incluem pedidos `aguardando_pagamento`,
`expirado`, `cancelado` nem `devolvido` (regra 1 de D-17, complementada pelo D-49), e
"Pagamentos Recebidos" não inclui pagamento `estornado`.

---

## E9 — Acabamento visual · M ✅

| | |
|---|---|
| **Fecha pendências** | DS-01 (fechada pelo D-50, sem editar os `.dc.html`) |

Em **cinco camadas** (D-50), uma área do sistema por vez. Em cada uma, o desenho de
`docs/design/` é comparado com o que o sistema entrega, e fica só o que existe de fato —
nada de selo de desconto, novidade, drop, cupom ou newsletter.

- [x] **Camada 1 — Base:** topo em três colunas com o emblema W, que no celular quebra linha
  em vez de sair da tela; rodapé com as categorias; largura por tipo de tela; classes da
  casa `.botao`, `.botao-contorno`, `.campo` e `.aviso`
- [x] **Camada 2 — Loja:** home com capa, faixa e manifesto só na vitrine inicial, e grade
  com foto; página de produto com parcelas, blocos que abrem e "Mais em" sem o próprio
  produto; o card num arquivo só (`incluir/card-produto.php`), com a foto da cor filtrada
  (`Produto::sqlCorDoCard()`); as fotos novas no lugar das provisórias (D-50)
- [x] **Camada 3 — Compra:** sacola e checkout em duas colunas, com o resumo vindo do
  modelo (`CarrinhoItem::resumo()`, `Venda::resumo()`); o frete já aparece na sacola (D-50);
  meus pedidos com a situação em rótulo
- [x] **Camada 4 — Painel:** indicadores no topo do painel e barra em "Vendas por tamanho";
  contadores e cartões na fila; miniatura na lista de produtos; seções em caixas areia e
  classes da casa em todas as telas do painel (D-50)
- [x] **Camada 5 — Conta:** entrar numa caixa com o emblema; cadastro em três caixas; termos;
  403, 404 e 413 com um desenho só (`incluir/pagina-erro.php`)
- [x] Estados vazios: sacola vazia, busca sem resultado, nenhum pedido (feitos nas
  entregas de cada tela)

**Sem JavaScript (D-50).** A camada de Alpine.js prevista aqui foi cortada, e a página
Sobre também. A loja continua funcionando inteira por recarga: troca de cor recarrega
(E2), a reserva mostra o horário fixo (D-47), a galeria é foto principal mais miniaturas
(D-42) e o login tem página própria.

**Demonstra:** a loja parece a Wonner, não HTML sem estilo.

---

## E10 — Documento e diagramas · M 🔄

Corre em paralelo, não depende de código.

| | |
|---|---|
| **Fecha pendências** | DG-01, DG-02 |

- [ ] Redesenhar os três diagramas (2.1, 2.3, 2.4) no Astah e no Workbench
- [ ] Desenhar o diagrama de casos de uso (2.2) e associar cada RF ao seu caso de uso
- [ ] Seção 3 (interfaces de vídeo e impressas) — capturas das telas prontas
- [ ] Seção 4.1 (protótipo)
- [ ] Seção 5 (referências) — as sete citações usadas no texto

---

## E11 — Minha conta · P ✅

Achado da revisão de 25/11 (D-51): o cliente cadastrado com CEP fora das faixas de frete não
conseguia fechar pedido nem corrigir o CEP.

| | |
|---|---|
| **Requisitos** | RF001 cadastro e autenticação — acesso do usuário aos próprios dados |
| **Models** | Usuario |

- [x] Tela `/conta`, com login: altera nome, telefone e endereço; CPF e e-mail só aparecem.
  No topo, um ícone no lugar do link "Loja", que repetia o emblema; "Entrar" e "Sair" saem
  do topo — sem login, o ícone leva à tela de entrar, e o "Sair" fica em Minha conta (D-51)
- [x] Conferência comum ao cadastro e à alteração em `Usuario::validarDados()`; o cadastro
  continua conferindo só o formato do CEP
- [x] Caixa de endereço num arquivo só, `incluir/formulario-endereco.php`, usada pelo
  cadastro e por Minha conta
- [x] O aviso de CEP sem entrega, na sacola, leva a Minha conta
- [x] Pedido já fechado mantém o endereço copiado (D-22)

**Demonstra:** o cliente com CEP fora da área vê o aviso na sacola, corrige o CEP em Minha
conta e fecha o pedido.

**Verificar:**
- [x] alterar com CEP de 7 dígitos ou telefone sem DDD → a tela volta com os erros e com o
  que foi digitado
- [x] o pedido fechado antes da alteração continua com o endereço antigo
- [x] o cadastro de conta nova continua funcionando, com as mesmas mensagens de erro
- [x] sem login, o ícone leva a "Entrar" e, depois do login, a Minha conta; o "Sair" de
  Minha conta encerra a sessão

---

## E12 — Devolução pelo atendimento · P ✅

Achado da revisão de 25/11 (D-52): o D-18 manda o cliente pedir a devolução por um canal de
atendimento que o site não informava. O contorno do D-18 foi mantido — o cliente pede pelo
atendimento e o administrador registra —; o autosserviço proposto na revisão ficou como
alternativa descartada.

| | |
|---|---|
| **Requisitos** | RF011 consultar pedidos · RF013 processar pedido (ocorrências) |
| **Fecha no documento** | regra "Arrependimento e devolução" da seção 1.5 |

- [x] `ATENDIMENTO_EMAIL` no `config.php` e no `config-exemplo.php`
- [x] Coluna "Atendimento" no rodapé: o e-mail, num link `mailto:`, e o prazo de trocas e
  devoluções
- [x] Em Meus pedidos, nos pedidos enviados e entregues, o aviso de como pedir a devolução
- [x] O prazo exibido vem de `ARREPENDIMENTO_DIAS` (D-18)

**Demonstra:** o cliente com um pedido entregue vê, no próprio pedido, a quem escrever e até
quando; o administrador registra a devolução na fila, como na E8.

**Verificar:**
- [x] o rodapé mostra o atendimento em todas as páginas, também no celular
- [x] o aviso aparece só nos pedidos enviados e entregues
- [x] o clique no e-mail abre o programa de e-mail com o endereço preenchido

---

## E13 — Cancelar pedido não pago · P ✅

Achado da revisão de 26/11 (D-53): o cliente que desistia só podia esperar a reserva vencer,
e a peça ficava presa para os outros clientes por até 15 minutos.

| | |
|---|---|
| **Requisitos** | RF004 realizar compra |
| **Models** | Venda |

- [x] `Venda::desistir()`: trava o pedido pendente, como o pagamento, e cancela com o
  `cancelarPendente()` do D-31
- [x] Botão "Cancelar pedido" na tela do pedido, por `POST`, na rota `/checkout/cancelar`
- [x] Depois de cancelar, volta à sacola com as peças nela e o aviso

**Demonstra:** fechar um pedido com o Varsity M (uma unidade), cancelar, e ver o tamanho
voltar a ficar disponível na hora, sem esperar os 15 minutos.

**Verificar:**
- [x] cancelar → o pedido some de Meus pedidos e as peças continuam na sacola
- [x] com uma peça só em estoque, outro cliente consegue reservá-la logo depois do
  cancelamento
- [x] pedido já pago não é cancelado pelo botão: a página responde que não há pedido
  aguardando

---

## Ordem e dependências

```
E0 ✅ ──> E1 ✅ ──> E2 ✅ ──────────> E9 ✅
                 │
                 └──> E3 ✅ ──> E4 ✅ ──> E5 ✅ ──> E6 ✅
                                 │         │
                                 └─────────┴───> E7 ✅ ──> E8 ✅

E10 corre em paralelo, a qualquer momento
E11 ✅ depende de E3 (conta) e de E4 (o aviso da sacola)
E12 ✅ depende de E6 (meus pedidos) e de E8 (o registro da devolução)
E13 ✅ depende de E5 (o pedido e a trava do pagamento)
```

`E5` depende de `E4` (precisa de carrinho), de `E3` (precisa de usuário) e das faixas de
frete — que na `E1` entram pela carga de dados, sem esperar a tela de cadastro da `E7`.

---

## Se o prazo apertar

A ordem honesta de sacrifício, do que menos dói para o que mais dói:

1. **Acabamento visual (E9)** — a loja fica feia, mas funciona. Uma tela bem-feita e as
   outras simples já sustenta a apresentação.
2. **Amplitude do painel (E7)** — cadastrar imagens ou usuários direto no banco, deixando
   no painel só produto, variante e estoque.
3. **Relatórios (E8)** — entregar as cinco consultas SQL documentadas na seção 4.4 mesmo
   sem a tela de cada uma.

**Não sacrificar:** `E5`. Ela é o núcleo do trabalho — reserva de estoque, confirmação
assíncrona, idempotência e transação são o que há de tecnicamente interessante para
defender. Um e-commerce sem catálogo bonito é um e-commerce; sem checkout correto, não é
nada.
