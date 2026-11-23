# Redesign do site público Izzycar — Plano de implementação

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Redesenhar todas as páginas públicas da Izzycar (minimalista, premium, mobile-first) e deixar a internacionalização preparada e desligada (só PT-PT ativo).

**Architecture:** CSS novo (`public/css/izzy.css`, tokens `--iz-*`) + componentes Blade anónimos `x-iz.*` + layout novo `layouts.iz`, que convive com o layout antigo até todas as páginas migrarem. Texto estático das views vai para `lang/pt/*.php`; i18n via `config/locales.php`, middleware `SetLocale`, helpers e componente SEO que só emite `hreflang`/seletor quando há mais de um idioma ativo. Páginas migradas uma a uma; legado removido no fim.

**Tech Stack:** Laravel 12, PHP 8.2, Blade, Bootstrap/CSS manual (sem build novo), PHPUnit em sqlite (`Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations`).

**Spec:** `docs/superpowers/specs/2026-11-23-redesign-website-design.md`

## Global Constraints

- Branch `redesign/website-premium-i18n`; **nunca** fundir em `main` nem fazer push sem autorização do Pedro. Commits só quando pedidos, em PT: `tipo(âmbito): resumo`. O working tree traz alterações alheias (Movimentos/BO): fazer `git add` só dos ficheiros de cada tarefa, nunca `git add -A`.
- **Nunca** correr `migrate`, seeders ou `tinker` com escrita (a `.env` aponta para MySQL remoto). Sem migrations, sem alterar lógica de negócio, validações, emails, notificações, integrações nem o BO (`/gestao`).
- Sem build novo (sem Vite/Tailwind/npm): CSS/JS à mão em `public/`; ficheiros novos em `public/` têm de ser copiados à mão no deploy.
- Rotas e nomes de rotas mantêm-se (PT, sem prefixo). Campos (`name`), POSTs, honeypot, `throttle`/`antispam` dos formulários inalterados.
- Texto da BD (`Page`/`PageContent`, `Menu`, `Setting`) fica em PT na BD; só o texto estático das views vai para `lang/pt`. Header novo usa `lang/pt/nav.php`, não `Menu`/`MenuItem`.
- Copy em PT-PT, curta, sem superlativos ("melhores preços", "ofertas imperdíveis"), sem números/estatísticas/testemunhos inventados; sem afirmações novas de prazos, custos ou âmbito legal/fiscal. Marca "Izzycar" nunca traduzida.
- Identidade: `#B59151`, `#92642D`, `#111`; Montserrat (títulos), Open Sans (corpo), logótipos de `public/img`. Sem gradientes, sombras fortes (só foco), animações contínuas; raio 6–8 px.
- AA de contraste, foco visível, alvos ≥ 44 px, `alt` em imagens, `prefers-reduced-motion` respeitado, imagens com `width`/`height`, JS com `defer`, sem jQuery nas views novas.
- `/viaturas-filtradas` mantém parâmetros e forma do JSON; chaves de cache (`VehicleCache::key(...)`) e conteúdo do JSON-LD compatíveis.
- Testes existentes (`PublicLayoutAssetsTest`, `FormulariosPublicosLimitesTest`, `PublicPerformancePhase2Test`, `PublicVehicleListingCacheTest`, `FormularioImportacaoRobustezTest`) continuam verdes. `Tests\Feature\ExampleTest` já falhava: ignorar sem o esconder.

## Review Focus

- Visitante com `Accept-Language: de` e só `pt` ativo: recebe PT, sem redirecionamento, sem `hreflang` (Task 1, 2).
- Submissão do formulário de importação com JavaScript desligado: todas as etapas visíveis, um único POST válido (Task 6).
- Erro de validação no passo 3 de 4: a página volta com o passo com erros aberto e `old()` preservado (Task 6).
- Viatura sem foto de capa ou vendida/reservada: lista e detalhe não partem e o estado aparece (Task 9, 10).
- Título muito longo (marca/modelo/versão) e valores monetários grandes não partem o layout nem saem em formato EN (Task 9, 10, 11).
- Chave de tradução inexistente: o fallback mostra PT e o teste de cobertura falha em CI, não em produção (Task 15).

---

## Mapa de ficheiros

