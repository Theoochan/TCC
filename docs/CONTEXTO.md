# Contexto de trabalho — Wonner

Retrato do projeto e do jeito de trabalhar, escrito em **23/11/2026** para a troca de
máquina. Serve para retomar o trabalho com o Claude (ou sozinho) sem reconstruir tudo de
memória.

**Como usar:** ler junto com o `CLAUDE.md` (as regras) e o `ENTREGAS.md` (o estado). Este
arquivo explica o *porquê* e o *como* que ficaram só na conversa. Em caso de conflito, o
`CLAUDE.md`, o `DECISOES.md` e o `ENTREGAS.md` valem mais que este arquivo — ele é uma
fotografia, os outros são mantidos.

---

## 1. Onde estamos — medido em 23/11/2026

**A banca é em 1º/12/2026: faltam 8 dias.** A disponibilidade para código é de cerca de
2 h por semana.

| Entrega | Situação |
|---|---|
| E0 Esqueleto | ✅ |
| E1 Banco e acesso a dados | ✅ |
| E2 Catálogo | ✅ |
| E3 Contas | ✅ |
| E4 Carrinho | ✅ |
| E5 Checkout e pagamento simulado | ✅ — o núcleo técnico do TCC |
| E6 Meus pedidos | ✅ |
| E7 Painel: cadastros e estoque | ✅ — com o escopo reduzido do D-48 |
| E8 Painel: pedidos e relatórios | ✅ — feita em 23/11, depois deste retrato (D-49) |
| E9 Acabamento visual | 🔄 — em cinco camadas (D-50); 1 a 4 (base, loja, compra, painel) feitas em 23/11 |
| E10 Documento e diagramas | 🔄 — com o Igor |

- **Último commit:** `fc07d78` "transferindo de maquina", que levou a E7 inteira, os
  ajustes de estilo (rádios e caixas de seleção) e uma pasta nova,
  `docs/diagramas/imagens-loja/`, com fotos de produto em PNG, um `PROMPTS.md` e um
  `carrossel-home.html`. Essa pasta não foi discutida nesta conversa: as fotos em
  `publico/uploads/` continuam sendo as `.jpg` provisórias. Ligar as fotos novas à loja é
  trabalho a decidir.
- **Decisões registradas:** 50 (D-01 a D-50).
- **Árvore Git:** limpa no momento do commit.

### O que falta, por ordem de importância para a banca

1. **E8** — sobretudo os **cinco relatórios do D-17**, porque o Igor depende das consultas
   SQL para escrever a seção 4.4 do documento (`DOC-04`).
2. **Ensaiar a demonstração** do fluxo inteiro: cadastro → sacola → checkout → pagamento →
   meus pedidos → painel.
3. **E9** — acabamento visual. É a primeira coisa a sacrificar se o prazo apertar (está
   escrito no próprio `ENTREGAS.md`, em "Se o prazo apertar").
4. **DOC-08** — o texto dos termos de consentimento (hoje é um aviso de rascunho em
   `/termos`).
5. **DS-01** — as correções nos arquivos de design `.dc.html`.

Com o Igor (não é código): `DOC-02`, `DOC-03`, `DOC-04`, `DOC-05`, `DOC-06`, `DOC-07` (slides),
`DG-01`, `DG-02`. O `PENDENCIAS.md` tem a lista completa com responsável.

---

## 2. O combinado de trabalho

O combinado mudou ao longo do projeto; vale o que está aqui e no `CLAUDE.md`.

### Quem escreve o código

- **O Claude escreve o código, mas nunca sem acordo.** Primeiro explica o que vai fazer e
  por quê; só escreve depois da aprovação. Código que o Felipe não entendeu ou não aprovou
  não entra.
- **Nada "de passagem".** Se no meio da escrita aparecer algo que não foi combinado — um
  auxiliar, uma correção, um detalhe —, ele é **apontado** na entrega, com o motivo. Isso
  aconteceu várias vezes e sempre foi listado em "o que entrou e não estava na proposta".
- **Motivo:** é um TCC; o Felipe precisa sustentar cada linha na banca. Escrever o que ele
  entendeu só economiza digitação; escrever o que ele não entende anula o D-30.

### O ritmo de uma entrega

Cada entrega passa por estas etapas, nesta ordem:

