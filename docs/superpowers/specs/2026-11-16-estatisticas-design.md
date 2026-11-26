# Estatísticas do site no backoffice — desenho

Data: 2026-11-16. Estado: para aprovação do Pedro.

## Intenção e porquê

O Pedro quer ver o tráfego do site público **diretamente no backoffice**, porque é mais fácil do que ir ao Google Analytics (que não domina). O Google Analytics 4 e o Hotjar **ficam como estão**; isto é recolha própria em paralelo. Existe uma página equivalente noutro projeto do Pedro; esta é a versão adaptada à izzycar.

## Objetivos

- Página `/gestao/estatisticas`, só para administradores, com dois separadores: **Tráfego** e **Viaturas e formulários**.
- Período: hoje, 7, 30 ou 90 dias, ou intervalo personalizado (máximo 1 ano).
- Só contagens agregadas. Nunca se mostram nem exportam identificadores de visitantes nem dados pessoais.
- Exportação CSV de 4 relatórios (tráfego, viaturas, filtros, formulários), protegida contra fórmulas do Excel (prefixo `'` em células que começam por `= + - @`).
- Só se recolhe com o consentimento de estatísticas já dado no banner de cookies existente.
- Dados com mais de 395 dias apagados todas as noites.

## Não-objetivos e anti-objetivos

- **Sem «online agora» e sem `heartbeat`**: decisão do Pedro, elimina a maior parte das escritas na MySQL partilhada.
- Sem «tempo ativo médio» exato (dependia do `heartbeat`). Em vez disso, «duração estimada da sessão» = último evento − primeiro evento (rotulada como estimativa).
- Não substitui nem altera o Google Analytics/Hotjar.
- Nunca guardar: IP, user-agent em bruto, emails, telefones, respostas de formulários, texto livre do visitante.
- Anti-objetivo: tornar o site mais lento ou falhar um pedido do visitante por causa das estatísticas. A recolha falha em silêncio.

## Constraints (do projeto)

- Laravel 12, MySQL de produção (Hostinger) e sqlite nos testes. **Nunca correr `migrate` sem autorização**; a migration precisa de nomes curtos (≤64 caracteres) para índices e a entrega diz «falta correr `php artisan migrate` em produção».
- Rotas de `/gestao` têm de ficar cobertas por `config/permissions.php` (`PermissionCatalogTest`): ficam em `admin_only`.
- Controllers finos, lógica em `app/Services`, views em `resources/views/admin/v2` com `layouts.admin-v2`, texto em português de Portugal.
- Consultas de agregação têm de funcionar em sqlite e MySQL (funções de data só de MySQL precisam de emulação nos testes).
- CSP: o endpoint é do mesmo domínio (`connect-src 'self'`), sem alterações esperadas.

## Abordagens consideradas

1. **Tabela de eventos em bruto** (escolhida pelo Pedro): uma linha por evento, agregação feita ao consultar, purga noturna. Responde a visitantes únicos, sessões, novos/recorrentes e funis; permite perguntas novas depois. Custo: consultas sobre uma tabela que cresce, mitigado por índices e pelo limite de 1 ano.
2. Só contadores diários: levíssimo, mas perde únicos, sessões e funis.
3. Híbrido (bruto curto + contadores): mais robusto a volume, mais trabalho; fica como evolução possível.

## Desenho (decisões do Pedro e minhas)

**Recolha (browser → servidor)** — *minhas escolhas*
- Script pequeno incluído no layout público, só ativo quando `localStorage.cookies_analytics === 'true'` (a chave que o banner atual já grava); se o consentimento for dado a meio da visita, passa a enviar a partir daí.
- Envia por `navigator.sendBeacon`/`fetch keepalive` para `POST /_a`, sem bloquear nada.
- Identificadores: `visitor` (aleatório em `localStorage`) e `session` (aleatório em `sessionStorage`). No servidor guardam-se **só como hash**, nunca aparecem na página ou nos CSV.
- Eventos aceites (lista fixa; o resto é ignorado): `page_view`, `vehicle_view`, `filter_used`, `form_view`, `form_start`, `form_submit`.
  - `vehicle_view`: o cliente envia só a referência; marca/modelo/versão são resolvidos no servidor a partir de `V3Vehicle` (não se confia no cliente).
  - `filter_used`: só os filtros fixos da lista de viaturas (marca, modelo, combustível, …) e valores permitidos.
  - `form_*`: formulário ∈ {importação, retoma, consignação, simulador, contacto}; só o nome do formulário, nunca conteúdo.