- `config/locales.php`, `app/Http/Middleware/SetLocale.php`, `app/Support/Locale.php`, `app/helpers_i18n.php` (autoload `files`) — infraestrutura i18n.
- `lang/pt/{site,nav,home,import,legalization,consignment,trade_in,selling,vehicles,news,simulator,forms,faq,footer,seo,legal}.php`.
- `public/css/izzy.css`, `public/js/izzy.js`, `public/fonts/` (Montserrat, Open Sans locais).
- `resources/views/components/iz/*.blade.php` — componentes; `resources/views/layouts/iz.blade.php` — layout.
- `resources/views/frontend/partials/iz/{jsonld,analytics,header,footer,mobile-menu}.blade.php`.
- `app/Http/Controllers/Frontend/SitemapController.php`.
- Páginas migradas mantêm o caminho `resources/views/frontend/*.blade.php`.
- Testes novos em `tests/Feature/Iz*Test.php` e `tests/Unit/Iz*Test.php`.

---

### Task 1: Fundações i18n (config, middleware, helpers)

**Files:**
- Create: `config/locales.php`, `app/Http/Middleware/SetLocale.php`, `app/Support/Locale.php`, `app/helpers_i18n.php`, `lang/pt/site.php`
- Modify: `config/app.php:83,96` (defaults `pt`), `app/Http/Kernel.php` (grupo `web`, depois de `StartSession`), `composer.json` (`autoload.files`), `.env.example` (`APP_LOCALE=pt`, `APP_FALLBACK_LOCALE=pt`)
- Test: `tests/Unit/IzLocaleTest.php`, `tests/Feature/IzSetLocaleTest.php`

**Interfaces:**
- Produces: `config('locales.enabled')` (`['pt']`), `config('locales.available')` (mapa `code => ['name','native_name','regional','intl']` para pt,en,fr,de,es), `App\Support\Locale::enabled(): array`, `Locale::current(): string`, `Locale::isMultilingual(): bool`, `Locale::resolve(Request): string`. Helpers: `localized_route(string $name, array $params = [], ?string $locale = null): string`, `locale_url(string $path, ?string $locale = null): string`, `iz_money(float $v, string $currency = 'EUR'): string`, `iz_number(float $v, int $decimals = 0): string`, `iz_date($date, string $format = 'd MMM y'): string`.

- [ ] **Step 1: Failing tests.** `IzLocaleTest`: `iz_money(18500)` ⇒ `"18 500 €"` com NBSP/NNBSP aceites (normalizar espaços antes de comparar); `iz_number(1234.5, 1)` ⇒ `"1234,5"` ou `"1 234,5"` (PT-PT; assert por regex `^1\D?234,5$`); `iz_date('2026-11-23')` contém `nov` e `2026`; `Locale::resolve` com `enabled=['pt']` devolve `pt` para `Accept-Language: de`. `IzSetLocaleTest` (com `config(['locales.enabled'=>['pt','en']])`): `Accept-Language: en` sem cookie ⇒ `app()->getLocale()==='en'`; cookie `iz_locale=pt` vence o header; prefixo `/en/...` vence o cookie; idioma não ativo ⇒ `pt`.
- [ ] **Step 2:** `php artisan test --filter=Iz` ⇒ FAIL (classes inexistentes).
- [ ] **Step 3:** Implementar. Ordem de resolução: prefixo da URL → cookie `iz_locale` → `Accept-Language` (primeiro idioma ativo que case) → `locales.default`; sempre filtrado por `enabled`. Middleware faz `app()->setLocale()`, `Carbon::setLocale()` e `setlocale` não é usado (usar `NumberFormatter`/`IntlDateFormatter` com `available[loc]['intl']`; `pt` ⇒ `pt_PT`). Não escrever cookie nem redirecionar quando `!isMultilingual()`.
- [ ] **Step 4:** `php artisan test --filter=Iz` ⇒ PASS; `php artisan test` ⇒ sem novas falhas além do `ExampleTest`.
- [ ] **Step 5: Commit** — `feat(i18n): infraestrutura de idiomas preparada (só pt ativo)` (apenas os ficheiros listados).

---

### Task 2: SEO componente, hreflang condicional e sitemap dinâmico