1. **Reler o estado** (trava 2 do `CLAUDE.md`): o `ENTREGAS.md` da entrega, as decisões que
   a governam e o código que ela vai tocar. Nada de lista montada de memória.
2. **Discutir o comportamento, sem código.** O Claude apresenta o que o usuário vê em cada
   momento e as escolhas em aberto, **com letras** (a, b, c…) e uma recomendação em cada.
   O que é candidato a corte vem marcado com ✂️. O Felipe responde só as letras de que
   discorda, e corta a gordura.
3. **Propor o código.** Estrutura (rotas, arquivos, métodos) e os trechos que ele vai
   defender na banca, no padrão da casa. Escolhas técnicas vêm com as duas opções — a
   correta e a simples — e ele decide.
4. **Aprovado, o código sai de uma vez**, com o fluxo de testes.
5. **O Claude testa também** (ver seção 7), restaura os dados que mexeu e relata o que mediu.
6. **Documentos no mesmo movimento:** decisão nova no `DECISOES.md` quando o desenho muda
   (trava 3), itens marcados no `ENTREGAS.md` (trava 1), contagem de decisões propagada
   para `README.md`, `CLAUDE.md` e `PENDENCIAS.md`.
7. **O Felipe faz o commit.** O Claude passa o comando pronto.

### Comandos

- **Leitura** (consultas, `grep`, `php -l`, `git log`): o Claude roda, avisando antes.
- **O que altera o ambiente** (criar ou recriar banco, instalar, mudar `php.ini`): proposto
  para o Felipe rodar.
- **Testes que alteram dados**: o Felipe autorizou o Claude a testar pelo navegador e pelo
  terminal. O Claude anota o estado antes, usa contas de teste, e restaura no fim.
- **Commit**: o Felipe roda.

### Estilo das respostas e dos commits

- **Direto.** Explicação longa só para o que vai à banca (transação, trava, idempotência,
  CSRF, sessão). O prazo é curto.
- **Separar o MEDIDO do INFERIDO** sempre que se relata uma verificação.
- **Commits simples**, no tom do Felipe — uma linha, sem lista de mudanças, **sem linha de
  co-autoria**. "Profissionalismo demais" destoa de um estudante de curso técnico.
- Decisões em aberto: perguntas curtas com recomendação; quando são várias, pergunta com
  opções (o Felipe gosta de responder por letra).
- Quando o Felipe aponta um erro real, corrigir de forma direta, sem rodeio.

### Preferências que o Felipe deixou claras

- **Chaves na mesma linha** (`function x(){`), embora o esqueleto da E0 use a chave na linha
  de baixo. Não converter os arquivos antigos.
- **Seguir o padrão do código existente** e **modularizar**: método curto, que faz uma
  coisa; operação grande vira orquestrador de passos com nome.
- **Sem lógica nas páginas.** Ele preferiu a validação no modelo (D-43) para evitar `if` nas
  páginas.
- **Prefere entender antes de aprovar.** Pergunta "pra que serve?", "me explica melhor" — e
  vale responder com o mecanismo, não com o nome.
- **Pensa no visual**: pediu formulários no estilo do desenho de checkout, painel sem
  botões redundantes, rádios e caixas de seleção no estilo do site, paleta de cor.
- **Questiona decisões antigas** (o carrinho em duas tabelas, por exemplo) — e está certo
  em fazê-lo: a resposta é testar o argumento, não repetir a decisão.

---

## 3. O projeto em resumo

E-commerce de uma marca de roupas (Wonner), PHP sem framework, MySQL 8, Tailwind pelo CDN.
Projeto Integrador do IFPR Umuarama. Autores: **Felipe** (código e telas) e **Igor**
(documento, diagramas e slides).

### Arquitetura

    publico/         única pasta exposta na web
      index.php        rotas (array $rotas), requires, CSRF e verificação de acesso
      paginas/         uma por tela; as de ação (só controlador) ficam em subpastas
      uploads/         fotos de produto (D-40)
    incluir/         fora do alcance de URL
      config.php       senha do banco e constantes de negócio (não versionado)
      conexao.php      conexao(): sempre o mesmo PDO por requisição
      funcoes.php      escapar, dinheiro, dataHora, redirecionar, avisar/pegarAviso,
                       urlImagem, urlVitrine, tokenCsrf/tokenValido, lembrarPagina/
                       paginaLembrada, apenasDigitos, listaUfs, avisarResultado
      modelos/         um por tabela, todo o SQL e todas as regras
      topo.php / rodape.php / menu-painel.php
      protegido.php / protegido-admin.php

