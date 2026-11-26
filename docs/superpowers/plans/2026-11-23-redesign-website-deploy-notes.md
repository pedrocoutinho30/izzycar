# Redesign do site público — notas de deploy

Ramo `redesign/website-premium-i18n`. Publicar só depois de autorização do Pedro. O `git pull` **não** atualiza a
pasta pública do domínio: os ficheiros de `public/` copiam-se à mão.

> **Ordem de merge e estado do ramo.** `main` está em `2c14eb8`. O ramo `seo/otimizacao` empilha-se sobre
> `redesign/website-premium-i18n` (ainda **não** integrado em `main`) e sobre commits do dono que trazem **migrations**
> e ficheiros de `public/` (ver §0.3 e §1). Integrar por esta ordem: redesign, commits do dono, SEO — ou o ramo
> `seo/otimizacao` de uma só vez, que já os inclui. Nunca publicar só os commits de SEO.

## 0. Obrigatório no servidor, depois do `git pull`

1. **`composer dump-autoload -o`** — o `composer.json` passa a carregar `app/helpers_i18n.php` (`autoload.files`:
   `localized_route()`, `locale_url()`, `iz_money()`, `iz_number()`, `iz_date()`). Sem isto **todas** as páginas
   públicas dão erro 500 ("Call to undefined function localized_route()"). Não há dependências novas (nem composer
   nem npm): só regenerar o autoload.
2. `php artisan view:clear` e `php artisan cache:clear` (as views compiladas antigas e as caches públicas — menus,
   logótipo, definições — têm de ser refeitas).
3. **ATENÇÃO — este ramo traz 3 migrations (commits do dono, não do redesign/SEO).** Ficheiros:
   - `database/migrations/2026_11_09_100000_add_supplier_id_to_expenses_table.php` (`add_supplier_id_to_expenses`, commit `be03e02`)
   - `database/migrations/2026_11_24_100000_add_discount_price_to_v3_vehicles_table.php` (`add_discount_price_to_v3_vehicles`, commit `52bcafb`)
   - `database/migrations/2026_11_26_100000_create_legalization_requests_table.php` (`create_legalization_requests`, commit `5234f85`)

   **Risco no site público:** `V3Vehicle::scopePriceMax` consulta a coluna `discount_price`; se a migration não tiver
   corrido, `/viaturas?price_max=` e o endpoint JSON filtrado (`/viaturas-filtradas`) devolvem **erro 500**. Antes de
   publicar, confirmar que as 3 já correram em produção (consulta **só de leitura**, p.ex. verificar a tabela
   `migrations` ou a existência das colunas/tabela) **ou** correr `php artisan migrate` **apenas com autorização
   explícita do Pedro** (nunca por iniciativa própria). Nenhuma destas migrations vem do redesign nem do SEO: o
   redesign e o SEO, por si, não acrescentam migrations.
4. `.env` de produção: definir `APP_LOCALE=pt` e `APP_FALLBACK_LOCALE=pt` (ou deixá-los ausentes: o `config/app.php`
   passou o valor por omissão de `en` para `pt`). Nas rotas web o `SetLocale` força `pt` independentemente de
   `APP_LOCALE`; a definição continua a contar em contextos de consola, filas (queue) e mails, onde um `en` faria
   desaparecer os textos de `lang/pt`.

## 1. Ficheiros de `public/` a copiar à mão

> **ATENÇÃO — copiar `public/` a partir da versão COMMITADA, não da árvore de trabalho** (por exemplo
> `git show HEAD:public/css/izzy.css > destino/css/izzy.css`), porque a árvore pode ter edições por commitar do dono.
> Verificar com `git status --short -- public`. Em 2026-11-23 mostra `M public/css/izzy.css` e
> `M public/js/izzy-carousel.js`, ou seja, estes dois ficheiros diferem do HEAD e não devem ser copiados tal como estão.

Lista exata de `git diff --name-status 2c14eb8..HEAD -- public` (A = novo, M = alterado, D = apagado). Origem:
**R** = redesign, **S** = SEO, **D** = commits do dono (backoffice premium `e912c13`, legalização `5234f85`).