**Files:**
- Create: `resources/views/components/iz/seo.blade.php`, `app/Http/Controllers/Frontend/SitemapController.php`, `lang/pt/seo.php`
- Modify: `routes/frontend.php` (`GET /sitemap.xml` ⇒ `frontend.sitemap`; fora de `blockInProd`), `resources/views/frontend/partials/seo.blade.php` (só se necessário para convergir)
- Test: `tests/Feature/IzSeoTest.php`

**Interfaces:**
- Consumes: `Locale`, `localized_route`.
- Produces: `<x-iz.seo :title :description :canonical :image :noindex :seo />` — emite `<title>`, description, canonical absoluto (`url()`), `og:*` com `og:locale` de `available[loc]['regional']`; `hreflang` + `x-default` **só se** `Locale::isMultilingual()`. `SitemapController@index` devolve XML com URLs absolutas das rotas públicas estáticas + viaturas `show_online` + notícias publicadas, e `xhtml:link` por idioma ativo quando multilingue.

- [ ] **Step 1: Failing tests.** (a) `GET /sitemap.xml` ⇒ 200, `Content-Type` XML, contém `route('frontend.import')` absoluto, **não** contém `localhost` hard-coded nem `hreflang`; (b) com `locales.enabled=['pt','en']` contém `hreflang="en"` e `x-default`; (c) render do componente com 1 idioma não contém `hreflang`; (d) página com `noindex` emite `robots` correto.
- [ ] **Step 2:** correr `--filter=IzSeoTest` ⇒ FAIL.
- [ ] **Step 3:** Implementar. Sitemap usa os mesmos modelos/filtros que a listagem pública (`V3Vehicle where show_online`, notícias publicadas — ler `NewsController` para o critério) e `Cache::remember` 1h.
- [ ] **Step 4:** testes ⇒ PASS.
- [ ] **Step 5: Commit** — `feat(seo): componente seo, hreflang condicional e sitemap dinâmico`. **Nota de deploy** a registar em `docs/superpowers/plans/` ao fechar: não copiar `public/sitemap.xml` estático (a rota dinâmica só responde se o ficheiro for removido da pasta pública do domínio).

---

### Task 3: Design system — tokens, CSS e componentes

**Files:**
- Create: `public/css/izzy.css`, `public/js/izzy.js`, `public/fonts/montserrat/*`, `public/fonts/open-sans/*` (woff2, subconjunto latino), `resources/views/components/iz/{section,heading,button,link-arrow,feature,step,faq,field,input,select,checkbox,form-steps,cta-band,whatsapp-fab,breadcrumb,icon}.blade.php`
- Test: `tests/Feature/IzComponentsTest.php`

**Interfaces:**
- Produces (props ⇒ HTML): `<x-iz.section :tone="'default|soft|dark'" :id>`; `<x-iz.heading eyebrow title subtitle :as="'h1|h2'">`; `<x-iz.button :href :variant="'primary|secondary|ghost'" type>`; `<x-iz.feature :icon title text>`; `<x-iz.step :n title text>`; `<x-iz.faq :items="[['q'=>..,'a'=>..]]">` (`<details>/<summary>`, sem JS); `<x-iz.field name label :error hint>` com slot; `<x-iz.form-steps :steps>`; `<x-iz.icon name>` (SVG inline de um único conjunto linear: `shield, route, file-check, car, phone, mail, arrow-right, check, menu, close, whatsapp, search`); `<x-iz.whatsapp-fab :number :message>`.
- Tokens em `:root` com os valores do spec §5 (`--iz-bg:#fff; --iz-bg-soft:#faf8f5; --iz-text:#111; --iz-muted:#5f5f5f; --iz-line:#e8e4dd; --iz-accent:#92642D; --iz-accent-light:#B59151`), escala tipográfica `clamp()`, espaço de 4 px, `.iz-reveal` (opacity/translate, 200–400 ms, uma vez, desligado com `prefers-reduced-motion`).

