# Pendências

Arquivo de trabalho. **O objetivo é sempre zerar.**

Cada pendência sai daqui de uma de três formas:

1. **Decidida** → vira uma entrada em [DECISOES.md](DECISOES.md) e é apagada daqui.
2. **Descartada** → vira uma linha na seção "Fora de escopo" de [DECISOES.md](DECISOES.md) e é apagada daqui.
3. **Executada** → o artefato passa a existir (diagrama, seção escrita, tela corrigida) e é apagada daqui.

Nada é resolvido "silenciosamente": se saiu daqui, ou está registrado lá, ou o artefato
está no repositório. É o registro de decisões que sustenta o capítulo de justificativas
do TCC.

Prefixos: `RQ` requisitos e regras de negócio · `MD` modelo de dados ·
`TP` tipos e DDL · `DV` divergência entre artefatos do documento ·
`DG` diagramas · `DS` correção nos arquivos de design ·
`DOC` seções do documento e apresentação.

Prioridade: 🔴 bloqueia · 🟡 importante · ⚪ pode esperar

Responsáveis: **Igor** — documento, diagramas e slides · **Felipe** — código e telas.

---

## Em aberto

| Código | Resp. | Prio | Item | Depende de |
|---|---|---|---|---|

| `DOC-06` | Igor | 🟡 | Transcrever o `TCC.md` para o documento oficial | contínuo |
| `DG-01` | Igor | 🟡 | Redesenhar os três diagramas (2.3, 2.4) | — |
| `DG-02` | Igor | ⚪ | Desenhar o diagrama de casos de uso (2.2) | — |
| `DOC-05` | Igor | 🟡 | Escrever a seção 5 — referências | — |
| `DOC-02` | Igor | 🟡 | Escrever a seção 3 — interfaces de vídeo e impressas | telas prontas (E9) |
| `DOC-04` | Igor | 🟡 | Escrever a seção 4.4 — cinco consultas dos relatórios | E8 ✅ |
| `DOC-03` | Igor | ⚪ | Escrever a seção 4.1 — protótipo | telas prontas (E9) |
| `DOC-07` | Igor | 🟡 | Slides da apresentação | documento fechado |
| `DOC-08` | Felipe | 🟡 | Escrever o texto dos termos de consentimento (LGPD) em `/termos` | — |

Os quatro primeiros não dependem de nada e podem começar hoje.

---

## Documento (Igor)


### DOC-02 🟡 Seção 3 — Interfaces

Hoje só existem os títulos. Precisa de:

- **3.1.1 Cadastros** e **3.1.2 Movimentações** — capturas das telas do sistema rodando
- **3.2 Interfaces impressas** — os cinco relatórios da seção 1.4.3-C: Vendas por Cliente ·
  Produtos Vendidos · Vendas por Tamanho · Estoque de Produtos · Pagamentos Recebidos

Depende das telas existirem. A vitrine e a página de produto já rodam; o resto vem com as
entregas E3 a E8.

### DOC-03 ⚪ Seção 4.1 — Protótipo

Não escrita. Os quatro arquivos de design em `docs/design/` são o protótipo e servem de
material.

### DOC-04 🟡 Seção 4.4 — Consultas dos relatórios

Não escrita. As cinco consultas SQL definidas em `D-17` estão prontas e testadas (E8):
ficam juntas em `incluir/modelos/Relatorio.php`, cada uma com um comentário do que
mostra. O texto da seção sai delas. As situações que contam como venda estão em
`Venda::sqlVendida()` — `pago`, `separado`, `enviado`, `entregue` (D-17 regra 1,
complementada pelo D-49).

### DOC-05 🟡 Seção 5 — Referências

O corpo do texto já cita sete obras, mas a lista não existe. As citações usadas, com a
seção onde aparecem:

Visure Solutions (1.4) · Castro (2016) (1.4.1) · Brito (2010) (1.4.2) ·
Clemente (2024) (1.5) · Ramos (2013) (2.2) · Braz Junior (2007) (2.3) ·
Araújo (2008) (2.4).

**Não depende de mais nada** — é a tarefa mais rápida da lista.

### DOC-06 🟡 Transcrição para o documento oficial

O `TCC.md` é a cópia de trabalho e muda junto com o código. O documento oficial é derivado
dele. Para saber o que releer, a tabela de estado no topo do `TCC.md` traz duas linhas:

- **Decisões aplicadas ao `TCC.md`** — atualizada por quem edita o arquivo
- **Transcritas para o documento oficial** — atualizada pelo Igor ao transcrever

A diferença entre as duas é o que falta transcrever.

