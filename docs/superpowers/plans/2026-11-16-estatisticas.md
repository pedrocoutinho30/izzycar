# Estatísticas do site no backoffice — plano de implementação

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Recolher eventos do site público (com consentimento) numa tabela própria e mostrá-los em `/gestao/estatisticas` (só admins) com dois separadores, períodos e CSV.

**Architecture:** O browser envia eventos por beacon para `POST /_a`; `AnalyticsIngestService` valida, normaliza, cifra identificadores e grava em `analytics_events`. `AnalyticsReportService` agrega ao consultar (SQL portável sqlite/MySQL) e o `AnalyticsController` (fino) serve a página e o CSV. Purga noturna aos 395 dias.

**Tech Stack:** Laravel 12, PHP 8.2, MySQL (testes em sqlite), Blade, Chart.js 4 (o BO já o usa por CDN), PHPUnit.

**Spec:** `docs/superpowers/specs/2026-11-16-estatisticas-design.md` (ler primeiro, incluindo «Decisões acrescentadas após a revisão»).

## Global Constraints

- Interface e comentários em português de Portugal; nomes de domínio em português quando já o são.
- **Nunca correr `migrate`, seeders, `tinker` com escrita** nem comandos que alterem dados contra o `.env` local (MySQL remoto = produção). Verificar só com testes (sqlite em memória). A entrega diz «falta correr `php artisan migrate` em produção».
- Migration: nomes explícitos e curtos de índices (≤64 caracteres). Nunca editar migrations já aplicadas.
- Testes: classes com BD usam `Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations`. `php artisan test`; o `ExampleTest` já falhava antes (ignorar, não esconder). SQL só de MySQL (`DATE()`, `HOUR()`, `FIELD()`) não é permitido nas agregações: ver a decisão das colunas `local_date`, `local_hour`, `ts` na Task 1.
- Controllers finos em `app/Http/Controllers/Admin`; lógica em `app/Services`; valores fechados em `app/Enums` com o trait `HasOptions`; views em `resources/views/admin/v2` com `layouts.admin-v2`.
- Cada rota nova de `/gestao` fica coberta por `config/permissions.php` (lista `admin_only`); o `PermissionCatalogTest` tem de passar.
- Nunca gravar IP, user-agent, emails, telefones, conteúdo de formulários nem texto livre. Ids de visitante/sessão só como HMAC (chave da app); nunca aparecem na página nem nos CSV.
- Eventos aceites (lista fixa): `page_view`, `vehicle_view`, `filter_used`, `form_view`, `form_start`, `form_submit`. Formulários ∈ {`importacao`, `retoma`, `consignacao`, `simulador`, `contacto`}. Sem «online agora», sem `heartbeat`.
- Retenção 395 dias; intervalo personalizado máximo 366 dias; períodos em Europe/Lisbon; resposta de `/_a` sempre `204`; limite `throttle:120,1`; sem fila.
- Commits em português `tipo(âmbito): resumo`, terminados com `Co-Authored-By: Claude Sonnet 5.5 <noreply@anthropic.com>`. **Só fazer commit quando o Pedro pedir**; o ficheiro `resources/views/frontend/partials/frontend-footer-desktop.blade.php` e a mudança dos fornecedores (migration `2026_11_09_...`) são trabalho por commitar do Pedro e ficam fora destes commits.

## Review Focus

1. Pedido sem consentimento ou com corpo inválido/lixo → `204` e nada gravado (o servidor nunca revela falha).
2. URL com dados pessoais na query (`?email=a@b.pt&utm_source=x`) → só o caminho sem query é guardado; `utm_source`/`utm_medium` só se forem curtos e alfanuméricos.
3. Bots e user-agents vazios → ignorados.
4. Período sem nenhum evento → zeros, gráfico sem buracos e sem divisão por zero; intervalo > 366 dias ou datas invertidas → corrigido/rejeitado com mensagem, nunca uma consulta enorme.
5. CSV com valores que começam por `= + - @` → prefixados com `'`; o relatório pedido fora da lista → 404.
6. Visualização de viatura com referência inexistente ou `show_online=false` → ignorada.

---

### Task 1: Esquema, modelo, enum e purga