| Estado | Ficheiro | Origem | Nota |
|---|---|---|---|
| A | `public/js/izzy-select.js` | D | **Carregado em TODAS as páginas públicas** por `layouts/iz.blade.php`: se faltar, esse script dá 404 em todas as páginas. Copiar sempre. |
| A | `public/js/izzy-legalization-form.js` | D | Formulário de pedido de legalização |
| A | `public/js/izzy-quote.js` | D | |
| A | `public/css/admin-premium.css` | D | Backoffice |
| A | `public/js/admin-premium.js` | D | Backoffice |
| A | `public/js/admin-selects.js` | D | Backoffice |
| A | `public/css/izzy.css` | R (+S) | Design system; o SEO acrescenta as regras `.iz-related*` |
| A | `public/js/izzy.js` | R | Menu móvel e aviso de cookies |
| A | `public/js/izzy-carousel.js` | R | |
| A | `public/js/izzy-import-form.js` | R | Sem ele o formulário mostra JSON em bruto |
| A | `public/js/izzy-news.js` | R | |
| A | `public/js/izzy-simulator.js` | R | |
| A | `public/js/izzy-vehicle-detail.js` | R | |
| A | `public/js/izzy-vehicles.js` | R | |
| A | `public/fonts/montserrat/montserrat-latin-600-normal.woff2` | R | |
| A | `public/fonts/montserrat/montserrat-latin-700-normal.woff2` | R | |
| A | `public/fonts/montserrat/OFL.txt` | R | |
| A | `public/fonts/open-sans/open-sans-latin-400-normal.woff2` | R | |
| A | `public/fonts/open-sans/open-sans-latin-600-normal.woff2` | R | |
| A | `public/fonts/open-sans/OFL.txt` | R | |
| M | `public/robots.txt` | S | Copiar (ver §2) |
| D | `public/sitemap.xml` | S | **Apagar no servidor** (ver §2) |
| D | `public/css/layout.css` | R | Sem uso; pode ficar |
| D | `public/css/original.css` | R | Sem uso; pode ficar |
| D | `public/js/click-scroll.js` | R | Sem uso; pode ficar |

- Sem imagens novas: as que as páginas novas usam (`img/hero-640.webp`, `img/hero-1024.webp`, `img/logo-*`,
  `img/manual/*`) já estão no `main`.
- Copiar **todos** os ficheiros A e M acima (todos os JS e CSS, as fontes). Em especial `izzy-select.js` (todas as
  páginas), `izzy-import-form.js` (formulários) e `izzy.js` (menu móvel, cookies).
- Os D (`layout.css`, `original.css`, `click-scroll.js`) não são pedidos por nenhuma view: **não é preciso apagá-los no
  servidor**. O `sitemap.xml` estático é a exceção: **tem** de ser apagado.
- Fora desta lista nada mais muda em `public/` (`.htaccess`, `index.php`, `sw.js`, `manifest` iguais ao `main`).

## 2. Sitemap e robots.txt (SEO, Tarefa 1)

- **Apagar o `sitemap.xml` estático da pasta pública do domínio.** O ficheiro foi removido do repositório; o servidor
  passa a servir `/sitemap.xml` pela rota (`frontend.sitemap`, via `App\Support\Sitemap\SitemapBuilder`). Enquanto o
  ficheiro estático existir, tapa a rota (e o antigo tinha URLs `http://localhost`).
- O comando `sitemap:generate` (agendado diariamente no `Kernel`) **já não escreve em `public/`**: reconstrói a cache
  de 1 hora e grava uma cópia de inspeção em `storage/app/sitemap.xml` (disco privado). O problema de o ficheiro
  estático reaparecer e tapar a rota deixa de existir.
- **`public/robots.txt` tem de ser copiado à mão** para a pasta pública. `/storage/` passa a `Disallow` por omissão
  (o disco público ainda recebe ficheiros ligados a clientes) e só se abrem com `Allow` os prefixos que o site
  público serve: `/storage/v3-vehicles/*/photos/`, `/storage/news/covers/`, `/storage/news/gallery/`,
  `/storage/settings/` (logo; contém também a imagem da assinatura do prestador, não dá para estreitar),
  `/storage/photos/*/seo/` (imagens og). Mantêm-se os Disallow de `/gestao/`, `/api/`, `/proposta/`,
  `/legalizacao/estado/`, `/simulador-custos/resultado/`, `/newsletter/`, `/definir-password`,
  `/registo-angariador`, `/viaturas-filtradas` e `?page=`.
