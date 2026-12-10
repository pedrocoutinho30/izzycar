# API para parceiros Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** API REST `/api/v1` autenticada por chave de parceiro (ISV, simulador de custos, cotação de importação), documentada em Swagger, com erros padronizados em inglês.

**Architecture:** A lógica de ISV, custos e submissão de cotação sai dos controllers do site para services partilhados (`IsvCalculator`, `ImportCostSimulator`, `ImportQuoteSubmission`); site e API chamam os mesmos services. A autenticação é uma tabela `api_clients` (chave com hash, ligada a um parceiro) com middleware próprio; os erros de `/api/v1/*` são renderizados por um único renderer no `Handler`.

**Tech Stack:** Laravel 12 (Kernel/Handler clássicos em `app/Http`, `app/Exceptions`), PHP 8.2, PHPUnit sqlite em memória, `darkaonline/l5-swagger` (atributos `OpenApi\Attributes`).

**Spec:** [docs/superpowers/specs/2026-12-10-api-parceiros-design.md](../specs/2026-12-10-api-parceiros-design.md)

## Global Constraints

- **Não fazer commit nem push** (CLAUDE.md: só quando pedido). Os passos não têm commit; a árvore tem alterações por commitar de outra tarefa (`composer.json`, `routes/*`, etc.): não as tocar nem reverter.
- **Nunca correr `migrate`**, seeders ou `tinker` com escrita (o `.env` aponta para produção). Validar só com `php artisan test` (sqlite). No fim dizer: falta `php artisan migrate` em produção.
- Migration: nomes explícitos curtos para FKs/índices (≤ 64 caracteres); nunca editar migrations existentes.
- Testes de BD usam `Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations`. `Tests\Feature\ExampleTest` já falhava: ignorar, não esconder.
- Comentários e nomes de domínio em português quando o código ao lado o é; **mensagens e documentação da API em inglês**.
- Campos e valores dos pedidos = os dos formulários do site (ex.: `pais_matricula=uniao-europeia`, `combustivel=gasolina`, `buyer_type=particular`), descritos em inglês no Swagger (decisão deste plano).
- Rotas: `/api/v1/*`, todas com `api.locale`, `api.client`, `throttle:partner-api`; `/quotes` também `throttle:partner-api-quotes` (60/min por chave; 20/min em `/quotes`).
- Origem gravada pelo servidor: `API · <api_client.name> (<nome do parceiro>)`. `Client.lead_source` continua `importacao` (filtros existentes); `Client.origin` e `FormProposal.source` levam a origem. `FormProposal.origin` (="manual") não se toca.
- Chave: `izzy_` + 48 caracteres aleatórios, só se mostra na criação, guardada como sha256 (`key_hash`) + `key_prefix` (primeiros 8 caracteres).
- Erro padrão: `{"error":{"code","message","details"?}}`; códigos `unauthenticated` 401, `forbidden` 403, `not_found` 404, `method_not_allowed` 405, `validation_failed` 422, `too_many_requests` 429 (+`Retry-After`), `server_error` 500 (mensagem fixa `Server error.`, nunca a da exceção, nem com `APP_DEBUG`).
- Sem retomas nem upload de ficheiros na API.

## Review Focus

Entradas/condições que o spec implica e que mais facilmente falham (cada uma tem teste na tarefa indicada):

1. `data_matricula` no futuro ou lixo → 422 `validation_failed`, nunca 500 (o código atual rebenta com variável indefinida) — Tarefa 7.
2. Elétrico sem `cilindrada`/`co2`/`tipo_medicao` é válido e devolve `isv: 0` — Tarefa 7.
3. `partner_code` inexistente e `partner_code` de outro parceiro dão a **mesma** resposta 403 (não revelar códigos); chave revogada dá 401 — Tarefa 9.
4. Telefone `+351 912 345 678` normaliza para `912345678`; email OU telefone repetido reutiliza o cliente (`client_created:false`) mas cria o pedido — Tarefa 9.
5. 429 com `Retry-After` e corpo padrão; 500 (ex.: `Setting` em falta) sem vazar a mensagem interna — Tarefas 6 e 8.

---

### Task 1: Testes de caracterização do cálculo do ISV (rede de segurança)