Ao exportar, apagar o bloco entre os comentários `SEÇÃO DE TRABALHO — APAGAR ANTES DE
EXPORTAR` e `FIM DA SEÇÃO DE TRABALHO`.

### DOC-07 🟡 Slides da apresentação

Ainda não começados. Material que já existe pronto para virar slide:

- `DECISOES.md` — 53 decisões com alternativas descartadas; a seção "Alternativas
  descartadas" de cada uma responde a "por que não fizeram de outro jeito?"
- `D-38` — o padrão de projeto adotado (Table Data Gateway, Fowler), com a comparação
  contra modelo único e contra agregados de DDD
- `D-36` — a modelagem de `produto_cor`, que é o ponto mais interessante do modelo
- `D-01` e `D-46` — reserva de estoque e confirmação idempotente do pagamento simulado, o
  núcleo técnico do trabalho. O `D-06` (gateway) foi revogado pelo `D-46`: vale um slide
  sobre a mudança de escopo e o motivo

---

## Diagramas (Igor)

### DG-01 🟡 Substituir as três imagens de diagrama
As especificações estão escritas no `TCC.md` (2.1, 2.3.1 e 2.4.1) e conferem com as
50 decisões. Falta reproduzi-las nas ferramentas e trocar os PNG em `docs/diagramas/`:

- **2.1 Diagrama geral** — árvore de módulos (8 cadastros, 4 movimentações, 5 relatórios)
- **2.3 Diagrama de classes** — 13 classes, operações próprias e multiplicidades (Astah)
- **2.4 Modelo relacional** — 13 relações, chaves e restrições (MySQL Workbench)

O diagrama Mermaid em 2.4.1 serve para conferir o modelo antes de redesenhar.

**Ao redesenhar a 2.3 (D-38):** manter as operações **sem** as chaves identificadoras —
`galeria()`, e não `galeria(produtoId, corId)` —, porque em UML o objeto carrega a própria
identidade. E acrescentar ao texto da seção a frase que liga diagrama e código:

> O diagrama representa o modelo em UML, onde cada objeto carrega a própria identidade. A
> implementação adota *Table Data Gateway*, com métodos estáticos por tabela, de modo que as
> chaves que o objeto carregaria aparecem como parâmetros no código: `galeria()` do diagrama
> corresponde a `ProdutoCor::galeria($produtoId, $corId)`.

**Operações novas na tabela da 2.3, a levar para o diagrama (E4, 2026-10-26):**
`CarrinhoItem` ganhou `total()`, `aviso()` e `avisoEstoque()` (D-45). A tabela de operações
do `TCC.md` já está atualizada; falta o diagrama no Astah acompanhar.

**E5 (2026-10-26), mesma situação:** `Venda` perdeu `reservarEstoque()` e `liberarReserva()`
— a reserva é o próprio item do pedido dentro do prazo — e ganhou `confirmar()` e `expirar()`;
`Pagamento` perdeu `iniciarCobranca()`, `confirmar()` e `expirar()`, que eram do gateway
(D-46), e ganhou `registrar()`. `confirmar()` passou de `Pagamento` para `Venda` porque
altera quatro tabelas (D-38, D-47).

**E13 (2026-11-26):** `Venda` ganhou `desistir()` — o cliente cancela o pedido que ainda não
pagou (D-53). A tabela da 2.3 no `TCC.md` já está atualizada; falta o diagrama no Astah.

### DG-02 ⚪ Diagrama de casos de uso ausente
A seção 2.2 tem apenas o parágrafo teórico, e a 1.4.1 afirma que cada requisito "inclui
o caso de uso associado" — nenhum RF cita. Com os 16 RF definidos, é montável.
**Fazer:** desenhar o diagrama e associar cada RF ao seu caso de uso.

---

## Documento e telas (Felipe)

### DOC-08 🟡 Texto dos termos de consentimento

O `D-20` grava `usuario.consentimento_em` e `usuario.versao_termos` para **provar** o
consentimento, como a LGPD exige. O mecanismo já existe: a constante `TERMOS_VERSAO` em
`config.php`, a página `publico/paginas/termos.php` na rota `/termos`, e o link na caixa de
aceite do cadastro, abrindo em aba nova. A página hoje mostra um **aviso de rascunho** no
lugar do texto.

**Fazer:** escrever o texto — quais dados são coletados, para quê, por quanto tempo, e como
pedir a eliminação (que o D-20 define como anonimização) — e trocar o aviso por ele. Enquanto
não existir, o D-20 está cumprido só pela metade: registra-se aceite a um rascunho.