- Ficheiros de `public/` alterados nesta tarefa: `public/robots.txt` (copiar); `public/sitemap.xml` (apagar no servidor).
- **Confirmar `APP_URL=https://izzycar.pt` no `.env` de produção:** o comando `sitemap:generate` corre na CLI e usa
  `APP_URL`; avisa se for localhost/sem https. O comando já não preenche a cache servida (o `/sitemap.xml` HTTP
  usa o anfitrião real do pedido).
- **Porque é que o ficheiro estático tem de ser apagado:** o `.htaccess` tem `RewriteCond %{REQUEST_FILENAME} !-f`, ou
  seja, se existir um `sitemap.xml` real na pasta servida, o Apache entrega-o **antes** de a rota Laravel correr. Um
  `sitemap.xml` antigo (com `http://localhost`) esquecido no servidor tapa o novo. O `git pull` não o apaga (a pasta
  pública é uma cópia à parte): apagar à mão.
- **Verificações pós-deploy (obrigatórias):**
  - `curl -s https://izzycar.pt/sitemap.xml | head -3` — tem de mostrar `xmlns:image` e **nenhum** `localhost`
    (se aparecer `localhost` ou não houver `xmlns:image`, o ficheiro estático antigo ainda está a ser servido).
  - `curl -s https://izzycar.pt/robots.txt | grep "Allow: /storage/v3-vehicles"` — tem de devolver a linha `Allow`
    (senão o `robots.txt` antigo continua na pasta pública).
- Depois do deploy: abrir `https://izzycar.pt/sitemap.xml` e `https://izzycar.pt/robots.txt`, e **submeter
  `https://izzycar.pt/sitemap.xml` no Google Search Console** (Sitemaps).

### Checklist do dono (robots / ficheiros)

- Confirmar que `files:move-to-private --apply` já correu em produção (retomas, consignação, comprovativos,
  anexos de despesas e movimentos legados no disco público).
- O disco público ainda recebe média de inspeções, fotos de oportunidades de importação, imagens de propostas e a
  assinatura do prestador: recomenda-se movê-los para o disco privado (tarefa separada).
- Confirmar (consulta só de leitura) que os primeiros segmentos distintos de `v3_vehicle_photos.path` em produção
  coincidem com os prefixos `Allow` (`v3-vehicles/<id>/photos/`); fotos antigas noutro prefixo ficariam bloqueadas.
- As páginas com token estão em `Disallow` e `noindex`: o Google pode indexar o URL sem conteúdo se for ligado de
  outro sítio (aceite).

## 3. Definições (`settings`) esperadas em produção

- `phone` em formato internacional (`+351 9XX XXX XXX`): o WhatsApp (botão flutuante, home, detalhe de viatura,
  importação) usa os dígitos deste valor em `wa.me/…` e precisa do indicativo.
- `email`: rodapé, /brevemente, linha do tempo cancelada (se faltar, o bloco esconde-se).
- `logo`: header, menu móvel e rodapé (sem a definição usa o ficheiro local `img/logo-transparente.png`).
- `address`, `facebook`, `insta`, `vat_number`: rodapé, JSON-LD e páginas legais.
- `maintenance_mode`: continua a servir `/brevemente` (agora no layout novo, em modo "bare").

## 4. Depois de copiar

Percorrer em 360/768/1280 px: `/`, `/importacao`, `/formulario-importacao`, `/legalizacao`, `/viaturas` + um
detalhe, `/consignacao`, `/retomas`, `/venda`, `/simulador-custos`, `/noticias` + uma notícia, `/politica-privacidade`,
`/termos-condicoes`, `/seja-angariador`, `/registo-angariador`, `/brevemente`, `/sitemap.xml`. Enviar um formulário de teste (importação) e confirmar a
mensagem de sucesso (não JSON). Lighthouse manual (Performance, Acessibilidade, SEO).

## 5. Pontos para o Pedro decidir/confirmar (do registo do trabalho)

Detalhe e texto novo por página em `.superpowers/sdd/2026-11-23-redesign-website/pedro-review.md`.

- **/retomas** dava 500 desde 2025-12-03 (view apagada); foi recriada (com honeypot). Confirmar se a página deve
  existir (o rodapé já não a liga). Confirmar o sentido de **/venda** (CTA "Ver viaturas") e que a página CMS
  `venda-automovel` existe (sem ela, 404).
- **Simulador de custos:** o email ao cliente soma +300 € aos serviços, a página de resultado soma +200 €
  (`CostSimulatorController`, lógica não alterada) — escolher o valor e corrigir à parte.