**Files:**
- Create: `tests/Feature/IsvCalculationCharacterizationTest.php`
- Create: `tests/Fixtures/isv/*.json` (gerados na execução)

**Interfaces:**
- Produces: fixtures `{case}.json` = `{"isv": float, "html": string}` do comportamento atual de `ImportSimulatorController::calcular`, que a Tarefa 2 tem de reproduzir byte a byte.

- [ ] **Step 1: Escrever o teste.** `test_isv_matches_recorded_fixture` com `@dataProvider cases`; fixa o tempo com `Carbon::setTestNow('2026-12-10')`; para cada caso chama `app(ImportSimulatorController::class)->calcular(Request::create('/', 'POST', $payload))->getData(true)` (sem passar pela rota, que exige login) e compara `isv` e `html` com `tests/Fixtures/isv/{case}.json`. Se o ficheiro não existir e `UPDATE_ISV_FIXTURES=1`, escreve-o (JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE); se não existir sem a variável, falha. Casos (payload = nomes de campo do formulário `resources/views/isv/simulator.blade.php`): `gasolina_ue_2021` (NEDC, 1598 cc, co2 120, matrícula 2021-06-15), `gasolina_wltp_2019` (1984 cc, 150, 2019-03-01), `diesel_particulas_2018` (1968 cc, 130, `+0.0001`, 2018-01-20), `diesel_outro_pais_2022` (`pais_matricula=outro`, 1461 cc, 110, `-0.0001`), `gasolina_menos_1_ano` (999 cc, 95, 2026-10-01), `plugin_2023` (`tipo_veiculo=hibrido_plug_in`, `autonomia=igual_superior`, 1500 cc, co2 35, 2023-02-01), `hibrido_2024`, `plugin_2018_autonomia_inferior`, `eletrico` (esperado `isv` 0 e `html` ""), `minimo_100` (1000 cc, co2 80, 2010-01-01, esperado `isv` 100).
- [ ] **Step 2: Gerar as fixtures** sobre o código **ainda não alterado**: `UPDATE_ISV_FIXTURES=1 php artisan test --filter=IsvCalculationCharacterizationTest`. Abrir 2 fixtures e confirmar que `eletrico` tem `isv` 0 e `minimo_100` tem `isv` 100.
- [ ] **Step 3: Correr sem a variável:** `php artisan test --filter=IsvCalculationCharacterizationTest` → PASS (10 casos).

### Task 2: Extrair `IsvCalculator`

**Files:**
- Create: `app/Services/Isv/IsvInput.php`, `app/Services/Isv/IsvResult.php`, `app/Services/IsvCalculator.php`, `app/Support/IsvTableRenderer.php`
- Modify: `app/Http/Controllers/Frontend/ImportSimulatorController.php`
- Test: `tests/Unit/IsvCalculatorTest.php`; regressão: Tarefa 1 e `tests/Feature/IzSimulatorTest.php`

**Interfaces:**
- Produces:
  - `final readonly class IsvInput { public function __construct(public string $paisMatricula, public string $estadoViatura, public \Carbon\CarbonInterface $dataMatricula, public string $combustivel, public int|float|string|null $cilindrada, public int|float|string|null $co2, public ?string $tipoMedicao, public ?string $emissaoParticulas, public string $tipoVeiculo, public ?string $autonomia) {} }` (cilindrada/co2 ficam como recebidos para o HTML do site ficar idêntico).
  - `final readonly class IsvResult { public function __construct(public float $isv, public bool $eletrico, public ?array $breakdown) {} }`; `breakdown` (null se elétrico) com as chaves `engine_component, environmental_component, applicable_rate, age_bracket, age_reduction_rate, engine_reduction, environmental_reduction, particles_surcharge, particles_reduction, taxable_total` (números `float`, `applicable_rate` e `age_reduction_rate` em fração 0–1, `age_bracket` string).
  - `IsvCalculator::calculate(IsvInput $input): IsvResult`. Lança `\InvalidArgumentException` se `dataMatricula` for futura.
  - `IsvTableRenderer::render(IsvInput $input, IsvResult $result): string` devolve exatamente o HTML que hoje o controller produz ("" se elétrico).