- [ ] **Step 1: Failing tests.** `<x-iz.button>` com `href` renderiza `<a class="iz-btn iz-btn--primary">`; `<x-iz.field name="email" error="X">` renderiza `<label for="email">`, `aria-invalid="true"` e `aria-describedby`; `<x-iz.faq>` renderiza `<details>` por item; `<x-iz.icon name="inexistente">` não rebenta (render vazio). Todos via `Blade::render`.
- [ ] **Step 2:** `--filter=IzComponentsTest` ⇒ FAIL.
- [ ] **Step 3:** Implementar componentes e CSS. `izzy.js` (≤ 3 KB, `defer`): reveal por `IntersectionObserver`, header sólido ao scroll, abrir/fechar menu mobile, avanço/recuo de `form-steps` (sem JS os passos ficam todos visíveis). Fontes locais com `font-display: swap`.
- [ ] **Step 4:** testes ⇒ PASS. Inspeção manual de uma página de teste (`/_iz` só em `APP_ENV=local`, removida na Task 15) em 360, 768 e 1280 px.
- [ ] **Step 5: Commit** — `feat(frontend): design system Izzycar (tokens, css e componentes)`.

---

### Task 4: Layout `layouts.iz`, header, rodapé e navegação

**Files:**
- Create: `resources/views/layouts/iz.blade.php`, `resources/views/frontend/partials/iz/{jsonld,analytics,header,footer,mobile-menu}.blade.php`, `resources/views/components/iz/language-switcher.blade.php`, `lang/pt/{nav,footer}.php`
- Modify: `resources/views/frontend/partials/layout.blade.php` (passar a incluir `partials.iz.jsonld` e `partials.iz.analytics` extraídos tal e qual, para o layout antigo e o novo partilharem a mesma fonte)
- Test: `tests/Feature/IzLayoutTest.php` (e `PublicLayoutAssetsTest` verde)

**Interfaces:**
- Produces: layout com `@yield('title')`, `@yield('meta_description')`, `@yield('robots')`, `@stack('head'|'styles'|'scripts')`, `@yield('content')`, e `<html lang="{{ str_replace('_','-',app()->getLocale()) }}">` (PT ⇒ `pt-PT`). `lang/pt/nav.php`: `items` = Importação (`frontend.import`), Legalização (`frontend.legalization`), Viaturas (`vehicles.list`), Simulador (`frontend.cost-simulator`), Notícias (`frontend.news`), `cta` = "Pedir proposta" (`frontend.form-import`). `<x-iz.language-switcher>` não renderiza nada se `!Locale::isMultilingual()`.
- Consumes: `Setting::cached()` para telefone/email/redes (como o layout atual); consentimento/cookies de `partials/cookies.blade.php` reutilizado.

- [ ] **Step 1: Failing tests.** Página de teste que usa `layouts.iz` (rota temporária no teste via `Route::get` + `view()`): contém `lang="pt-PT"`, 5 links do menu a partir de `nav.items`, botão "Pedir proposta", WhatsApp FAB com `wa.me`, **não** contém `language-switcher` com 1 idioma, **contém-no** com 2; `gtag.js` não aparece no HTML inicial e `loadAnalytics();` ocorre 2 vezes (mesmas asserções de `PublicLayoutAssetsTest`).
- [ ] **Step 2:** FAIL.
- [ ] **Step 3:** Implementar. Header: transparente sobre hero (`data-header="overlay"` por página) e sólido ao scroll; mobile: botão abre ecrã inteiro. Rodapé: 3 colunas (serviços, empresa/legal, contacto), redes, link para cookies. Retomas, venda e consignação ficam no rodapé.
- [ ] **Step 4:** `--filter="Iz|PublicLayoutAssets"` ⇒ PASS.
- [ ] **Step 5: Commit** — `feat(frontend): layout iz com header, rodapé e navegação`.

---

### Task 5: Homepage

**Files:**
- Modify: `resources/views/frontend/index.blade.php` (reescrita sobre `layouts.iz`; mesmos dados do `VehiclesController@index`, sem tocar no controller), `resources/views/frontend/partials/vehicles-home.blade.php` (ou substituir por parcial `iz`)
- Create: `lang/pt/home.php`
- Test: `tests/Feature/IzHomeTest.php`