**Files:**
- Create: `database/migrations/2026_11_16_100000_create_analytics_events_table.php`
- Create: `app/Models/AnalyticsEvent.php`, `app/Enums/AnalyticsEventType.php`, `app/Enums/AnalyticsForm.php`
- Create: `app/Console/Commands/PurgeAnalyticsEvents.php`
- Modify: `app/Console/Kernel.php` (agendar `analytics:purge` diário com `$this->protegido(..., 60)`)
- Test: `tests/Feature/AnalyticsPurgeTest.php`

**Interfaces:**
- Produces: tabela `analytics_events` com `id`, `event` (varchar 30), `visitor_hash` (char 64), `session_hash` (char 64), `path` (varchar 255, nullable), `referrer_host` (varchar 120, nullable), `utm_source`/`utm_medium` (varchar 50, nullable), `device` (varchar 10), `browser` (varchar 30), `vehicle_ref` (varchar 100, nullable), `vehicle_brand`/`vehicle_model`/`vehicle_version` (varchar 100, nullable), `form` (varchar 20, nullable), `filter_name` (varchar 20, nullable), `filter_value` (varchar 50, nullable), `ts` (unsigned int, epoch UTC), `local_date` (date, Lisbon), `local_hour` (tinyint, Lisbon), `created_at`. Índices com nomes curtos: `ae_date_event`, `ae_session`, `ae_visitor`, `ae_vehicle`. `AnalyticsEvent` sem `updated_at` (`const UPDATED_AT = null`), `$guarded = []`.
- Produces: `AnalyticsEventType::{PageView,VehicleView,FilterUsed,FormView,FormStart,FormSubmit}` (valores snake_case do contrato), `AnalyticsForm::{Importacao,Retoma,Consignacao,Simulador,Contacto}` com `label()`; comando `analytics:purge` (apaga `ts` mais antigo que 395 dias; devolve 0).

- [ ] **Step 1: Write the failing test** `test_purge_apaga_so_eventos_com_mais_de_395_dias`: cria dois eventos (um com `ts` de há 396 dias, outro de há 10) e afirma que depois de `$this->artisan('analytics:purge')->assertSuccessful()` só resta o recente; `test_purge_esta_agendado_diariamente` verifica que o `Schedule` contém `analytics:purge`.
- [ ] **Step 2: Run** `php artisan test tests/Feature/AnalyticsPurgeTest.php` → FAIL (tabela/comando em falta).
- [ ] **Step 3: Implement** migration (com `down` a apagar a tabela), modelo, enums e comando; agendar no `Kernel`.
- [ ] **Step 4: Run** o teste → PASS.
- [ ] **Step 5: Commit** (só se o Pedro tiver pedido): `feat(estatisticas): tabela de eventos e purga noturna`.

### Task 2: Serviço de ingestão

**Files:**
- Create: `app/Services/AnalyticsIngestService.php`
- Test: `tests/Feature/AnalyticsIngestServiceTest.php`

**Interfaces:**
- Consumes: `AnalyticsEvent`, `AnalyticsEventType`, `AnalyticsForm` (Task 1); `V3Vehicle` (`where('show_online', true)->where('reference', …)`; colunas `brand`, `model`, `version`).
- Produces: `AnalyticsIngestService::record(array $payload, ?string $userAgent, ?string $referer): bool` — devolve `true` se gravou, `false` se ignorou. Nunca lança. `payload` chaves: `e` (evento), `v` (visitante), `s` (sessão), `p` (caminho/URL completo), `r` (referrer), `ref` (referência da viatura), `f` (formulário), `fn`/`fv` (nome/valor do filtro). Constantes públicas `FILTROS = ['brand','model','year','fuel','price_max','km_max']`.
- Regras: evento fora da lista → `false`; `v`/`s` ausentes ou fora de `^[A-Za-z0-9_-]{16,64}$` → `false`; user-agent vazio ou bot (`bot|crawl|spider|slurp|headless|lighthouse|preview|curl|wget`) → `false`; guardar `hash_hmac('sha256', valor, config('app.key'))`; caminho = `parse_url(PHP_URL_PATH)` limitado a 255, sem query; páginas fora do site público (`/gestao`, `/login`, `/_a`) → `false`; colapsar `/viaturas/{x}/{y}/{z}` em `/viaturas/*` e `/noticias/{slug}` em `/noticias/*` (verificar o nome real da rota de notícias em `routes/frontend.php`); `referrer_host` = host do `r` se diferente do host da app (senão `null`); `utm_*` lidos da query de `p`, só `^[A-Za-z0-9_.-]{1,50}$`; device `mobile|tablet|desktop` e browser `Chrome|Safari|Firefox|Edge|Opera|Samsung|Outro` por padrões simples do user-agent (o user-agent não se guarda); `vehicle_view` resolve marca/modelo/versão pela referência (desconhecida ou `show_online=false` → `false`); `filter_used` só com `fn ∈ FILTROS`, valor `trim`+máx. 50 caracteres e não vazio; `form_*` só com `f ∈ AnalyticsForm`; `ts = time()`, `local_date`/`local_hour` de `now('Europe/Lisbon')`.

