# API de parceiros (v1)

API REST para parceiros/angariadores: cálculo de ISV, simulação de custos de importação e submissão de cotações. Documentação interativa (Swagger UI): **`/api/documentation`**.

## Autenticação
`Authorization: Bearer <chave>`. Cada chave (`api_clients`) é de um site e está ligada a um parceiro; só o hash fica na BD.

```
php artisan api-clients:create "Site do Parceiro" CODIGO_PARCEIRO   # mostra a chave UMA vez
php artisan api-clients:list
php artisan api-clients:revoke {id}
```

`CODIGO_PARCEIRO` é o `referral_code` do utilizador parceiro (o mesmo do `?angariador=` do site).

## Endpoints (`/api/v1`)
| Método | Caminho | O que faz |
|---|---|---|
| POST | `/isv/calculate` | ISV (tabela A) com detalhe do cálculo |
| POST | `/import-costs/simulate` | ISV + serviços (só `services_total`) + valor da viatura. Só cálculo, não grava |
| POST | `/quotes` | Cria o pedido de cotação (como o formulário de importação, sem retoma) |

- `/quotes`: `partner_code` é obrigatório e tem de ser o do parceiro da chave (senão 403). O pedido fica com `angariador_code`, dono do cliente = parceiro e origem `API · <site> (<parceiro>)` em `FormProposal.source` e `Client.origin` (`lead_source` continua `importacao`).
- Limites: 60 pedidos/min por chave; 20/min em `/quotes`.
- Campos e valores = os dos formulários do site (ex.: `uniao-europeia`, `gasolina`, `particular`).

## Erros
Sempre `{"error": {"code", "message", "details"?}}`, em inglês: `unauthenticated` 401, `forbidden` 403, `not_found` 404, `method_not_allowed` 405, `validation_failed` 422 (`details` por campo), `too_many_requests` 429 (+`Retry-After`), `server_error` 500 (sem detalhes internos).

## Código
- Controllers `app/Http/Controllers/Api/V1`, pedidos `app/Http/Requests/Api/V1`, erros `app/Support/Api`, middleware `api.client` / `api.locale`.
- Lógica partilhada com o site: `IsvCalculator`, `ImportCostSimulator`, `ImportQuoteSubmission` (`app/Services`).
- Swagger: atributos OpenAPI em `app/Docs` e nos controllers. `ApiDocsContractTest` garante que campos/obrigatórios documentados coincidem com as regras de validação: ao mudar uma regra, atualizar o schema.

## Deploy
1. `php artisan migrate` (tabela `api_clients`).
2. `php artisan l5-swagger:generate` (o JSON vai para `storage/api-docs`, fora do git).
3. Criar a primeira chave com `api-clients:create`.