**Interfaces:** Consumes `x-iz.*`, `$page->seo`, `$last_vehicles`, `$vehicles_count`. Produces chaves `home.hero.{title,subtitle,cta_primary,cta_secondary}`, `home.services.items.{import,legalization,vehicles}.{title,text}`, `home.steps.items.{1..4}.{title,text}` (Pedido → Pesquisa e proposta → Compra e transporte → Legalização e entrega), `home.trust.items.{1..3}`, `home.cta.{title,text}`.

- [ ] **Step 1: Failing tests.** `GET /` ⇒ 200; exatamente um `<h1>`; contém link para `frontend.form-import` (CTA principal) e âncora `#servicos`; secção de viaturas aparece quando há `show_online` e não aparece (sem erro) quando não há; **não** contém números de estatística nem `testimonial`; o `<link rel="preload" as="image">` do hero mantém-se (ou o hero é tipográfico se não houver foto adequada — decisão 3 do spec); JSON-LD AutoDealer presente.
- [ ] **Step 2:** FAIL.
- [ ] **Step 3:** Implementar as 6 secções do spec §6. Hero: título "Importamos o seu carro. Tratamos de tudo."; escolher fotografia em `public/img` com `webp` responsivo já existente; sem foto adequada ⇒ hero tipográfico e registar o pedido de foto ao Pedro. Copy só com o que já consta do site.
- [ ] **Step 4:** `--filter=IzHomeTest` + `PublicPerformancePhase2Test` ⇒ PASS.
- [ ] **Step 5: Revisão do Pedro** (lista das frases novas), depois **Commit** — `feat(home): nova homepage minimalista`.

---

### Task 6: Padrão de página de serviço + Importação (formulário em etapas)

**Files:**
- Create: `resources/views/components/iz/service-page.blade.php`, `lang/pt/{import,faq,forms}.php`
- Modify: `resources/views/frontend/import.blade.php`, `resources/views/frontend/import-form-page.blade.php`, `resources/views/frontend/partials/import-form-modal.blade.php` (se ainda usado; senão remover na Task 15)
- Test: `tests/Feature/IzImportPageTest.php`; `FormularioImportacaoRobustezTest` e `FormulariosPublicosLimitesTest` verdes

**Interfaces:** `<x-iz.service-page :page :seo>` com slots `for_whom`, `includes`, `steps`, `faq`, `cta` — usado nas Tasks 7 e 8. Etapas do formulário: 1 identificação (`name`,`phone`,`email`,`buyer_type`), 2 o que procura (marca/modelo/anúncios/retoma, campos existentes), 3 pagamento e prazo (`payment_type`,`estimated_purchase_date`), 4 confirmação (`message`, `data_processing_consent`, `newsletter_consent`). **Nomes de campos, ação (`frontend.import-submit`), honeypot e `source`/`angariador` ocultos exatamente como hoje.**

- [ ] **Step 1: Failing tests.** `GET /importacao` e `GET /formulario-importacao` ⇒ 200 com `<form action="{{ route('frontend.import-submit') }}">` contendo todos os `name` do `validate()` de `ImportController::submitFormImport` (derivar a lista no teste lendo as chaves que o controller valida — copiar literalmente); com HTML sem JS todos os 4 passos estão no DOM (`data-step="1..4"`) e nenhum tem `hidden` no markup inicial; POST válido ⇒ mesmo redirecionamento/estado que `FormularioImportacaoRobustezTest`; POST inválido (sem `phone`) ⇒ redireciona com erro e o markup devolvido marca o passo 1 com `data-has-error` e preserva `old('name')`.
- [ ] **Step 2:** FAIL.
- [ ] **Step 3:** Implementar `service-page` e as duas views; JS de passos em `izzy.js` só adiciona `hidden` aos passos ≠ atual **depois** de carregar e abre o primeiro passo com `data-has-error`. Validação do cliente é só `required`/`type` nativos; mensagens vêm do servidor (sem duplicar regras).
- [ ] **Step 4:** `--filter="IzImportPage|FormularioImportacao|FormulariosPublicos"` ⇒ PASS.
- [ ] **Step 5: Revisão do Pedro** (FAQ/"o que inclui"), **Commit** — `feat(importacao): página de serviço e formulário em etapas`.

---

### Task 7: Legalização (+ estado público da legalização)