- [ ] **Step 1: Teste unitário `IsvCalculatorTest`** (`Tests\TestCase`, `Carbon::setTestNow('2026-12-10')`): `test_gasolina_nedc_returns_structured_breakdown` (compara `isv` com a fixture `gasolina_ue_2021` e verifica que `breakdown` tem as 10 chaves), `test_electric_returns_zero_and_null_breakdown`, `test_future_registration_date_throws` (`expectException(\InvalidArgumentException::class)`), `test_isv_never_below_100`.
- [ ] **Step 2: Correr e ver falhar** (`class not found`).
- [ ] **Step 3: Implementar.** Mover para `IsvCalculator` o corpo de `calcular` (cálculo, não o HTML) e os métodos `agravamentoParticulas`, `taxa_intermedia_reduzida`, `calculo_componente_ambiental`, `calculo_componente_cc`, `calcularIdade`, `calcularISV` (privados exceto `calculate`), sem alterar fórmulas nem números; `calcularIdade` passa a lançar para datas futuras. Mover a construção do `<table>` para `IsvTableRenderer::render` (HTML igual, incluindo o `e()` em cilindrada/co2/faixa).
- [ ] **Step 4: Adelgaçar `ImportSimulatorController::calcular`:** continua a ler **`$request->pais_matricula`, `estado_viatura`, `co2`, `cilindrada`, `combustivel`, `tipo_veiculo`, `tipo_medicao`, `data_matricula`, `autonomia`, `emissao_particulas` como propriedades** (o `IzSimulatorTest::test_every_key_the_controllers_read_has_a_field` faz regex ao código-fonte), monta `IsvInput`, chama o service e responde `response()->json(['html' => ..., 'isv' => ...])` com o mesmo formato (`html` "" e `isv` 0 para elétrico). Manter `index()`. Em `emissao_particulas`, manter a regra atual (só diesel; senão `'0'`).
- [ ] **Step 5: Correr** `php artisan test --filter="IsvCalculat|IzSimulatorTest|ExposicaoPublicaCorrecoesTest"` → tudo PASS, incluindo as 10 fixtures inalteradas.

### Task 3: Extrair `ImportCostSimulator`

**Files:**
- Create: `app/Services/ImportCostSimulator.php`, `app/Services/Isv/ImportCostResult.php`
- Modify: `app/Http/Controllers/Frontend/CostSimulatorController.php` (linhas ~162-185: cálculo e `Setting`)
- Test: `tests/Unit/ImportCostSimulatorTest.php`; regressão `IzSimulatorTest`

**Interfaces:**
- Consumes: `IsvCalculator::calculate(IsvInput): IsvResult`.
- Produces: `ImportCostSimulator::__construct(IsvCalculator $isv)`; `simulate(IsvInput $input, float $carValue): ImportCostResult`. `final readonly class ImportCostResult { public function __construct(public IsvResult $isv, public float $carValue, public array $services, public float $servicesTotal, public float $totalCost) {} }` com `services` = `['commission'=>, 'inspection'=>, 'transport'=>, 'imt'=>, 'ipo'=>, 'registration'=>, 'plates'=>, 'fixed'=>300.0]` lidos das `Setting` de label `commission_cost, inspection_commission_cost, custo_transporte, custo_imt, custo_ipo, custo_registo, custo_matriculas` (via `Setting::cachedValue`); `totalCost = carValue + isv + servicesTotal`. Lança `\RuntimeException("Missing setting: {label}")` se faltar uma `Setting`.

- [ ] **Step 1: Teste unitário** com `RefreshesDatabaseWithoutMysqlOnlyMigrations`: cria as 7 `Setting` (`title`,`label`,`type=text`,`value`) e verifica `test_total_is_car_plus_isv_plus_services` (com `fixed` = 300) e `test_missing_setting_throws_runtime_exception`.
- [ ] **Step 2: Ver falhar**, **Step 3: implementar** o service.
- [ ] **Step 4: Refatorar `CostSimulatorController::calculate`** para usar `IsvInput` (montado como na Tarefa 2) + `ImportCostSimulator::simulate`, mantendo: normalização do `valor_carro`, os mesmos campos gravados em `CostSimulator` (`isv_table` = `IsvTableRenderer::render`), notificações e redirecionamento.
- [ ] **Step 5: Correr** `php artisan test --filter="ImportCostSimulatorTest|IzSimulatorTest"` → PASS.