- [ ] **Step 1: Write the failing tests** (nomes e assertions): `test_page_view_grava_hash_e_normaliza_caminho` (payload com `p='https://izzycar.pt/viaturas/bmw/x3/REF1?email=a@b.pt&utm_source=fb'` → `path='/viaturas/*'`, `utm_source='fb'`, `visitor_hash` com 64 caracteres e diferente do `v` enviado; nenhuma coluna contém `a@b.pt`); `test_ignora_evento_invalido_bot_e_ids_maus` (3 casos → `false`, `AnalyticsEvent::count()===0`); `test_ignora_paginas_do_backoffice`; `test_vehicle_view_resolve_marca_modelo_versao_no_servidor` e `test_vehicle_view_ignora_viatura_offline_ou_inexistente`; `test_filter_used_so_aceita_filtros_conhecidos_e_trunca_valor`; `test_form_so_aceita_formularios_conhecidos`; `test_referrer_interno_nao_conta_como_origem`; `test_local_date_e_hora_em_lisboa` (com `Carbon::setTestNow` à meia-noite UTC de uma data de verão → `local_hour=1`).
- [ ] **Step 2: Run** `php artisan test tests/Feature/AnalyticsIngestServiceTest.php` → FAIL.
- [ ] **Step 3: Implement** `AnalyticsIngestService` conforme as regras acima (um `try/catch Throwable` à volta de tudo, com `report($e)`, devolvendo `false`).
- [ ] **Step 4: Run** → PASS.
- [ ] **Step 5: Commit** (se pedido): `feat(estatisticas): serviço de ingestão de eventos`.

### Task 3: Endpoint `POST /_a`

**Files:**
- Create: `app/Http/Controllers/Frontend/AnalyticsCollectController.php`
- Modify: `routes/frontend.php` (rota `POST /_a`, nome `analytics.collect`, `middleware('throttle:120,1')`, fora do grupo `blockInProd`); `app/Http/Middleware/VerifyCsrfToken.php` (`'_a'` em `$except`)
- Test: `tests/Feature/AnalyticsCollectTest.php`

**Interfaces:**
- Consumes: `AnalyticsIngestService::record(array, ?string, ?string)` (Task 2).
- Produces: `POST /_a` aceita JSON (inclui `Blob` de `sendBeacon` com `text/plain`: ler `json_decode($request->getContent(), true)` quando o corpo não vier como JSON) e responde sempre `204`.

- [ ] **Step 1: Write the failing tests**: `test_grava_page_view_e_responde_204` (POST JSON com cabeçalho `User-Agent: Mozilla/5.0 (iPhone)` → 204 e 1 evento com `device='mobile'`); `test_corpo_lixo_responde_204_e_nao_grava` (corpo `not json`, e JSON vazio); `test_funciona_com_content_type_text_plain` (como o `sendBeacon`); `test_nao_exige_csrf`.
- [ ] **Step 2: Run** → FAIL (rota inexistente).
- [ ] **Step 3: Implement** controller fino (`__invoke`) e rota; `$except` do CSRF.
- [ ] **Step 4: Run** → PASS, e `php artisan route:list --path=_a` mostra a rota com `throttle:120,1`.
- [ ] **Step 5: Commit** (se pedido): `feat(estatisticas): endpoint de recolha /_a`.

### Task 4: Script do browser e ligação às páginas

**Files:**
- Create: `resources/views/frontend/partials/analytics.blade.php`
- Modify: `resources/views/frontend/partials/layout.blade.php` (incluir o partial junto do `@include('frontend.partials.cookies')`, linha ~192); páginas de detalhe `vehicles-detail-desktop.blade.php`/`vehicles-detail-mobile.blade.php`; listas `vehicles-list-desktop.blade.php`/`vehicles-list-mobile.blade.php` (evento de filtros); formulários `import-form-page.blade.php`, `consignment-form.blade.php`, formulários de retoma e simulador e o modal de contacto de viatura (localizar cada um por `grep -rn "<form" resources/views/frontend`)
- Test: `tests/Feature/AnalyticsScriptTest.php`