**Files:** Modify `resources/views/frontend/legalization.blade.php`, `resources/views/frontend/legalizations/status.blade.php`; Create `lang/pt/legalization_page.php` (o ficheiro `lang/pt/legalization.php` já existe e não se toca); Test `tests/Feature/IzLegalizationPageTest.php`.
**Interfaces:** Consumes `x-iz.service-page`. Produces chaves `legalization_page.*`.

- [ ] **Step 1: Failing tests.** `GET /legalizacao` ⇒ 200, um `<h1>`, CTA para `frontend.form-import`, FAQ em `<details>`; `GET /legalizacao/estado/{token}` com token válido (factory/fixture como em testes existentes de estado público — ver `WebhookSitemapEstadoPublicoCoberturaTest`) ⇒ 200 e link da fatura mantém `frontend.legalization.status.invoice`; token inválido ⇒ 404 como hoje.
- [ ] **Step 2:** FAIL. **Step 3:** Implementar; não mexer em tokens/segurança. **Step 4:** `--filter="IzLegalization|EstadoPublico"` ⇒ PASS.
- [ ] **Step 5: Revisão do Pedro**, **Commit** — `feat(legalizacao): nova página e estado público`.

---

### Task 8: Consignação, retomas e venda

**Files:** Modify `consignment.blade.php`, `consignment-form.blade.php`, `selling` view (localizar a view devolvida por `SellingController@getSellingPage`), view de retomas (idem `TradeInController@getTradeInPage`); Create `lang/pt/{consignment,trade_in,selling}.php`; Test `tests/Feature/IzServicePagesTest.php`.
**Interfaces:** Consumes `x-iz.service-page`, `x-iz.form-steps`. POSTs `frontend.trade-in-submit` e `consignment.evaluation.submit` mantêm-se (`throttle:5,1`, `antispam`).

- [ ] **Step 1: Failing tests.** `GET` de `/consignacao`, `/consignacao/avaliacao`, `/retomas`, `/venda` ⇒ 200, um `<h1>` cada; cada formulário contém o `action` da rota POST correspondente e todos os `name` validados no controller; POST inválido preserva `old()` e mostra erro junto do campo (`aria-describedby`).
- [ ] **Step 2–4:** FAIL → implementar → PASS (`--filter="IzServicePages|FormulariosPublicos"`).
- [ ] **Step 5: Revisão do Pedro**, **Commit** — `feat(frontend): consignação, retomas e venda no novo design`.

---

### Task 9: Viaturas — listagem (fusão desktop/mobile)

**Files:** Modify `resources/views/frontend/vehicles-list.blade.php`; Create `resources/views/frontend/partials/iz/vehicle-card.blade.php`, `lang/pt/vehicles.php`; Delete (na Task 15, não aqui) `vehicles-list-desktop/mobile`; Test `tests/Feature/IzVehiclesListTest.php`.
**Interfaces:** Consumes o JSON de `GET /viaturas-filtradas` (inalterado: manter estrutura e parâmetros). `vehicle-card` recebe `$vehicle` (`V3Vehicle` com foto de capa opcional). O JS de filtros em `izzy.js` consome o mesmo endpoint; antes de reescrever, ler como `vehicles-list-desktop`/`-mobile` o chamam.

- [ ] **Step 1: Failing tests.** `GET /viaturas` ⇒ 200 com cartões só de viaturas `show_online`; viatura sem foto de capa renderiza placeholder sem erro; estado `vendido`/`reservado` visível; título com 120 caracteres não parte (classe `iz-clamp-2` presente); preço via `iz_money` (`18 500 €` formato PT, não `€18,500`); `/viaturas-filtradas?brand=...` devolve o mesmo JSON que antes (comparar com `PublicVehicleListingCacheTest`); sem `.desktop-only`/`.mobile-only` no HTML.
- [ ] **Step 2:** FAIL. **Step 3:** Implementar vista única responsiva (filtros em painel recolhível em mobile). **Step 4:** `--filter="IzVehiclesList|PublicVehicleListingCache"` ⇒ PASS.
- [ ] **Step 5: Commit** — `feat(viaturas): listagem responsiva única no novo design`.

---

### Task 10: Viaturas — detalhe

