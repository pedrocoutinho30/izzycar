# API para parceiros (ISV, simulador de custos, cotação) — Design

Data: 2026-12-10 · Estado: a aguardar aprovação

## Intenção
Parceiros/angariadores integram os seus próprios sites com a IzzyCar: calculam ISV e custos de importação e submetem pedidos de cotação, que entram no backoffice exatamente como os do formulário público, atribuídos ao parceiro e com a origem identificada.

## Objetivos
- API REST versionada (`/api/v1`), autenticada, documentada em Swagger UI com **todos os campos obrigatórios/opcionais, tipos, enums e exemplos**.
- Erros **padronizados e em inglês** em todos os endpoints.
- Zero duplicação da lógica do site: o ISV e a criação de cotação passam a services partilhados.

## Não-objetivos
- Retomas e upload de ficheiros (parceiros nunca as usam; os campos `retoma_*` não existem na API).
- Gravar simulações ou criar leads a partir do simulador (só cálculo).
- Ecrã de gestão de chaves no backoffice (fica para depois; v1 usa comando Artisan).
- Alterar o comportamento visível do site público.

## Anti-objetivos
- Um parceiro nunca pode submeter em nome de outro parceiro.
- Nenhuma chave em claro na BD, em logs ou no repositório.
- Regressão no simulador/formulário do site.

## Abordagens consideradas
- A. Sanctum com tokens ligados ao utilizador: dependência nova, origem não controlada pelo servidor, não se revoga por site. Rejeitada.
- B. Tabela `api_clients` + middleware próprio: **escolhida** (a pedido: "podes seguir").
- C. Token fixo no `.env`: sem rasto por parceiro. Rejeitada.
- Documentação: `l5-swagger` (Swagger UI, atributos PHP) escolhida em vez de Scramble.

## Autenticação (abordagem B)
- Tabela `api_clients`: `id`, `name` (nome do site), `partner_id` (FK para `users`, o parceiro/angariador), `key_hash` (sha256), `key_prefix` (primeiros caracteres, para identificar), `is_active`, `last_used_at`, `revoked_at`, timestamps. FKs/índices com nomes curtos explícitos.
- Pedido: `Authorization: Bearer <chave>`. Chave gerada com `Str::random(48)` + prefixo, mostrada **uma só vez** na criação.
- Middleware `api.client`: procura pelo hash (`hash_equals`), rejeita inexistente/inativa/revogada (401), atualiza `last_used_at`, injeta o `ApiClient` no request. Força `Accept: application/json`.
- Comando Artisan `api-clients:create {name} {partner_referral_code}`, `api-clients:list`, `api-clients:revoke {id}`.
- Rate limiting por chave (limiter `partner-api`, ex.: 60/min; `/quotes` mais restrito, ex.: 20/min). 429 padronizado.

## Endpoints (`/api/v1`, todos autenticados)
1. `POST /isv/calculate` — entradas do simulador ISV atual (país da matrícula, estado, data de matrícula, combustível, tipo de veículo, cilindrada, CO2, tipo de medição, partículas, autonomia elétrica). Resposta: `isv` (número), `currency`, e `breakdown` estruturado (componente cilindrada, ambiental, taxa, reduções por idade, partículas) em vez do HTML. Elétricos devolvem `isv: 0`.
2. `POST /import-costs/simulate` — as entradas do ISV + `car_value` (500–999 999 €). Resposta: `isv`, `services` (comissão, inspeção, transporte, IMT, IPO, registo, matrículas, valor fixo de 300 €, lidos das `Setting` como hoje), `total_cost`. Sem gravação, sem emails, sem leads.
3. `POST /quotes` — equivalente ao formulário de importação sem retoma: `name`, `phone` (PT móvel), `email`, `buyer_type`, `payment_type`, `estimated_purchase_date`, `data_processing_consent` (obrigatórios) + `partner_code` (obrigatório, tem de ser o `referral_code` do parceiro da chave, senão 403), `message`, `newsletter_consent`, `ad_option`/`ad_links`, preferências (`brand`, `model`, `version`, `fuel`, `year_min`, `km_max`, `color`, `budget`, `gearbox`, `extras`). Resposta 201 com `id`, `reference`, `client_created` (bool). Idempotência: duplicados tratados pelo `ClientMatcher` (email OU telefone) como no site.
- Fora de `/quotes`: nada altera dados.