- Resposta sempre `204`, mesmo para pedidos inválidos. Rota fora do CSRF (como `csp-report`) e com um limite largo por IP (a falha só afeta a estatística, nunca o visitante).
- Servidor: classifica dispositivo (mobile/tablet/desktop) e browser a partir do user-agent e **descarta o user-agent**; ignora bots conhecidos; guarda só o domínio do `referrer` e `utm_source/medium` para a origem do tráfego; caminho normalizado (sem query string).
- País: **fora da v1** (não há GeoIP no projeto); fica listado como possível evolução.

**Armazenamento** — *minha escolha*
- Uma tabela `analytics_events` (data/hora, hash do visitante, hash da sessão, evento, caminho, domínio de origem, origem/meio, dispositivo, browser, campos de meta fixos em JSON curto) com índices por data+evento e por sessão. Modelo, enum de eventos em `app/Enums`, serviço `AnalyticsService` para gravar e agregar.
- Comando `analytics:purge` (apaga > 395 dias) agendado diariamente no `Kernel` com o `protegido(...)` habitual.

**Backoffice**
- `AnalyticsController` fino em `app/Http/Controllers/Admin`; rotas `admin.v2.analytics.*` (página + exportação); entrada no menu do BO; só administradores (`admin_only` em `config/permissions.php`).
- **Tráfego**: visitantes únicos, sessões, visualizações, novos vs recorrentes (primeiro evento do visitante dentro/fora do período), páginas por sessão, duração estimada; gráfico por hora (hoje) ou por dia, sem buracos; rankings de páginas, origem do tráfego, sites de referência, dispositivos e browsers.
- **Viaturas e formulários**: viaturas mais vistas (por referência e por marca/modelo), filtros mais usados, funil de cada formulário (visto → iniciado → submetido, taxa de conclusão, abandono inferido) e, em complemento, leads criadas no período por origem (tabela `clients` já existente, como verdade).
- Cache curto (alguns minutos) das agregações pesadas; intervalo personalizado limitado a 366 dias.

## Entrega e verificação

- Testes em sqlite: ingestão (consentimento não verificável no servidor; lista fixa, resposta 204, bots ignorados, nada pessoal gravado), agregações com dados controlados, página só para admin, CSV com proteção de fórmulas, purga.
- Documentação nova em `docs/estatisticas.md` e linha em `CLAUDE.md`.
- Deploy: `php artisan migrate` em produção antes de publicar; sem alterações em `public/` esperadas (JS inline/Blade).

## O que fica para quem constrói

- Nomes exatos de tabela/colunas/índices e do enum, estrutura dos serviços, desenho visual da página (seguir os componentes do BO V2), bibliotecas de gráfico (reutilizar a que o BO já usa, se existir), regras exatas de classificação de browser/dispositivo/bots.

## Decisões acrescentadas após a revisão (minhas, para o Pedro confirmar)

- **Formulários:** o browser envia `form_submit` quando o envio corre bem (no formulário de importação, na resposta de sucesso do `fetch`; nos restantes, na página/resposta de sucesso). `form_view` envia-se uma vez por visualização de página e `form_start` na primeira interação com o formulário, uma vez por sessão e formulário. Como o funil de browser pode divergir da realidade, a página mostra ao lado as **leads criadas** (`clients.created_at`, agrupadas por `lead_source` com o enum `LeadSource`, incluindo `EVEXPERIENCE`), que são a verdade.
- **Viaturas e filtros:** a referência de `vehicle_view` é o último segmento do URL (`V3Vehicle.reference`). `filter_used` só aceita as chaves de filtro que a lista de viaturas já usa (a lista do `VehiclesController`); os valores guardam-se limpos e truncados a 50 caracteres, sem consultar a base de dados em cada pedido.
- **Hashes:** `visitor` e `session` guardam-se com HMAC usando a chave da aplicação (fixa), para manter «novos vs recorrentes» durante os 395 dias. Não se guarda IP nem user-agent. Convém a política de privacidade mencionar as estatísticas próprias.
- **Páginas contadas:** só o layout público (as páginas `coming-soon`, `social-mockup` e o backoffice ficam fora). O caminho é normalizado sem query string e colapsa segmentos dinâmicos (`/viaturas/*` para o detalhe, `/noticias/*` para o detalhe de notícia); o carregamento AJAX da lista não conta como página.
- **Fuso horário:** guarda-se em UTC (o `APP_TIMEZONE` está em UTC por omissão) e os períodos, «hoje» e os baldes por hora/dia calculam-se em **Europe/Lisbon**.
- **Exportação:** uma só rota com o parâmetro do relatório (`traffic`, `vehicles`, `filters`, `forms`), validado por lista fixa.
- **Volume:** escrita síncrona, sem fila; limite de 120 pedidos por minuto por IP em `/_a`; agregações com cache de alguns minutos. Se a tabela crescer demasiado, passa-se ao desenho 3 (contadores diários).