**Files:** Modify `resources/views/frontend/vehicles-detail.blade.php`, `partials/contact-modal.blade.php`, `partials/share-modal.blade.php`; Test `tests/Feature/IzVehicleDetailTest.php`.
**Interfaces:** Consumes `VehiclesController@vehicleDetails` (não alterar). POST `contact.vehicle` (`throttle:5,1`, `antispam`) inalterado; JSON-LD do veículo idêntico em conteúdo.

- [ ] **Step 1: Failing tests.** `GET /viaturas/{brand}/{model}/{id}` ⇒ 200; JSON-LD `Vehicle`/`Product` igual ao atual (capturar o bloco atual como fixture no teste antes de alterar: `json_decode` e comparar chaves e valores); sem fotos ⇒ sem erro; viatura vendida mostra estado e esconde CTA de compra mantendo o contacto; formulário de contacto aponta para `contact.vehicle` com honeypot; sem `.desktop-only`/`.mobile-only`.
- [ ] **Step 2–4:** FAIL → implementar (galeria simples sem Swiper pesado se possível; se Swiper for mantido, `defer`) → PASS.
- [ ] **Step 5: Commit** — `feat(viaturas): detalhe responsivo único no novo design`.

---

### Task 11: Simulador de custos e resultado

**Files:** Modify `frontend/cost-simulator/simulator.blade.php`, `frontend/cost-simulator/result.blade.php`; Create `lang/pt/simulator.php`; Test `tests/Feature/IzSimulatorTest.php`.
**Interfaces:** Consumes `CostSimulatorController` (inalterado), formatadores `iz_money`/`iz_number`.

- [ ] **Step 1: Failing tests.** `GET /simulador-custos` ⇒ 200, campos com os mesmos `name`; resultado em `/simulador-custos/resultado/{token}` mostra valores em formato PT-PT e nenhum `NaN`/`€` antes do número; POST com `throttle:10,1` e `antispam` mantém-se (reutilizar fixture de testes existentes de simulador, se houver).
- [ ] **Step 2–4:** FAIL → implementar → PASS. **Step 5: Commit** — `feat(simulador): novo design e formatos PT-PT`.

---

### Task 12: Notícias (lista e artigo)

**Files:** Modify `frontend/news.blade.php`, `news-details.blade.php` (e remover as variantes `news-desktop/mobile` na Task 15); Create `lang/pt/news.php`; Test `tests/Feature/IzNewsTest.php`.

- [ ] **Step 1: Failing tests.** `/noticias` 200 (lista e lista vazia sem erro); `/noticias/{slug}` 200 com `<article>`, `<h1>` único, data via `iz_date`, JSON-LD `NewsArticle` mantido; slug inexistente ⇒ 404; corpo com HTML longo/imagem larga não excede `max-width` (classe `iz-prose`).
- [ ] **Step 2–4:** FAIL → implementar (coluna de leitura ≤ 65ch) → PASS. **Step 5: Commit** — `feat(noticias): leitura confortável no novo design`.

---

### Task 13: Proposta pública, registo de angariador e restantes páginas soltas

**Files:** Modificar views servidas por `ProposalController@detail`, `Frontend\AngariadorManualController`, `AngariadorRegistrationController`, `NewsletterController` (páginas de confirmação) e `coming-soon` — apenas apresentação sobre `layouts.iz`; Test `tests/Feature/IzMiscPagesTest.php`.
**Interfaces:** Não alterar tokens, URLs, `Route::post`, validação ou emails; `proposta/{code}` mantém noindex se já o tem.

- [ ] **Step 1: Failing tests.** Para cada rota pública restante listada em `routes/web.php` (proposta, `/seja-angariador`, `/manual-angariador`, `/registo-angariador`, newsletter): GET 200 (ou o status atual) e contém `layouts.iz` (marcador `data-layout="iz"`); `proposta/{code}` mantém `robots` como hoje.
- [ ] **Step 2–4:** FAIL → implementar → PASS (incluir testes existentes de proposta/angariador). **Step 5: Commit** — `feat(frontend): páginas restantes no novo layout`.

---

### Task 14: Privacidade, termos e cookies

**Files:** Modify `frontend/privacy.blade.php`, `terms.blade.php`, `partials/cookies.blade.php` (só enquadramento visual); Create `lang/pt/legal.php` apenas para microtexto de UI (títulos, "Última atualização"); Test `tests/Feature/IzLegalPagesTest.php`.
**Interfaces:** O texto jurídico **não é reescrito**; se movido para `lang/`, byte a byte.