### Task 4: Extrair `ImportQuoteSubmission`

**Files:**
- Create: `app/Services/ImportQuoteSubmission.php`, `app/Services/Quote/ImportQuoteContext.php`, `app/Services/Quote/ImportQuoteResult.php`
- Modify: `app/Http/Controllers/Frontend/ImportController.php` (`submitFormImport`)
- Test: regressão `FormularioImportacaoRobustezTest`, `ClientImportRequestsTest`, `FormulariosPublicosLimitesTest`, `ImportDealsTest`, `AngariadorPedidosCotacaoTest`, `AuditoriaLeadsClientesCotacoesTest`; novo `tests/Feature/ImportQuoteSubmissionTest.php`

**Interfaces:**
- Produces:
  - `final readonly class ImportQuoteContext { public function __construct(public ?\App\Models\User $partner, public string $timelineChannel, public ?string $originLabel = null, public ?\App\Models\ImportDeal $deal = null, public ?string $originChannel = null, public array $retomaPhotoPaths = []) {} }` (`timelineChannel` ex.: `Formulário preenchido em izzycar.pt.`; `originLabel` não-nulo sobrepõe `source` do pedido e `Client.origin`).
  - `final readonly class ImportQuoteResult { public function __construct(public \App\Models\FormProposal $proposal, public \App\Models\Client $client, public bool $clientCreated) {} }`.
  - `ImportQuoteSubmission::submit(array $data, ImportQuoteContext $ctx): ImportQuoteResult`, onde `$data` são os campos validados (`name, phone, email, source, message, buyer_type, payment_type, estimated_purchase_date, ad_option, ad_links, brand, model, submodel, fuel, year_min, km_max, color, budget, gearbox, extras`, e `retoma_*` só no site) mais `data_processing_consent`/`newsletter_consent` como booleanos.

- [ ] **Step 1: Teste `ImportQuoteSubmissionTest`** (`Mail::fake()`; ver como `FormularioImportacaoRobustezTest` neutraliza push): `test_creates_client_and_proposal_with_partner_attribution` (cliente com `owner_id`/`angariador_code` do parceiro, `lead_source=importacao`, `origin`=`originLabel`, proposta com `status=novo`, `angariador_code`, `source`=`originLabel`, `version` ← `submodel`), `test_duplicate_phone_reuses_client_and_flags_not_created`, `test_phone_is_normalized_to_nine_digits` (`+351 912 345 678` → `912345678`), `test_mail_failure_does_not_throw` (`Mail::shouldReceive` a lançar).
- [ ] **Step 2: Ver falhar.**
- [ ] **Step 3: Implementar** movendo para o service, sem mudar comportamento, o bloco que vai de "normaliza o telemóvel" até ao último `$enviar(...)` (cliente novo/duplicado via `ClientMatcher`, atribuição de angariador, `FormProposal::create`, `PushNotifier`, timeline `LeadActivity`, avisos de duplicado, emails de confirmação/financiamento/geral). O texto da timeline usa `$ctx->timelineChannel` no lugar de `Formulário preenchido em izzycar.pt.`. O controller mantém: validação, `retoma_photos` (`PrivateFiles`), resolução de `import_deal`/`origin_channel`, `User::where('referral_code')`, e a resposta JSON atual.
- [ ] **Step 4: Correr** as classes de regressão listadas e `ImportQuoteSubmissionTest` → PASS. Se alguma regressão falhar, o service mudou comportamento: corrigir o service, não o teste.

### Task 5: `api_clients` — migration, modelo e comandos Artisan

**Files:**
- Create: `database/migrations/2026_12_10_110000_create_api_clients_table.php`, `app/Models/ApiClient.php`, `app/Console/Commands/ApiClientCreate.php`, `ApiClientList.php`, `ApiClientRevoke.php` (registar como os restantes comandos de `app/Console`)
- Test: `tests/Feature/ApiClientTest.php`

