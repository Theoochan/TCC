# Wonner — prompts para gerar as imagens

Imagens da loja (produtos, galeria e banners do carrossel da home), para gerar numa
ferramenta de imagem. Tudo aqui é material de apoio: nada nesta pasta é código do site.

| Arquivo | O que é |
|---|---|
| `PROMPTS.md` | este documento |
| `carrossel-home.html` | os 4 banners do carrossel da home (1440×720), com o texto já montado nas fontes da marca; falta só a foto |
| `previa/hero-01..04.png` | como os banners ficam hoje, com a área da foto vazia |
| `logo-referencia.png` | o W da marca, para anexar como imagem de referência na ferramenta |

---

## 1. Como usar

**Ferramenta.** Os prompts estão em inglês, porque as ferramentas respondem melhor assim.
Servem para ChatGPT (imagem), Gemini, Ideogram, Leonardo ou Midjourney. Para peça com
**texto estampado** (Tee "Est. MMXXV"), prefira ChatGPT ou Ideogram, que erram menos letra.

**Ordem.** Cole o **bloco de estilo** (seção 2) + o prompt da peça. Gere primeiro o Hoodie
navy; quando ficar bom, use essa imagem como referência de estilo nas próximas
("same lighting, backdrop and framing as the reference image"). É isso que faz a vitrine
parecer uma coleção e não doze fotos de lugares diferentes.

**Logo.** Nenhuma ferramenta desenha o W da Wonner de cabeça. Anexe o
`logo-referencia.png` e diga *"use the attached emblem for the embroidered logo"*. Se
mesmo assim sair torto, gere com o bordado liso e aceite: ninguém na banca vai conferir o
bordado com lupa.

**Cores.** As ferramentas não respeitam código hexadecimal à risca; os prompts descrevem a
cor em palavras e põem o hex do lado. Confira a foto ao lado da amostra da página do
produto — navy `#0f1e3d`, creme `#f4ecd8`, tijolo `#a63a2a`.

**Depois de gerar.**

- Fotos de produto: recorte em **3:4** e exporte **900×1200, JPG**, com o nome exato da
  tabela — é o que o `dml.sql` já espera em `publico/uploads/` e o tamanho das provisórias.
- Fotos dos banners: **quadradas**, exporte **1440×1440** (ou no mínimo 720×720) e salve em
  `fotos/hero-01.jpg` … `hero-04.jpg`, numa pasta `fotos/` ao lado do `carrossel-home.html`.
- Mantenha cada JPG abaixo de ~250 KB (qualidade 80 basta).

---

## 2. Bloco de estilo (cole antes de cada prompt)

**Fotos de produto (vitrine e galeria):**

```
Premium e-commerce product photograph for "Wonner", an American collegiate / ivy-league
inspired streetwear brand. Seamless warm sand-beige paper backdrop (#e8dcc0), soft diffused
studio light from the upper left, gentle natural shadow under the garment, true-to-life
fabric texture, sharp focus, centered with generous margin, vertical 3:4 composition.
Muted heritage palette. No text, no watermark, no props, no mannequin visible.
```

**Fotos editoriais (banners e foto com modelo):**

```
Editorial fashion photograph for "Wonner", an American collegiate / ivy-league inspired
streetwear brand. Shot on 35mm film, natural light, warm muted tones, subtle grain,
autumn mood, timeless and understated, like a vintage university yearbook reshot by a
modern fashion magazine. No text overlay, no watermark.
```

**Para evitar (campo "negative prompt", quando a ferramenta tiver):**

```
text artifacts, misspelled letters, extra logos, brand names, watermark, plastic sheen,
wrinkled cheap fabric, mannequin head, hanger, cluttered background, oversaturated colors,
deformed hands, extra fingers
```

---

## 3. Fotos de produto — vitrine (`ordem = 1`)

São as 10 imagens que o `dml.sql` já cadastra. Hoje elas existem como "IMAGEM PROVISÓRIA";
basta gerar e substituir o arquivo com o mesmo nome em `publico/uploads/`.

### 3.1 `varsity-rivalry-creme-navy-01.jpg` — Varsity "Rivalry" Wool · Creme/Navy

```
Front view, invisible ghost-mannequin style, of a classic varsity letterman jacket.
Body in cream / ecru boiled wool (#f4ecd8), sleeves in deep navy (#0f1e3d) pull-up
leather with a soft natural sheen, navy-and-cream striped rib knit collar, cuffs and hem,
cream snap buttons down the front, a navy embroidered chenille "W" emblem patch on the
left chest. Regular fit, structured shape, slightly open showing a glimpse of navy satin
lining.
```