- [ ] **Step 1: Failing tests.** `/politica-privacidade` e `/termos` (confirmar nome da rota em `routes/frontend.php`) ⇒ 200, mantêm um `<h1>`; o texto jurídico original aparece integralmente (capturar 3 frases-chave de cada como asserções); consentimento de cookies: `PublicLayoutAssetsTest` continua verde com o layout novo (mover as asserções para a rota `frontend.privacy`, que agora usa `layouts.iz`).
- [ ] **Step 2–4:** FAIL → implementar → PASS. **Step 5: Commit** — `feat(legal): privacidade, termos e cookies no novo design`.

---

### Task 15: Limpeza do legado e verificação final

**Files:**
- Delete (só depois de `grep -rn` confirmar zero referências): `frontend/vehicles-list-desktop|mobile`, `vehicles-detail-desktop|mobile`, `___vehicles-detail`, `antigo layout_ vehicles-list`, `news-desktop|mobile`, `social-mockup` (confirmar uso), `partials/{layout,header,menu*,frontend-footer*,mobile-bottom-nav,hero-section,servicos,horizontal-tabs,vertical-tabs,accordion-mobile}.blade.php` sem uso; rota `/_iz`; CSS antigo (`layout.css`, `novo-front.css`, `original.css`) **só** se nenhum ecrã (incl. login/BO) o referenciar — confirmar com `grep` em `resources/views`.
- Create: `tests/Feature/IzTranslationCoverageTest.php`

**Interfaces:** Teste de cobertura: (a) percorre `resources/views/frontend/**`, `layouts/iz`, `components/iz/**` e falha com texto visível em português fora de `__()`/`@lang` (heurística: nós de texto com letras acentuadas ou palavras PT comuns fora de comentários/`<script>`/`<style>`, com lista de exceções para conteúdo vindo da BD e texto jurídico); (b) extrai todas as chaves usadas em `__('...')`/`trans(...)`/`@lang` e falha se alguma não existir em `lang/pt`; (c) `config('locales.enabled')===['pt']` por omissão.

- [ ] **Step 1: Failing test** `IzTranslationCoverageTest` ⇒ FAIL com a lista de textos por migrar. **Step 2:** migrar o que falta para `lang/pt`. **Step 3:** apagar legado confirmado.
- [ ] **Step 4: Verificação final:** `php artisan test` (só `ExampleTest` pode falhar, como antes); percorrer manualmente todas as rotas públicas em 360/768/1280 px; verificar contraste, foco visível, `<h1>` único e Lighthouse manual (Performance/Acessibilidade/SEO); confirmar `route:list` sem rotas perdidas face a `main` (`git stash`-free: comparar com `git show main:routes/frontend.php`).
- [ ] **Step 5: Notas de deploy** em `docs/superpowers/plans/2026-11-23-redesign-website-deploy.md`: ficheiros a copiar de `public/` (`izzy.css`, `izzy.js`, `fonts/`, imagens novas), remover `public/sitemap.xml` estático, sem migrations, `php artisan view:clear` e limpeza de cache, publicação só após autorização do Pedro. **Commit** — `chore(frontend): remover legado e fechar redesign`.

---

## Auto-revisão

- **Cobertura do spec:** §5 design ⇒ Tasks 3–4; §6 home ⇒ 5; §7 páginas ⇒ 6–14; §8 i18n ⇒ 1, 2, 4, 15 (seletor construído na Task 4, gestão no BO fora de âmbito); §9 restrições ⇒ Global Constraints; §10 ordem ⇒ numeração; §11 decisões ⇒ Tasks 5 (hero), 4 (menu), 9–10 (fusão compatível), pontos de revisão do Pedro em 5–8.
- **Consistência de tipos:** `Locale::*`, `localized_route`, `iz_money/number/date`, `x-iz.service-page` e `x-iz.form-steps` têm assinatura única, definida nas Tasks 1, 3 e 6 e só consumida depois.
- **Proporção:** passos de teste descrevem asserções e valores do spec; corpos de código ficam para o implementador.