**O controlador** fica dividido (D-37): o `index.php` roteia, confere o CSRF e o acesso; o
topo de cada página lê a requisição e chama **uma** operação do modelo. Acima do `require`
do `topo.php` não há HTML; abaixo, não há regra.

**Os modelos** seguem o *Table Data Gateway* (D-38): uma classe por tabela, só métodos
estáticos, devolvendo arrays. A operação mora na classe sobre a qual a pergunta é feita.

### O padrão de código da casa

```php
    //Comentário dizendo o que faz e, se não for óbvio, por quê
    public static function buscar($id){
        $sql =
            'SELECT
                coluna,
                outra
            FROM tabela
            WHERE id = ?';

        $consulta = conexao()->prepare($sql);
        $consulta->execute([$id]);

        $linha = $consulta->fetch();
        if ($linha === false) {
            return null;
        }

        return $linha;
    }
```

- **Gravação devolve lista de erros; vazia = sucesso** (D-43). Única exceção:
  `Produto::incluir()` devolve `['erros' => ..., 'id' => ...]` (D-48).
- **Validação que precisa de várias regras** devolve `['erros' => ..., 'dados' => ...]`
  (`Usuario::validarCadastro()`, `Produto::validar()`).
- **Validação de um campo** devolve a mensagem ou texto vazio (`Usuario::validarCpf()`).
- **Operação que mexe em várias tabelas** é um orquestrador numa transação; os passos são
  métodos com nome e comentário *"chamado só dentro de X()"*. Funciona porque
  `conexao()` devolve sempre o mesmo PDO.
- **Ação que altera dados é `POST`**, nunca link (D-44). Toda página de ação começa com
  `if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirecionar(...); }`.
- **Escolha sem JavaScript usa o `peer` do Tailwind**: tamanhos, forma de pagamento
  (`peer/<nome>`, com nome), parcelas, segunda cor.

### Mapa dos modelos

| Modelo | O essencial |
|---|---|
| `Usuario` | `autenticar`, `cadastrar`, `validarCadastro`, `validarCpf`, `validarEmail`, `buscar` |
| `Produto` | `listar` (vitrine, só com variante ativa), `buscar`, `coresDisponiveis`, `listarAdmin`, `validar`, `incluir`, `alterar`, `excluir` |
| `VarianteProduto` | `sqlReservado` (regra 5), `quantidadeDisponivel`, `disponivel`, `buscar`, `doProduto`, `incluir`, `definirSituacao`, `excluir`, `reporEstoque`, `baixarEstoque` |
| `ProdutoCor` | `tamanhosDisponiveis`, `galeria`, `existe`, `garantir`, `doProduto` |
| `CarrinhoItem` | `incluir`, `listar`, `total`, `aviso`, `avisoEstoque`, `alterarQuantidade`, `remover`, `contarPecas`, `travar`, `anexarReservas`, `validarFechamento`, `descontarComprados` |
| `Venda` | `abrirCheckout`, `confirmar`, `pendente`, `itens`, `calcularTotal`, `listarDoCliente`, `rotuloSituacao`, `expirarVencidas`, `cancelarPendente`, `criar`, `travarPendente`, `marcarPago` |
| `VendaItem` | `copiar` |
| `Pagamento` | `parcelasPermitidas`, `normalizarParcelas`, `validar`, `registrar`, `recusar` |
| `FaixaFrete` | `calcularPara` |
| `EntradaEstoque` | `registrar`, `preenchidas`, `validar`, `gravar` |
| `ImagemProduto` | `enviar`, `validarArquivo`, `gravarArquivo`, `incluir`, `excluir`, `apagarArquivo` |
| `Categoria`, `Cor` | `listar`, `buscar`, `salvar`, `validar`, `excluir`; `Cor::amostra`, `Cor::hexValido` |

---

## 4. As decisões desta fase (D-34 a D-50)