### 3.2 `hoodie-own-navy-01.jpg` — Hoodie "Own" · Navy

```
Front view, invisible ghost-mannequin style, of a heavyweight oversized pullover hoodie
in deep navy blue (#0f1e3d), thick 450 gsm brushed-back fleece, dropped shoulders,
double-layer lined hood, waxed cotton drawcords with metal tips, wide ribbed cuffs and hem,
kangaroo pocket, a small cream embroidered emblem on the center chest. Relaxed boxy drape.
```

### 3.3 `hoodie-own-creme-01.jpg` — Hoodie "Own" · Creme

```
Same hoodie as the reference image, now in warm cream / ecru (#f4ecd8) heavyweight fleece,
with a small navy (#0f1e3d) embroidered emblem on the center chest. Same framing,
backdrop and lighting.
```

### 3.4 `tee-mmxxv-creme-01.jpg` — Tee "Est. MMXXV" · Creme

```
Flat lay seen from directly above of a regular-fit crew neck t-shirt in cream / ecru
cotton (#f4ecd8), 240 gsm combed cotton, neatly folded sleeves, with a navy (#0f1e3d)
vintage screen print on the chest: the words "EST." on a small line above "MMXXV" in a
bold collegiate slab-serif typeface, slightly cracked print texture.
```

### 3.5 `tee-mmxxv-navy-01.jpg` — Tee "Est. MMXXV" · Navy

```
Same t-shirt and composition as the reference image, now in deep navy cotton (#0f1e3d)
with the "EST. MMXXV" collegiate print in cream (#f4ecd8).
```

> Confira as letras: tem de ser **EST.** e **MMXXV**, nessa ordem. Se a ferramenta errar,
> peça a camiseta lisa e aplique a estampa depois por cima (no Canva ou no Photopea).

### 3.6 `bone-w-navy-01.jpg` — Boné "W" 6-panel · Navy

```
Three-quarter front view of a six-panel baseball cap in washed cotton twill, deep navy
(#0f1e3d), slightly faded vintage wash, curved structured brim, tonal stitching on the
brim, a cream (#f4ecd8) embroidered "W" emblem on the front panels. Cap resting on the
backdrop, a hint of the antique-brass metal buckle strap visible at the back.
```

### 3.7 `bone-w-tijolo-01.jpg` — Boné "W" 6-panel · Tijolo

```
Same cap as the reference image, now in brick red / terracotta washed twill (#a63a2a)
with a cream embroidered "W" emblem. Same angle, backdrop and lighting.
```

### 3.8 `tee-rivalry-patch-navy-01.jpg` — Tee "Rivalry Patch" · Navy

```
Front view, invisible ghost-mannequin style, of an oversized heavyweight t-shirt in deep
navy cotton (#0f1e3d), 260 gsm, dropped shoulders, thick ribbed collar, boxy fit, with a
sewn-on embroidered patch on the left chest: a small cream (#f4ecd8) shield-shaped
collegiate crest with a navy "W" emblem and a thin brick-red (#a63a2a) border, dense
high-relief embroidery.
```

### 3.9 `meia-w-navy-01.jpg` — Meia "W" par · Navy

```
Flat lay seen from directly above of a pair of crew-length athletic socks in deep navy
ribbed cotton (#0f1e3d), laid side by side slightly overlapping, with a cream (#f4ecd8)
"W" emblem knitted into the cuff and two thin cream stripes below it, visible rib
texture.
```

### 3.10 `varsity-rivalry-creme-navy-02.jpg` — Varsity, segunda foto da galeria

Essa já está no `dml.sql` como `ordem = 2`. Sugestão: costas da jaqueta.

```
Back view, invisible ghost-mannequin style, of the same cream wool varsity jacket with
navy leather sleeves from the reference image. Plain cream wool back, striped navy-and-
cream rib collar and hem visible. Same backdrop and lighting.
```

---

## 4. Fotos dos banners do carrossel da home

Formato **quadrado (1:1)**. Cada uma entra no lado da foto de um banner do
`carrossel-home.html`. Use o **bloco editorial** da seção 2 antes do prompt.

### 4.1 `fotos/hero-01.jpg` — Drop 03 · Varsity (banner navy)

```
Square 1:1. A young adult model, three-quarter body, wearing a cream wool varsity jacket
with navy leather sleeves and a navy "W" chest patch over a plain white tee and dark
trousers, standing in front of an old red-brick university building with ivy, autumn
leaves on the ground, golden late-afternoon light, looking slightly away from the camera,
confident and calm.
```