**Interfaces:**
- Consumes: rota `analytics.collect` (Task 3); chave `localStorage.cookies_analytics === 'true'` gravada por `partials/cookies.blade.php`.
- Produces: função global `window.izzyTrack(event, data)` (no-op sem consentimento) que envia `{e, v, s, p: location.href, r: document.referrer, ...data}` com `navigator.sendBeacon` (fallback `fetch` com `keepalive`); `v` em `localStorage.izzy_v`, `s` em `sessionStorage.izzy_s` (aleatórios, 32 caracteres hex, gerados na primeira utilização). Envia `page_view` uma vez por carregamento, e re-tenta quando o consentimento passa a `true` durante a visita (ouvir o clique do banner ou o evento `storage`; se o banner não emitir evento, expor `window.izzyTrackConsentGiven()` e chamá-la no handler de aceitar em `cookies.blade.php`).
- Contratos de dados nas páginas: `izzyTrack('vehicle_view', {ref})` no detalhe (referência = `$vehicle->reference`); `izzyTrack('filter_used', {fn, fv})` por cada filtro alterado na lista (só os de `AnalyticsIngestService::FILTROS`); `form_view` ao carregar a página do formulário, `form_start` na primeira interação (uma vez por sessão e formulário, controlado por `sessionStorage`), `form_submit` na resposta de sucesso (no `fetch` do formulário de importação, em `.then` quando `status==='success'`; nos restantes, na página/resposta de sucesso).

- [ ] **Step 1: Write the failing tests**: `test_layout_publico_inclui_o_script_de_estatisticas` (GET `/` com a rota `frontend.home` mostra `izzyTrack`); `test_script_so_envia_com_consentimento` (assert no HTML de que o corpo do script verifica `cookies_analytics`); `test_detalhe_de_viatura_envia_vehicle_view_com_a_referencia`; `test_formulario_de_importacao_declara_form_view_e_submit`; `test_coming_soon_nao_inclui_o_script`.
- [ ] **Step 2: Run** → FAIL.
- [ ] **Step 3: Implement** o partial (JS pequeno, sem dependências, tudo em `try/catch` para nunca partir a página) e as ligações em cada página/formulário.
- [ ] **Step 4: Run** → PASS; verificar também que os testes das páginas públicas existentes continuam verdes (`php artisan test --filter=Frontend` e a suite completa no fim).
- [ ] **Step 5: Commit** (se pedido): `feat(estatisticas): script de recolha no site público`.

### Task 5: Serviço de relatórios — período e tráfego

**Files:**
- Create: `app/Services/AnalyticsReportService.php`, `app/Support/AnalyticsPeriod.php`
- Test: `tests/Feature/AnalyticsReportTrafficTest.php`

**Interfaces:**
- Consumes: `AnalyticsEvent` (Task 1).
- Produces: `AnalyticsPeriod::fromRequest(?string $range, ?string $from, ?string $to): AnalyticsPeriod` com `range ∈ {hoje, 7, 30, 90, custom}` (omissão `30`), propriedades `Carbon $from`, `Carbon $to` (datas Lisbon, inclusivas), `bool $hourly` (true só para `hoje`), `string $label`; intervalo `custom` > 366 dias ou `from > to` → ajustado ao máximo/trocado (e `adjusted=true` para a view avisar). `AnalyticsReportService::traffic(AnalyticsPeriod $p): array` com chaves `summary` (`visitors`, `sessions`, `pageviews`, `new_visitors`, `returning_visitors`, `pages_per_session` float, `avg_session_seconds` int), `series` (`labels[]`, `pageviews[]`, `visitors[]`, sem buracos: uma entrada por hora/dia do período) e `rankings` (`pages`, `sources`, `referrers`, `devices`, `browsers`: cada um lista de `['label'=>string,'count'=>int]` ordenada, top 10; origem = `utm_source` ou host do referrer ou «Direto»). Usa `COUNT(DISTINCT ...)`, `GROUP BY local_date/local_hour/colunas`, `ts` para a duração (`AVG(max-min)` por sessão via subquery) e `whereNotExists` para novos vs recorrentes (visitante sem eventos antes de `from`); cache `Cache::remember` de 5 minutos por período.