| | Em uma linha |
|---|---|
| D-34 | Sem Composer: `require` explícito, porque não há dependência de terceiros |
| D-35 | Chave primária composta nas associativas (`carrinho_item`, `venda_item`, `imagem_produto`) — linha contínua no diagrama |
| D-36 | Produto e cor em N:N, resolvida em `produto_cor`; a variante é produto-cor + tamanho |
| D-37 | Controlador dividido entre o `index.php` e o topo da página (Front e Page Controller) |
| D-38 | Modelos no padrão Table Data Gateway |
| D-39 | Vitrine única, com a categoria como filtro |
| D-40 | Fotos em arquivo, nome gerado pelo sistema, quatro barreiras no envio |
| D-41 | Busca por texto no produto; categoria e cor como filtros |
| D-42 | Galeria com foto principal e miniaturas, e imagem genérica de reserva |
| D-43 | A validação do formulário é do modelo, que devolve a lista de erros |
| D-44 | CSRF conferido no `index.php`; ação que altera estado só por POST |
| D-45 | Sacola avisa "últimas N unidades" e limita o campo ao disponível |
| D-46 | **Sem gateway**: pagamento simulado por dois botões (revoga o D-06) |
| D-47 | Comportamento do checkout (as letras a–k da discussão da E5) |
| D-48 | Painel enxuto (sem frete, usuários, pesquisa, reordenar fotos) e só fica na loja o que tem variante ativa |
| D-49 | Fila de expedição; cancelamento repõe o estoque sozinho, devolução não; `devolvido` e `estornado` fora dos relatórios; classe `Relatorio` |
| D-50 | E9 em cinco camadas, só com o que o sistema entrega; sem Alpine, sem Sobre, sem Tailwind CLI; classes da casa e largura por tela |

**Revisões sem revogação:** o D-09 (duas tabelas de itens) foi reexaminado em 19/10 diante
da proposta de unificar carrinho e venda com estado reversível, e **mantido**; ganhou a
alternativa descartada, a correção do argumento do `CHECK` e uma nota de revisão.

### O que mais rende na banca — com a resposta pronta

- **Por que duas tabelas de itens (carrinho e venda)?** Forma repetida não é duplicação: a
  lista de compras e o cupom fiscal. O mais forte: numa tabela só, todo relatório de venda
  precisa filtrar o tipo, e esquecer um soma carrinhos ao faturamento sem erro nenhum. A
  síntese: *regra que a estrutura garante não depende de ninguém lembrar.*
- **Transação** (`beginTransaction` / `commit` / `rollBack`): ou tudo, ou nada. Fechar o
  pedido cancela o anterior, confere, grava venda e itens; se algo falha, desfaz tudo,
  inclusive o cancelamento.
- **`SELECT ... FOR UPDATE`** (regra 10): dois clientes, uma peça. O segundo espera.
- **Travar antes de contar** (D-47, item 9): as leituras comuns de uma transação usam uma
  "foto" do banco tirada na primeira delas; a contagem de reservas vem numa consulta
  separada, **depois** da trava, para ver a reserva de quem fechou o pedido antes.
  **Medido em 03/11:** com a variante travada por outra sessão, o "Fechar pedido" esperou
  5,2 s e só então concluiu (sem trava: 0,25 s).
- **Idempotência**: a confirmação só age se o pedido ainda estiver `aguardando_pagamento`;
  confirmar duas vezes baixa o estoque uma vez.
- **Reserva sem agendador**: a peça volta a estar disponível no instante em que a reserva
  vence, porque a conta do disponível só considera reserva vigente.
- **CSRF**: o cookie prova *quem* é o navegador, o token prova *de onde* veio o pedido. O
  navegador pode **enviar** para outro site, mas não pode **ler** de outro site.
- **Sessão**: número no navegador, gaveta no servidor. `session_regenerate_id(true)` contra
  fixação de sessão; o `true` apaga o arquivo antigo.
- **Senha**: `password_hash` / `password_verify`; mensagem única no login contra enumeração
  de contas — com a limitação registrada de que o cadastro revela e-mail e CPF já usados.
- **Por que não usou framework / Composer / camada de controladores** — D-30, D-34, D-37.
- **Por que cortou o gateway e parte do painel** — D-46 e D-48, motivo: prazo e
  complexidade, com o que continua cobrindo cada corte.

---