**Interfaces:**
- Produces: tabela `api_clients` (`id`, `name` string 120, `partner_id` unsignedBigInteger, `key_hash` char(64), `key_prefix` string 8, `is_active` bool default true, `last_used_at` nullable timestamp, `revoked_at` nullable timestamp, timestamps; FK `api_clients_partner_fk` → `users.id`; unique `api_clients_key_hash_uq`).
  `ApiClient::issue(string $name, \App\Models\User $partner): array` → `[ApiClient, string $plainKey]`; `ApiClient::findByKey(string $plainKey): ?ApiClient` (só ativos e não revogados, comparação por hash); `revoke(): void` (`is_active=false`, `revoked_at=now()`); `partner(): BelongsTo`; `originLabel(): string` → `API · {name} ({nome completo do parceiro})`; `touchLastUsed(): void` (atualiza só se `last_used_at` for nulo ou com mais de 1 minuto).
  Comandos: `api-clients:create {name} {partner : referral_code do parceiro}` (erro se o parceiro não existir; imprime a chave **uma vez** e avisa que não volta a ser mostrada), `api-clients:list` (id, nome, parceiro, prefixo, estado, último uso), `api-clients:revoke {id}`.

- [ ] **Step 1: Testes** `test_issue_returns_plain_key_and_stores_only_hash` (chave começa por `izzy_`, `key_hash=hash('sha256',$key)`, `key_prefix` = 8 primeiros), `test_find_by_key_ignores_revoked_and_unknown`, `test_create_command_prints_key_and_rejects_unknown_partner` (`$this->artisan(...)->expectsOutputToContain('izzy_')`, segundo caso `assertExitCode(1)`), `test_revoke_command`, `test_origin_label_format`.
- [ ] **Step 2: Ver falhar**, **Step 3: implementar** (migration com FKs/índices nomeados; **não correr `migrate`**).
- [ ] **Step 4: Correr** `php artisan test --filter=ApiClientTest` → PASS.

### Task 6: Middleware, limiters, rotas-base e erros padronizados

**Files:**
- Create: `app/Http/Middleware/AuthenticateApiClient.php`, `app/Http/Middleware/SetApiLocale.php`, `app/Support/Api/ApiError.php`, `app/Support/Api/ApiErrorRenderer.php`
- Modify: `app/Http/Kernel.php` (aliases `api.client`, `api.locale`), `app/Exceptions/Handler.php` (`render`), `app/Providers/RouteServiceProvider.php` (limiters `partner-api`, `partner-api-quotes`), `routes/api.php` (grupo `v1` vazio por agora, nome `api.v1.`)
- Test: `tests/Feature/Api/V1/ApiAuthAndErrorsTest.php`

**Interfaces:**
- Produces: `ApiError::response(string $code, string $message, int $status, ?array $details = null, array $headers = []): JsonResponse` (corpo `{"error":{"code","message","details"?}}`); `ApiErrorRenderer::render(Request $request, Throwable $e): JsonResponse` (mapeia `ValidationException`→422 com `details` = erros por campo e mensagem `The given data was invalid.`; `AuthenticationException`→401; `AuthorizationException`/`AccessDeniedHttpException`→403 com a mensagem da exceção; `ModelNotFoundException`/`NotFoundHttpException`→404 `Resource not found.`; `MethodNotAllowedHttpException`→405; `ThrottleRequestsException`→429 `Too many requests.` com `Retry-After`; qualquer outra →500 `Server error.`); o `Handler::render` usa-o só quando `$request->is('api/v1/*')`. Middleware `api.client`: lê `Bearer`, `ApiClient::findByKey`, senão 401 `unauthenticated` `Invalid or missing API key.`; guarda o cliente em `$request->attributes->set('api_client', $client)`, `touchLastUsed()`, força `Accept: application/json`. `api.locale`: `app()->setLocale('en')`. `Request::attributes->get('api_client')` é como as tarefas seguintes obtêm o `ApiClient`.