- [ ] **Step 1: Write the failing tests** (dados criados com `AnalyticsEvent::create` em datas controladas via `Carbon::setTestNow`): `test_resumo_conta_unicos_sessoes_e_visualizacoes`; `test_novos_vs_recorrentes` (um visitante com evento antes do período conta como recorrente); `test_serie_diaria_sem_buracos` (período de 7 dias com eventos em 2 → 7 labels, zeros nos outros); `test_serie_horaria_para_hoje_tem_24_pontos`; `test_rankings_ordenados_e_origem_direta`; `test_periodo_sem_eventos_devolve_zeros` (nenhuma divisão por zero); `test_periodo_custom_acima_de_366_dias_e_ajustado`; `test_duracao_estimada_da_sessao`.
- [ ] **Step 2: Run** → FAIL.
- [ ] **Step 3: Implement** `AnalyticsPeriod` e `AnalyticsReportService::traffic`.
- [ ] **Step 4: Run** → PASS.
- [ ] **Step 5: Commit** (se pedido): `feat(estatisticas): período e agregações de tráfego`.

### Task 6: Serviço de relatórios — viaturas, filtros e formulários

**Files:**
- Modify: `app/Services/AnalyticsReportService.php`
- Test: `tests/Feature/AnalyticsReportVehiclesFormsTest.php`

**Interfaces:**
- Consumes: `AnalyticsPeriod` (Task 5), `AnalyticsEvent`, `Client` (`lead_source`, `created_at`, `is_lead`), `LeadSource::labelOf()`.
- Produces: `AnalyticsReportService::vehicles(AnalyticsPeriod $p): array` com `top_vehicles` (por `vehicle_ref`: `['label'=>'Marca Modelo Versão (ref)','count'=>int]`, top 10), `top_models` (por marca+modelo, top 10), `top_brands`; `filters(AnalyticsPeriod $p): array` com `by_filter` (contagem por `filter_name`) e `top_values` (por `filter_name`+`filter_value`, top 10, rótulo «marca: BMW»); `forms(AnalyticsPeriod $p): array` com uma entrada por `AnalyticsForm` (`label`, `viewed`, `started`, `submitted`, `completion_rate` float 0-100 arredondado, `abandoned` = `max(started - submitted, 0)`; contagens de **sessões distintas** por evento) e `leads` (lista `['label'=>LeadSource::labelOf(...),'count'=>int]` das `clients` com `is_lead` e `created_at` no período, por `lead_source`).

- [ ] **Step 1: Write the failing tests**: `test_viaturas_mais_vistas_e_marcas`; `test_filtros_mais_usados`; `test_funil_de_formulario_conta_sessoes_distintas_e_taxa` (2 sessões viram, 1 inicia, 1 submete → viewed 2, started 1, submitted 1, abandoned 0, completion_rate 100.0; a taxa é `submitted/started×100` e vale 0 quando `started=0`); `test_leads_por_origem_incluem_evexperience`; `test_vazio_devolve_estruturas_sem_erros`.
- [ ] **Step 2: Run** → FAIL.
- [ ] **Step 3: Implement** os três métodos.
- [ ] **Step 4: Run** → PASS.
- [ ] **Step 5: Commit** (se pedido): `feat(estatisticas): agregações de viaturas, filtros e formulários`.

### Task 7: Página do backoffice, rotas, permissões e menu

**Files:**
- Create: `app/Http/Controllers/Admin/AnalyticsController.php`, `resources/views/admin/v2/analytics/index.blade.php`, `resources/views/admin/v2/analytics/_traffic.blade.php`, `resources/views/admin/v2/analytics/_vehicles-forms.blade.php`
- Modify: `routes/web.php` (dentro do grupo `gestao`: `Route::prefix('v2/estatisticas')->name('admin.v2.analytics.')`, `GET /` → `index`, `GET /exportar/{relatorio}` → `export`); `config/permissions.php` (`'admin.v2.analytics.*'` em `admin_only`); `resources/views/layouts/admin-v2.blade.php` (entrada de menu junto de «Relatórios», só administradores, `@canroute('admin.v2.analytics.index')`)
- Test: `tests/Feature/AnalyticsPageTest.php`