## 5. A próxima entrega: E8

> **Feita em 23/11**, depois deste retrato: o comportamento combinado está no D-49 e o
> estado no `ENTREGAS.md`. O texto abaixo ficou como estava antes da discussão.

Lida do `ENTREGAS.md` em 23/11. Ainda **não discutida** — o próximo passo é a discussão de
comportamento, no ritmo da seção 2.

- Fila de pedidos pagos, com avanço de situação: separado → enviado → entregue
- Registro do código de rastreio, obrigatório para enviar (a restrição `ck_venda_rastreio`
  já exige)
- Registro de cancelamento e devolução (D-18)
- Os **cinco relatórios do D-17**, cada um com a sua consulta SQL — conteúdo da seção 4.4

O que já está combinado ou pronto para ela:

- O **`/admin` deve virar o dashboard**: a seção 1.4.3-C chama os relatórios de
  "RELATÓRIOS (dashboard)". Na E7, a tela `/admin` ficou vazia de propósito, com o aviso de
  que os relatórios chegam aqui.
- Os cinco relatórios (1.4.3-C): **Vendas por Cliente**, **Produtos Vendidos**, **Vendas por
  Tamanho**, **Estoque de Produtos** (estoque, reservado e disponível) e **Pagamentos
  Recebidos**.
- Critério: os relatórios de venda **não** incluem pedidos `aguardando_pagamento`,
  `expirado` nem `cancelado` (regra 1 do D-17).
- Já existem: `Venda::rotuloSituacao()`, `Venda::expirarVencidas()` (chamar antes de
  listar), `VarianteProduto::sqlReservado()` (serve ao relatório de estoque).
- O menu do painel (`menu-painel.php`) marca a seção atual em tijolo; uma seção "Pedidos"
  entra nele.
- O prazo pede o mesmo tipo de corte do D-48: decidir na discussão o que é essencial (as
  cinco consultas são, por causa do Igor).

### E9, se der tempo

Já anotado no `ENTREGAS.md`: aplicar as correções de design (DS-01), responsividade,
estados vazios, e a camada de Alpine.js — troca de cor sem recarga, carrossel na galeria,
janela de entrar sobre a página, cronômetro que corre no checkout. Pela ordem de sacrifício
do `ENTREGAS.md`, é a primeira a ser cortada.

---

## 6. Escopo que ficou de fora — para a banca e os slides

| O quê | Onde está registrado |
|---|---|
| Gateway de pagamento, fake e real; webhook | D-46 |
| Cadastro de faixas de frete e a regra 3 | D-48 (a carga cobre o Brasil inteiro) |
| Cadastro de usuários no painel | D-48 (autocadastro; papel pelo banco) |
| Pesquisa no painel; reordenar fotos | D-48 |
| Preenchimento do endereço pelo CEP | "Fora de escopo" do `DECISOES.md` |
| Janela de entrar sobre a página; troca de cor e carrossel sem recarga; cronômetro | E9 (Alpine.js) |
| Redefinição de senha | D-15 |
| Texto dos termos (LGPD) | DOC-08, pendente |

---

## 7. Como os testes foram feitos

A partir da E6, além do fluxo de testes entregue ao Felipe, o Claude testou cada entrega.

- **Pelo terminal, com `curl` e um "pote" de cookies por conta**, fazendo o papel do
  navegador: abre a página, extrai o token anti-CSRF do campo escondido, envia o
  formulário, lê o aviso da página seguinte. Conferência no banco pelo cliente `mysql`, com
  as credenciais lidas do `config.php` sem aparecer no comando.
- **Pelo navegador**, só o que é visual: estilos, o `peer`, layouts.
- **Contas de teste** criadas pelo próprio cadastro: `teste.a@wonner.test` e
  `teste.b@wonner.test`, com CPFs válidos gerados na hora. **Elas existem só no banco da
  máquina antiga** — a senha ficou num arquivo temporário que não viaja. Na máquina nova,
  criar outras pelo cadastro. A conta B era promovida a administradora só durante os
  testes do painel, e devolvida a comprador no fim.
- **O estado era anotado antes e restaurado depois** (estoque, preços, contas). Pedidos de
  teste ficavam no banco, presos às contas de teste.