- [ ] **Step 1: Testes** (no `setUp`, registar rotas de sonda `GET/POST api/v1/_probe/*` com `Route::middleware(['api','api.locale','api.client','throttle:partner-api'])`): `test_missing_key_returns_401_standard_body` (`assertExactJson` com `error.code=unauthenticated`), `test_revoked_key_returns_401`, `test_valid_key_passes_and_sets_last_used_at`, `test_validation_error_body_is_english_and_standard` (sonda com `$request->validate(['email'=>'required|email'])` → 422, `details.email[0]` em inglês), `test_unknown_route_returns_standard_404`, `test_wrong_method_returns_405`, `test_rate_limit_returns_429_with_retry_after` (limiter reduzido para 2 via `RateLimiter::for` no teste), `test_unhandled_exception_returns_500_without_message` (sonda lança `new \RuntimeException('secret db detail')`, `config(['app.debug'=>true])`, corpo não contém `secret db detail`), `test_non_api_routes_keep_default_error_rendering`.
- [ ] **Step 2: Ver falhar**, **Step 3: implementar.** Limiters: `partner-api` 60/min e `partner-api-quotes` 20/min, ambos `->by($request->attributes->get('api_client')?->id ?: $request->ip())`.
- [ ] **Step 4: Correr** `php artisan test --filter=ApiAuthAndErrorsTest` e `--filter=LeadApiTest` (não pode regredir) → PASS.

### Task 7: `POST /api/v1/isv/calculate`

**Files:**
- Create: `app/Http/Requests/Api/V1/Concerns/IsvRules.php` (trait: `isvRules(): array`, `toIsvInput(): IsvInput`), `app/Http/Requests/Api/V1/IsvCalculateRequest.php`, `app/Http/Controllers/Api/V1/IsvController.php`
- Modify: `routes/api.php` (`POST /isv/calculate` → `api.v1.isv.calculate`)
- Test: `tests/Feature/Api/V1/IsvEndpointTest.php`

**Interfaces:**
- Consumes: `IsvCalculator::calculate`, `IsvInput`; middleware da Tarefa 6; `ApiClient::issue` para obter a chave nos testes.
- Produces: trait `IsvRules` (reutilizado na Tarefa 8) com as regras: `pais_matricula` required `in:uniao-europeia,outro`; `estado_viatura` required `in:usado,novo`; `data_matricula` required `date_format:Y-m-d|before_or_equal:today`; `combustivel` required `in:gasolina,diesel,eletrico`; `tipo_veiculo` required `in:passageiros,hibrido,hibrido_plug_in`; `cilindrada` `required_unless:combustivel,eletrico|integer|between:1,10000`; `co2` `required_unless:combustivel,eletrico|integer|between:0,600`; `tipo_medicao` `required_unless:combustivel,eletrico|in:WLTP,NEDC`; `emissao_particulas` `required_if:combustivel,diesel|in:+0.0001,-0.0001`; `autonomia` `required_if:tipo_veiculo,hibrido,hibrido_plug_in|in:igual_superior,inferior`. Resposta 200: `{"data":{"isv":float,"currency":"EUR","breakdown":{...}|null}}` (`breakdown` = o de `IsvResult`).

- [ ] **Step 1: Testes:** `test_requires_authentication` (401), `test_valid_gasolina_request_matches_web_value` (mesmo `isv` da fixture `gasolina_ue_2021`, com `Carbon::setTestNow('2026-12-10')`; `breakdown` com as 10 chaves), `test_electric_needs_no_engine_data_and_returns_zero` (só país, estado, data, `combustivel=eletrico`, `tipo_veiculo=passageiros` → `isv` 0, `breakdown` null), `test_future_registration_date_is_422_not_500`, `test_missing_required_fields_listed_in_details` (corpo `{}` → `details` contém as 5 chaves incondicionais), `test_diesel_requires_particulates`, `test_hybrid_requires_autonomy`.
- [ ] **Step 2: Ver falhar**, **Step 3: implementar** (FormRequest com `authorize()` true; controller fino; `IsvInput.autonomia` null aceite).
- [ ] **Step 4: Correr** `php artisan test --filter=IsvEndpointTest` → PASS.

### Task 8: `POST /api/v1/import-costs/simulate`

**Files:**
- Create: `app/Http/Requests/Api/V1/ImportCostSimulateRequest.php`, `app/Http/Controllers/Api/V1/ImportCostController.php`
- Modify: `routes/api.php` (`POST /import-costs/simulate` → `api.v1.import-costs.simulate`)
- Test: `tests/Feature/Api/V1/ImportCostEndpointTest.php`