- Envio sem JavaScript dos formulários públicos devolve JSON em bruto (o controller responde sempre JSON) — aprovar
  um redirect para pedidos não-JSON numa alteração à parte.
- `lang/pt/validation.php` (global, também afeta o backoffice): mensagens/atributos acrescentados (`phone` →
  "telemóvel", `condition` → "estado geral", `gearbox` → "caixa", `max.array` fala em "ficheiros") — confirmar
  ou neutralizar.
- Home: deixou de ter a ligação de avaliação Google e o CTA "Simular custos" no hero; "custos explicados antes de
  decidir" é um compromisso novo; a foto do hero parece gerada — enviar uma foto real. Testemunhos reais (escondidos
  se não houver).
- Logótipo só existe a dourado (~3:1 sobre o fundo escuro do rodapé) — considerar variante clara.
- Viaturas: cartões sem WhatsApp/partilha/potência no desktop; cartão mostra `year` (não `year_label`); detalhe
  sem a barra fixa "Pedir informações" nem os selos "Compra Segura/Processo Transparente"; "Resposta em menos de 24
  horas." mantido.
- Legalização: o JSON-LD diz "cálculo e pagamento de ISV" / "cotação gratuitamente", diferente do texto visível;
  confirmar que cada processo tem página de estado.
- Simulador: página de resultado (mostra o nome do cliente) continua indexável como antes — recomenda-se noindex.
- Notícias: saiu a barra lateral "Serviços" (ligações internas).
- /brevemente (também página de manutenção) responde 200 indexável — recomenda-se 503 ou noindex. Contactos de
  /brevemente e da linha do tempo cancelada passam a vir das definições.
- Proposta pública: migração mínima (estilo antigo mantido) — o "novo estilo" fica como trabalho futuro.
  `/definir-password` não foi migrada (é do backoffice).
- Termos: duas datas diferentes ("Junho de 2026" no topo, "Janeiro de 2026" no fim) — já era assim; escolher.
- Cookie `iz_locale` ficou fora da encriptação (`EncryptCookies::$except`) para o JS o ler — reverter é 1 linha.
- O seletor de idioma só aparece com mais de um idioma em `config/locales.php`; hoje só `pt`.

## 6. SEO Task 5 (ligações relacionadas, títulos, imagens de partilha)

- **`public/css/izzy.css`** muda (bloco "Ligações relacionadas", 4 regras `.iz-related*` no fim do ficheiro): copiar também.
  Sem isto o bloco "Veja também" das páginas de serviço aparece sem estilo. A lista completa de `public/` está na §1.
- Esta tarefa de SEO não acrescenta migrations (as 3 do ramo vêm de commits do dono: ver §0.3). `php artisan view:clear` e `php artisan cache:clear` depois do `git pull` (as páginas públicas estão em cache).
- Confirmar `APP_URL=https://izzycar.pt` em produção: `og:image`/`twitter:image` da ficha de viatura passam a usar `url()`
  (absoluto) em vez de `asset()` (relativo quando `ASSET_URL` não está definido).
- Depois do deploy: `docs/seo-checklist.md` (Search Console, Bing, Google Business Profile).

## 7. SEO fase B (páginas de aterragem por país de origem e por marca)

- Nova variável **`SEO_LANDINGS_ENABLED`** (por omissão `false`, já em `.env.example`). Com `false`: `/importar-carro/{origem}`
  e `/importar-carro/marca/{marca}` respondem 404, não entram no sitemap e nenhuma página liga para elas. Deixar a `false`
  no primeiro deploy; ligar (`SEO_LANDINGS_ENABLED=true` no `.env` de produção, depois `php artisan config:clear`/`config:cache`
  e `php artisan cache:clear`) **só depois de o Pedro rever o texto** (`lang/pt/landings.php`).
- Ao ligar, por omissão nenhuma aterragem é indexável (todas `noindex, follow`, fora do sitemap e sem ligações): um país só
  entra se estiver em `origin_indexable` (`config/seo_landings.php`), uma marca só com pelo menos `brand_min_stock` (3)
  viaturas em stock **e** texto próprio em `lang/pt/landings.php` (`brands.<slug>.intro`). Depois de os acrescentar, submeter
  de novo o sitemap no Search Console e correr `seo:audit` só num ambiente que não seja a BD de produção.
- Sem migrations nem ficheiros novos em `public/` nesta fase (as páginas usam estilos que já existem em `izzy.css`).