- **Teste de concorrência**: uma sessão do MySQL segurando `SELECT ... FOR UPDATE` com
  `SLEEP(6)` em segundo plano, enquanto se cronometrava o "Fechar pedido".
- **Achados dos testes que viraram correção:** arredondamento do total em ponto flutuante
  (`239.70000000000002` → `round(..., 2)`); mensagem de "expirou" que aparecia para pedido
  já pago.

---

## 8. Na máquina nova

Seguir o `README.md` ("Como rodar"). Pontos que pegaram nesta fase:

- **Banco do zero, numa senha só:**
  `{ echo "DROP DATABASE IF EXISTS wonner;"; cat docs/ddl.sql docs/dml.sql; } | mysql -u root -p`
- **Senha do administrador**: gerar o hash e gravar **dentro do cliente MySQL** (o `$` do
  hash quebra no shell) — README, etapa 4. A carga vem sem senha válida, de propósito.
- **`config.php`** não vem no Git: copiar o `config-exemplo.php`. Desde a E7 ele tem
  `TERMOS_VERSAO`, `ESTOQUE_BAIXO`, `IMAGEM_MAX_MB` e `IMAGEM_LARGURA_MAX`.
- **Extensões do PHP:** `pdo_mysql`, **`gd`** (redimensionar fotos) e **`fileinfo`** (tipo
  real do arquivo). Sem as duas últimas, o envio de fotos do painel quebra.
- **`upload_max_filesize`** era 2M na máquina antiga, e o sistema limita as fotos a 2 MB
  (`IMAGEM_MAX_MB`). Se a nova tiver outro valor, alinhar os dois.
- **Servidor:** `php -S localhost:8000 -t publico server.php`.

---

## 9. Pegadinhas e limitações conhecidas

Todas registradas em alguma decisão; reunidas aqui para não surpreender.

- Foto acima de 8 MB (`post_max_size`) faz o PHP descartar o formulário inteiro, inclusive
  o token: a resposta é **403 sem explicação** (D-48).
- PNG com transparência vira JPEG com fundo **preto** (D-48).
- O horário da reserva não mostra a data: pedido às 23h55 vence "às 00h10" (D-47).
- O `papel` fica congelado na sessão até o logout: rebaixar um administrador logado só vale
  depois que ele sair.
- O cadastro revela se um e-mail ou CPF já tem conta (D-43).
- Excluir pelo painel uma foto da carga de demonstração apaga um arquivo **versionado**:
  ele aparece como apagado no `git status`.
- Tabela da seção 2.3 lista só **operações próprias**: leituras (`listar`, `buscar`),
  cadastro (incluir, alterar, excluir) e auxiliares não entram — critério adotado na E6.
- A carga tem o Varsity M com **1 unidade**; bom para testar esgotado e concorrência.

---

## 10. Linha do tempo desta conversa

Para quem quiser entender como se chegou aqui.

- **31/08–09/09** — criação do `CLAUDE.md` a partir de um modelo; D-34 (sem Composer);
  correção do `ENTREGAS.md`, que descrevia a estrutura Laravel abandonada; D-35 (chaves
  compostas, a pedido da orientação sobre linha contínua); D-36 (`produto_cor`, a partir da
  dúvida do Felipe sobre o "círculo" no diagrama do Workbench); D-37 (onde mora o
  controlador). Repositório separado do Laravel, `LEIAME` → `README`, `CLAUDE.md`
  versionado.
- **13/10–19/10** — E3: login, sessão, CSRF, cadastro com validação no modelo (D-43, D-44).
  O combinado muda: o Claude passa a escrever o código, sempre com aprovação.
- **19/10–26/10** — E4: carrinho; D-09 reexaminado e mantido; D-45. O `CLAUDE.md` ganha as
  três travas.
- **26/10–03/11** — E5: corte do gateway por prazo (D-46); novo ritmo "uma entrega inteira
  por vez"; regra de modularizar; D-47. Teste da trava medido.
- **04/11** — E6 (meus pedidos) e E7 (painel, D-48), ambas testadas pelo Claude.
  Ajustes de estilo pedidos pelo Felipe: painel sem os quadrados, menu marcando a seção
  atual como os filtros da vitrine, paleta de cor nativa, rádios virando botões e caixas de
  seleção em quadrado.
- **23/11** — troca de máquina; este arquivo.