**Interfaces:**
- Consumes: trait `IsvRules`, `ImportCostSimulator::simulate`.
- Produces: regras = `isvRules()` + `car_value` `required|numeric|between:500,999999`. Resposta 200: `{"data":{"car_value","isv","isv_breakdown","services":{commission,inspection,transport,imt,ipo,registration,plates,fixed},"services_total","total_cost","currency":"EUR"}}`. Não grava nada, não envia mails, não cria leads.

- [ ] **Step 1: Testes:** `test_total_cost_adds_car_isv_and_services` (7 `Setting` criadas; `total_cost = car_value + isv + services_total`, `services.fixed = 300`), `test_car_value_bounds_422` (499 e 1000000), `test_does_not_persist_anything` (contagem de `Client`, `CostSimulator` inalterada; `Mail::assertNothingSent()`), `test_missing_setting_returns_500_without_leaking` (sem `Setting` → 500 `server_error`, corpo sem `Missing setting`), `test_requires_authentication`.
- [ ] **Step 2–4:** ver falhar, implementar, `php artisan test --filter=ImportCostEndpointTest` → PASS.

### Task 9: `POST /api/v1/quotes`

**Files:**
- Create: `app/Rules/Api/PortugueseMobileNumber.php` (mensagem em inglês; mesma regra do site: últimos 9 dígitos, `^9[1236][0-9]{7}$`), `app/Http/Requests/Api/V1/StoreQuoteRequest.php`, `app/Http/Controllers/Api/V1/QuoteController.php`
- Modify: `routes/api.php` (`POST /quotes` → `api.v1.quotes.store`, middleware extra `throttle:partner-api-quotes`)
- Test: `tests/Feature/Api/V1/QuoteEndpointTest.php`

**Interfaces:**
- Consumes: `ImportQuoteSubmission::submit(array, ImportQuoteContext)`, `ApiClient::originLabel()`, `$request->attributes->get('api_client')`.
- Produces: regras — obrigatórias: `name` (string, max 255), `phone` (`PortugueseMobileNumber`), `email` (`email:rfc|max:255`), `partner_code` (string, max 100), `buyer_type` (`particular,empresa`), `payment_type` (`pronto_pagamento,financiamento`), `estimated_purchase_date` (`imediato,1_3_meses,3_6_meses,pesquisar`), `data_processing_consent` (`accepted`); opcionais: `newsletter_consent` boolean, `message` (max 2000), `ad_option` (`sim,nao_sei,nao_nao`), `ad_links` (`required_if:ad_option,sim`, max 5000), `brand`, `model`, `version` (max 100), `fuel` (max 50), `year_min` (integer 1950–ano seguinte), `km_max` (regex `^\+?[0-9]{1,7}$`), `color`, `budget` (max 50), `gearbox` (`indiferente,automatica,manual`), `extras` (max 2000). Campos `retoma_*` e `source` do pedido são ignorados. Controller: se `partner_code` ≠ `referral_code` do parceiro da chave → `abort(403, 'The partner_code does not match the partner of this API key.')` (idêntico para código inexistente). Contexto: `partner`=parceiro da chave, `timelineChannel`=`Pedido recebido via API ({origin}).`, `originLabel`=`$apiClient->originLabel()`; `version` entra em `$data['submodel']`. Resposta 201: `{"data":{"id":int,"reference":"Q000123","client_created":bool}}` (`reference` = `Q` + id com 6 dígitos).