### 4.2 `fotos/hero-02.jpg` — Hoodie "Own" (banner creme)

```
Square 1:1. Two young adult friends sitting on old wooden stadium bleachers on an overcast
autumn day, one wearing an oversized navy heavyweight hoodie, the other an oversized cream
hoodie, both with small embroidered chest emblems, relaxed poses, hoods down, an empty
sports field softly out of focus behind them.
```

### 4.3 `fotos/hero-03.jpg` — Acessórios (banner tijolo)

```
Square 1:1 still life. On a worn wooden locker-room bench: a brick-red washed twill
six-panel cap with a cream embroidered "W" emblem, and a pair of navy ribbed crew socks
with a cream "W" on the cuff, loosely placed beside a folded cream t-shirt. Old navy metal
lockers in the background, soft window light from the side, quiet nostalgic mood.
```

### 4.4 `fotos/hero-04.jpg` — Tee "Est. MMXXV" (banner areia)

```
Square 1:1. A young adult model, waist-up, wearing a cream crew neck t-shirt with a navy
collegiate slab-serif print reading "EST. MMXXV" on the chest, leaning against the wall of
an old school gymnasium with wooden floor and a faded painted line, warm indirect light,
relaxed expression.
```

> Nos banners 4.1 e 4.4 há pessoa: gere modelos fictícios, sem pedir rosto de ninguém
> conhecido. Para a banca, isso é também o mais seguro em direito de imagem.

---

## 5. Fotos extras para a galeria (opcional)

Para o carrossel da página do produto (E9) ter o que passar, cada produto pode ganhar
duas fotos a mais. Os nomes seguem o padrão que já existe (`<peça>-<cor>-0N.jpg`).

**Atenção:** só o `varsity-...-02.jpg` está no `dml.sql`. As demais **não aparecem na
loja** até serem cadastradas em `imagem_produto` (com `ordem` 2 e 3) — pelo envio de foto na
tela do produto do painel admin (`/admin/produto?id=N`), ou acrescentando linhas no `dml.sql`. Essa escolha é sua.

| Arquivo | Prompt (depois do bloco de estilo) |
|---|---|
| `varsity-rivalry-creme-navy-03.jpg` | *Close-up macro detail of the cream boiled wool meeting the navy pull-up leather sleeve seam, with the chenille "W" patch and striped rib cuff in frame. Shallow depth of field.* |
| `hoodie-own-navy-02.jpg` | *Back view, ghost-mannequin, of the navy heavyweight hoodie from the reference, hood laid flat showing the double-layer lining.* |
| `hoodie-own-navy-03.jpg` | *Close-up detail of the navy fleece hoodie: waxed cotton drawcord with metal tip, small cream embroidered chest emblem, heavy fleece texture.* |
| `hoodie-own-creme-02.jpg` | *Back view, ghost-mannequin, of the cream heavyweight hoodie from the reference.* |
| `tee-mmxxv-creme-02.jpg` | *Close-up of the navy "EST. MMXXV" screen print on cream cotton, cracked vintage print texture, fabric weave visible.* |
| `tee-mmxxv-navy-02.jpg` | *Close-up of the cream "EST. MMXXV" screen print on navy cotton, cracked vintage print texture.* |
| `bone-w-navy-02.jpg` | *Back view of the navy six-panel cap showing the antique-brass metal buckle strap and the faded twill.* |
| `bone-w-tijolo-02.jpg` | *Side profile of the brick-red six-panel cap, curved brim, embroidered "W" visible at the front.* |
| `tee-rivalry-patch-navy-02.jpg` | *Macro close-up of the embroidered cream shield patch with navy "W" and brick-red border, sewn on navy cotton, dense raised stitches.* |
| `meia-w-navy-02.jpg` | *Close-up of the navy ribbed sock cuff with the knitted cream "W" and two cream stripes.* |

Para a foto **com modelo** de qualquer peça (boa como última da galeria), use o bloco
editorial e: *"Full-body photo of a young adult model wearing [peça], plain sand-beige
studio wall (#e8dcc0), neutral standing pose, vertical 3:4."*

---

## 6. Banners: quando as fotos estiverem prontas

1. Crie `fotos/` ao lado do `carrossel-home.html` e salve as quatro fotos com os nomes da
   seção 4.
2. Abra o `carrossel-home.html` no navegador: cada banner já aparece com a foto.
3. Para virar imagem, tire um print de cada banner (1440×720) — ou mande as fotos de
   volta para o Claude, que exporta os PNG finais.

O texto dos banners (preço, chamada) vem do `dml.sql` e do desenho da homepage; se mudar
um preço, troque no HTML.
