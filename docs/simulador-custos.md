# Simulador de custos de importação

`/simulador-custos` (site público, `CostSimulatorController` + `CostSimulationService`). Tabela `cost_simulators`, modelo `CostSimulator`.

## Fluxo (desde dezembro de 2026)

1. **Simular**: só os dados da viatura. Não pede nome, email nem telefone. O POST grava a simulação **sem cliente** (`client_id` NULL, `flow_version = 'v2'`) e redireciona para o resultado. O cálculo é o de sempre (`ImportCostSimulator`, partilhado com a API de parceiros); a normalização do valor do carro foi para `CostSimulationService::parseCarValue`.
2. **Resultado** `/simulador-custos/resultado/{token}`: viatura, discriminação de custos, ISV, estimativa. Acesso só pelo `token` (48 caracteres aleatórios, nunca o id); página `noindex`. Aí o visitante pode, sem se identificar:
   - descarregar o **PDF** (`/pdf`, DomPDF, `pdf/cost-simulator.blade.php`; sem dados pessoais);
   - receber o resumo + PDF por **email** (`/email`). Grava `shared_email`/`email_sent_at`; **não cria cliente nem lead**. Limites: 5 envios por simulação e 3 por hora por destinatário, mais `throttle` e anti-spam;
   - **pedir acompanhamento** (`/pedido-contacto`): só isto cria/reaproveita a lead (`ClientMatcher`, `lead_source = 'simulador'`), liga-a à simulação (`client_id`, `lead_requested_at`, `lead_situacao`, `lead_prazo`, `lead_observacoes`), regista na timeline e avisa a equipa (push + email interno). Idempotente por simulação. O consentimento de contacto (obrigatório) é separado do de newsletter (opcional, desligado).
3. Sem notificações para simulações anónimas.

## Estados (`CostSimulator::identificationState`)

`lead` (pediu acompanhamento) › `legado` (fluxo antigo, `flow_version` NULL, já tinha contacto) › `email` (só pediu o envio) › `anonima`. A lista do backoffice tem filtro por estado.

## Histórico e comparação antes/depois

Os registos anteriores **não foram alterados nem convertidos**: ficam com `flow_version = NULL` (= fluxo legado, em que cada simulação era uma lead). Para comparar: `GROUP BY flow_version`; no legado toda a simulação tem contacto, no fluxo novo a conversão é `lead_requested_at IS NOT NULL` / total. Tokens em falta nas simulações muito antigas não foram preenchidos.

## Analytics (GA4)

`public/js/izzy-sim-events.js`, só com consentimento (`window.gtag`) e sem dados pessoais (parâmetros: `combustivel`, `faixa_valor`): `simulation_started` (1.ª interação), `simulation_completed`, `simulation_email_requested` e `simulation_lead_created` (avisos de uso único vindos do servidor), `simulation_pdf_download` (clique), `simulation_contact_clicked` (abertura do pedido; conta também em `contact_clicks`).

## Notas

- Serviços = `total − carro − ISV`; o fixo de serviços (300 € → 150 €) não é guardado, deduz-se.
- `CostSimulatorResultMail` (fluxo antigo) já não é enviado.
- Testes: `CostSimulatorAnonymousFlowTest`, `IzSimulatorTest`, `ImportCostSimulatorTest`.