- [ ] **Step 1: Testes** (`Mail::fake()`, push neutralizado como em `FormularioImportacaoRobustezTest`): `test_requires_authentication`, `test_creates_proposal_attributed_to_partner_with_api_origin` (`FormProposal.angariador_code`, `source` = `API · Site X (Nome Parceiro)`, `Client.owner_id`, `Client.origin`, `lead_source=importacao`, resposta 201 com `reference`), `test_wrong_or_unknown_partner_code_returns_identical_403` (dois pedidos, mesmo corpo, nenhum `Client` criado), `test_revoked_key_returns_401`, `test_missing_required_fields_422_lists_all` (corpo `{}` → `details` com as 8 chaves obrigatórias), `test_consent_false_is_422`, `test_phone_with_country_code_is_normalized`, `test_invalid_phone_is_422_english_message`, `test_duplicate_email_reuses_client_but_creates_proposal` (`client_created:false`, 2 `FormProposal`), `test_retoma_fields_are_ignored` (`retoma_option=sim` no pedido → proposta com `retoma_option` null), `test_ad_links_required_when_ad_option_sim`.
- [ ] **Step 2–4:** ver falhar, implementar, `php artisan test --filter=QuoteEndpointTest` → PASS.

### Task 10: Documentação Swagger, guia e verificação final

**Files:**
- Modify: `composer.json` / `composer.lock` (`composer require darkaonline/l5-swagger`; **só** acrescentar esta dependência, não mexer no resto das alterações pendentes), `.env.example` (`L5_SWAGGER_GENERATE_ALWAYS=false`), `CLAUDE.md` (uma linha na lista de documentação), `.gitignore` se `storage/api-docs` não estiver ignorado
- Create: `config/l5-swagger.php` (publicado e ajustado: anotações em `app/Docs`, `app/Http/Controllers/Api/V1`, `app/Http/Requests/Api/V1`; UI em `/api/documentation`; `generate_always` false), `app/Docs/OpenApi.php` (`#[OA\Info(title: 'IzzyCar Partner API', version: '1.0.0')]`, servidor `/api/v1`, `#[OA\SecurityScheme(securityScheme: 'bearerAuth', type: 'http', scheme: 'bearer')]`, schemas `Error`/`ValidationError`, respostas reutilizáveis 401/403/404/422/429/500), `docs/api-parceiros.md` (criar/revogar chave, `php artisan migrate` e `php artisan l5-swagger:generate` no deploy, exemplo `curl`, formato de erros)
- Modify: os 3 controllers de `app/Http/Controllers/Api/V1` (atributos `#[OA\Post]` com `security`, `requestBody` listando **todas as propriedades** com tipo, `enum`, `example`, `description` em inglês e `required: [...]`, e as respostas 200/201 + 401/403/422/429/500)
- Test: `tests/Feature/Api/V1/ApiDocsContractTest.php`

**Interfaces:**
- Consumes: as regras dos três FormRequests (Tarefas 7–9).

- [ ] **Step 1: Teste de contrato.** Chama `Artisan::call('l5-swagger:generate')`, lê `storage/api-docs/api-docs.json` e verifica: `test_documents_three_endpoints_with_bearer_security` (`paths` contém `/isv/calculate`, `/import-costs/simulate`, `/quotes`, cada um com `security` `bearerAuth` e respostas `401`, `422`, `429`, `500`; `/quotes` também `201` e `403`); `test_required_fields_match_form_request_rules` (para cada endpoint, o array `required` do `requestBody` é igual ao conjunto de chaves cujas regras contêm exatamente `required`, obtido de `(new XRequest)->rules()`; impede divergência entre doc e validação); `test_every_documented_property_has_type_and_example`; `test_documentation_ui_is_served` (`GET /api/documentation` → 200).
- [ ] **Step 2: Instalar e configurar** o pacote, correr o teste e ver falhar (sem atributos).
- [ ] **Step 3: Escrever `OpenApi.php` e os atributos** nos controllers até o teste passar. Condicionais (`required_if`, `required_unless`) descrevem-se na `description` do campo.
- [ ] **Step 4: Escrever `docs/api-parceiros.md`** e a linha em `CLAUDE.md`.
- [ ] **Step 5: Verificação final:** `php artisan test` (suite completa) → só `ExampleTest` pode falhar (já falhava). Confirmar `git status` sem ficheiros inesperados e que `composer.json` só ganhou a dependência do pacote.
- [ ] **Step 6: Relatório de entrega** ao Pedro: falta `php artisan migrate` em produção, `php artisan l5-swagger:generate` no deploy, criar a primeira chave com `php artisan api-clients:create`, e lembrar que a pasta `public/` do domínio é cópia separada (o pacote serve os assets por rota; confirmar que `/api/documentation` abre em produção).