**Interfaces:**
- Consumes: `AnalyticsPeriod::fromRequest`, `AnalyticsReportService::{traffic,vehicles,filters,forms}` (Tasks 5–6).
- Produces: `AnalyticsController::index(Request): View` (query `range`, `from`, `to`, `tab ∈ {trafego, viaturas}`); seletor de período (hoje, 7, 30, 90, intervalo personalizado), aviso quando o período foi ajustado, separadores, cartões de resumo, gráfico Chart.js por CDN (mesma versão `chart.js@4` do dashboard financeiro), tabelas de ranking e o bloco de funil com a tabela de leads por origem; mensagem clara em português quando não há dados («Ainda sem dados neste período»); nota sobre a duração ser estimada.

- [ ] **Step 1: Write the failing tests**: `test_so_administradores_abrem_a_pagina` (admin → 200; utilizador sem perfil admin → 403/redirect conforme o middleware atual; visitante → login); `test_pagina_mostra_resumo_e_rankings` (com eventos criados, `assertSee` dos números e de «Páginas mais vistas»); `test_periodo_custom_demasiado_longo_mostra_aviso`; `test_separador_de_viaturas_mostra_funil_e_leads`; o `PermissionCatalogTest` existente continua a passar.
- [ ] **Step 2: Run** → FAIL.
- [ ] **Step 3: Implement** rotas, controller, views, permissões e menu (seguir os componentes `components/admin/*` e o padrão visual do dashboard financeiro).
- [ ] **Step 4: Run** estes testes + `php artisan test tests/Feature/PermissionCatalogTest.php` → PASS.
- [ ] **Step 5: Commit** (se pedido): `feat(estatisticas): página de estatísticas no backoffice`.

### Task 8: Exportação CSV

**Files:**
- Modify: `app/Http/Controllers/Admin/AnalyticsController.php` (`export(Request, string $relatorio)`), `app/Services/AnalyticsReportService.php` (`csvRows(string $relatorio, AnalyticsPeriod $p): array` devolvendo `[cabeçalho[], linhas[][]]`), views (botões de exportação nos dois separadores)
- Test: `tests/Feature/AnalyticsExportTest.php`

**Interfaces:**
- Consumes: métodos das Tasks 5–6.
- Produces: `GET /gestao/v2/estatisticas/exportar/{relatorio}` com `relatorio ∈ {trafego, viaturas, filtros, formularios}` (outro valor → 404), `StreamedResponse` `text/csv; charset=UTF-8` com BOM, separador `;`, nome `estatisticas-{relatorio}-{from}_{to}.csv`; células de texto que comecem por `=`, `+`, `-`, `@`, tab ou CR levam o prefixo `'`.

- [ ] **Step 1: Write the failing tests**: `test_exporta_os_quatro_relatorios` (200, `content-type` CSV, cabeçalho esperado na primeira linha); `test_relatorio_desconhecido_da_404`; `test_celulas_com_formula_sao_neutralizadas` (um `vehicle_model` `=HYPERLINK("x")` sai como `'=HYPERLINK("x")`); `test_exportacao_so_para_admin`; `test_csv_nao_contem_hashes` (nenhum valor de 64 caracteres hexadecimais).
- [ ] **Step 2: Run** → FAIL.
- [ ] **Step 3: Implement**.
- [ ] **Step 4: Run** → PASS.
- [ ] **Step 5: Commit** (se pedido): `feat(estatisticas): exportação CSV`.

### Task 9: Documentação e verificação final

**Files:**
- Create: `docs/estatisticas.md`
- Modify: `CLAUDE.md` (uma linha em «Documentação de domínio» a apontar para `docs/estatisticas.md`)

- [ ] **Step 1: Write** `docs/estatisticas.md`: eventos e contrato de `/_a`, privacidade (o que se guarda e o que nunca), consentimento, retenção e comando `analytics:purge`, fusos, onde ficam os serviços, como acrescentar um evento novo, e que o Google Analytics continua em paralelo.
- [ ] **Step 2: Run** `php artisan test` (em segundo plano se demorar) → só o `ExampleTest` falha.
- [ ] **Step 3: Report** ao Pedro: o que fica por fazer em produção — `php artisan migrate` (migration `2026_11_16_100000_create_analytics_events_table.php`), `git pull`, `php artisan config:clear` se necessário; nada em `public/` mudou; sugerir mencionar as estatísticas próprias na política de privacidade; confirmar visualmente a página e o envio de eventos no browser (os testes não abrem o browser).
- [ ] **Step 4: Commit** (se pedido): `docs(estatisticas): documentação do módulo`.