## Origem e atribuição
- `angariador_code` = `partner_code` validado; `owner_id` do cliente atribuído ao parceiro com a regra atual (o primeiro angariador mantém prioridade).
- Origem gravada pelo servidor a partir da chave: `API · <api_client.name> (<nome do parceiro>)`, em `FormProposal.source` e `Client.origin`/`lead_source` (valor a confirmar na implementação contra os filtros/relatórios existentes; o `FormProposal.origin` atual significa "manual" e não se mexe). Linha na timeline da lead a indicar o canal.
- Notificações push à equipa e email de confirmação ao cliente mantêm-se como hoje (falha de email não falha o pedido).

## Erros padronizados (inglês)
Formato único:
```json
{ "error": { "code": "validation_failed", "message": "The given data was invalid.",
             "details": { "email": ["The email field must be a valid email address."] } } }
```
Códigos: `unauthenticated` 401, `forbidden` 403 (ex.: partner_code não corresponde), `not_found` 404, `validation_failed` 422, `too_many_requests` 429 (+ `Retry-After`), `server_error` 500 (sem detalhes internos). Handler de exceções aplicado só a `api/v1/*`. Mensagens de validação em inglês (locale `en` nestas rotas; as regras próprias da API têm mensagens em inglês, não reutilizam as do site, que estão em português). O `/api/lead` e restantes rotas atuais não mudam.

## Documentação Swagger
- `l5-swagger`: atributos OpenAPI 3 nos controllers e em classes de schema; segurança `bearerAuth`; cada endpoint com request/response, exemplos, e todos os erros possíveis. Campos obrigatórios marcados em `required`; enums listados.
- UI em `/api/documentation` (pública para leitura; as chamadas exigem a chave). JSON gerado por `php artisan l5-swagger:generate`, a correr no deploy (assets servidos por rota do pacote, não precisam da cópia separada de `public/`).
- Teste que valida que o JSON gerado contém os 3 endpoints e o esquema de segurança.

## Refactor necessário
- `app/Services/IsvCalculator` (ou nome equivalente): extrai o cálculo de `ImportSimulatorController` (devolve DTO/array estruturado; o controller do site passa a montar o HTML a partir dele, resposta do site inalterada). Testes de regressão com casos reais antes e depois.
- `app/Services/ImportCostSimulator`: ISV + serviços + total, reutilizado pelo `CostSimulatorController`.
- `app/Services/ImportQuoteSubmission`: cliente + `FormProposal` + notificações + emails, usado por `ImportController` e pela API (sem retoma na API).

## Constraints
- Cada rota nova de `/api` não passa pelo `PermissionCatalogTest` de `/gestao`; confirmar que não é preciso entrada em `config/permissions.php`.
- Migration `api_clients`: nomes explícitos curtos; a entrega diz que falta `php artisan migrate` em produção. **Nunca correr migrate**; validar em sqlite.
- Dependência nova: `darkaonline/l5-swagger` (o `composer.json` já tem alterações por outra tarefa; não fazer commit dessas).
- Testes: feature tests da API (auth, 403 por código errado, 422, 429, sucesso, atribuição/origem), unit do `IsvCalculator`, regressão do site.

## Deixado ao implementador
Nome exato dos services/DTOs, limites de rate, formato da `reference`, estrutura do `breakdown` (desde que estável e documentada), ajustar listas de enums ao que o formulário já aceita.
