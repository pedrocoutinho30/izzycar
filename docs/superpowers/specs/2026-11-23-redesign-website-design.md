# Redesign do site público Izzycar — design

Data: 2026-11-23 · Branch: `redesign/website-premium-i18n` (nunca vai para `main` sem autorização do Pedro; não fazer push sem pedido).

## 1. Intenção

Transformar o site público numa presença digital **minimalista, premium e intemporal**, mantendo a identidade (cores, logótipo), e orientada à conversão: pedir proposta de importação ou contactar. A Izzycar apresenta-se como **marca especializada em importação e legalização automóvel**, não como stand. Transmitir: simplicidade, confiança, modernidade, qualidade, transparência.

Em simultâneo, **preparar o site para vários idiomas** (PT-PT, EN, FR, DE, ES) sem os traduzir agora: o site continua só em PT.

Regra de ouro: cada elemento tem uma função; se não acrescenta valor, sai.

## 2. Objetivos, não-objetivos, anti-objetivos

**Objetivos**
- Redesign consistente de todas as páginas públicas, mobile-first, com design system reutilizável.
- Home que explica, em poucos segundos: o que é a Izzycar, serviços, como funciona, porquê confiar, como pedir proposta.
- Todo o texto estático das views passa para `lang/pt/*.php` (chaves por área), sem texto fixo nos componentes.
- Infraestrutura i18n pronta e desligada: adicionar um idioma = ativá-lo em configuração + criar `lang/xx/`.
- Preservar rotas, SEO existente, formulários, integrações e backoffice.

**Não-objetivos (agora)**
- Traduções EN/FR/DE/ES, tradução de conteúdo da BD, seletor de idioma visível, gestão de traduções no backoffice (só deixar a arquitetura preparada).
- Alterar lógica de negócio, validações, controllers (só o necessário para passar dados às views), modelos ou migrations.
- Tocar no backoffice (`/gestao`).

**Anti-objetivos (seria falhanço mesmo a funcionar)**
- Excesso de cartões/caixas, gradientes, sombras fortes, animações constantes, blocos longos de texto, aspeto de template de stand.
- Números, estatísticas ou testemunhos inventados; frases como "melhores preços do mercado".
- Perder posições de SEO por mudar URLs, títulos ou dados estruturados sem cuidado.
- Páginas meio migradas que parecem de dois sites diferentes sem plano para as convergir.

## 3. Estado atual (recon)

- Laravel 12, Blade + Bootstrap + CSS manual (`public/css/novo-front.css`, `layout.css` ~2900 linhas). Sem Tailwind/Vite; Laravel Mix 5 obsoleto — **não introduzir build novo**; CSS/JS escritos à mão em `public/`.
- Identidade: `#B59151` (dourado), `#92642D` (bronze/theme-color), `#111` (preto), cinzentos neutros; Montserrat (títulos), Open Sans (corpo); `public/img/logo-*.png`. O gradiente bordô `#92642D→#9b1111` é a parte a eliminar.
- Layout: `resources/views/frontend/partials/layout.blade.php` (JSON-LD AutoDealer, GA/Hotjar só após consentimento, `@yield('title'|'meta_description')`, `partials/seo` com `$page->seo`). `header`, `menu*`, `frontend-footer*`, `mobile-bottom-nav`, `cookies` incluídos.
- Páginas: home (`index`), importação, legalização, consignação, retomas, venda, viaturas (lista/detalhe, cada uma com `-desktop` e `-mobile`), notícias, simulador de custos, formulário de importação, estado de legalização, privacidade, termos, proposta pública.
- **Muito texto vem da BD** (modelos `Page`/`PageContent`, `Menu`/`MenuItem`, `Setting`), editável no backoffice. Esse texto **não** vai para `lang/`; é a camada de conteúdo e fica em PT. Só o texto estático das views e dos controllers (validação, mensagens) vai para `lang/`.
- Rotas públicas em `routes/frontend.php`, em PT, sob o middleware `blockInProd`. Formulários POST com `throttle`/`antispam` — não mexer.
- `public/sitemap.xml` é estático (26 URLs, com `http://localhost` — já desatualizado); deploy de `public/` é por cópia manual (ver memória do projeto: `git pull` não atualiza a pasta pública).
- Testes existentes sobre o site público (p. ex. `PublicLayoutAssetsTest`, `FormulariosPublicosLimitesTest`, `PublicPerformancePhase2Test`) têm de continuar a passar.
- `lang/` já tem `en` e `pt` só com `auth/validation/legalization`; `config/app.php` tem `locale=en` (por omissão do `.env`), a corrigir para `pt`.

## 4. Abordagens consideradas

- **A. Design system primeiro, depois página a página (escolhida pelo Pedro).** Tokens + CSS novo + componentes Blade + layout novo; migrar páginas por ordem de impacto, extraindo texto para `lang/pt` em cada uma; remover legado no fim. Prós: nunca fica partido, revisão e commit por página. Contras: convivência temporária de layout antigo e novo.
- **B. Trocar o layout global de uma vez.** Rejeitada: o CSS antigo colide com páginas não migradas; difícil de rever e reverter.

Decisão do builder (não discutida em detalhe com o Pedro, assinalada): fundir as views `-desktop`/`-mobile` de viaturas numa única view responsiva (informado e sem objeção).

## 5. Design visual

**Tokens** (`public/css/izzy.css`, variáveis `--iz-*`; o CSS antigo não é tocado até ao fim):
- Cor: fundo `#fff` e `#faf8f5` (off-white quente), texto `#111`, texto secundário `#5f5f5f`, linhas `#e8e4dd`, acento `#92642D` (texto/links/foco, contraste AA sobre branco) e `#B59151` (detalhes, nunca texto pequeno sobre branco). Botão principal: preto ou bronze sólido, sem gradiente. Sem sombras exceto foco; raio pequeno (6–8 px) e pílula só em botões.
- Tipografia: Montserrat 600/700 nos títulos (escala fluida com `clamp()`), Open Sans 400/600 no corpo, 17–18 px base, entrelinha ≥ 1.6, largura de texto ≤ 65ch. Fontes servidas localmente com `font-display: swap`.
- Espaço: escala de 4 px; secções com 96–140 px de padding vertical em desktop, 64 em mobile.
- Movimento: *fade/translate* de 200–400 ms ao entrar na vista, uma vez; respeita `prefers-reduced-motion`.
- Ícones: um só conjunto linear (SVG inline), sem mistura de famílias.
- Acessibilidade: contraste AA, foco visível, alvos ≥ 44 px, `alt` em todas as imagens, rótulos nos campos.

**Componentes Blade** (`resources/views/components/iz/*`): `section`, `heading` (eyebrow + título + subtítulo), `button`, `link-arrow`, `feature` (ícone + título + texto curto), `step`, `faq`, `field`/`input`/`select`/`checkbox` (com erro), `form-steps` (assistente por etapas), `cta-band`, `whatsapp-fab`, `breadcrumb`. Layout: `layouts/iz.blade.php` (reutiliza o JSON-LD, analytics/consentimento, cookies e SEO atuais, movidos sem alteração de comportamento).

**Navegação:** `Importação · Legalização · Viaturas · Simulador · Notícias` + CTA "Pedir proposta". Desktop: barra fina e transparente sobre o hero, sólida ao fazer scroll. Mobile: menu em ecrã inteiro aberto por um botão; mantém-se o atalho de WhatsApp. O menu continua a ser alimentado pelos `Menu`/`MenuItem` da BD quando existirem; as entradas acima são o *fallback* e a referência de estrutura. Retomas, venda e consignação ficam no rodapé e dentro das páginas de serviço.

**Rodapé:** 3 colunas curtas (serviços, empresa/legal, contacto), redes sociais, aviso legal e preferências de cookies.

## 6. Homepage

1. **Hero:** título curto ("Importamos o seu carro. Tratamos de tudo."), subtítulo de uma frase, CTA principal "Pedir proposta de importação" (→ formulário), CTA secundário "Conhecer os serviços" (âncora). Fotografia automóvel de qualidade, larga, com texto sobre zona limpa; imagem LCP pré-carregada (manter `preload` e `webp` responsivos). Copy final é decisão minha, em PT-PT, sem superlativos.
2. **Serviços:** 3 entradas (Importação, Legalização, Viaturas), cada uma com ícone, 1 linha e link — lista limpa, não cartões com sombra.
3. **Como funciona:** 4 passos numerados (Pedido → Pesquisa e proposta → Compra e transporte → Legalização e entrega), 1 frase cada.
4. **Confiança e transparência:** 3 compromissos (acompanhamento personalizado, custos explicados antes de decidir, processo completo até à entrega) — **sem números nem testemunhos** (não usar o modelo de testemunhos na home por decisão do brief).
5. **Viaturas em destaque** (se houver stock publicado; usa os dados que a home já recebe — sem alterar lógica).
6. **CTA final:** pedir proposta ou falar por WhatsApp.

## 7. Outras páginas

- **Importação / Legalização / Consignação / Retomas / Venda:** estrutura comum de página de serviço: cabeçalho → "para quem é" e o que inclui (lista curta) → passos → FAQ curta (accordion) → CTA. Conteúdo vindo de `PageContent` mantém-se e é apresentado nesta estrutura; o que for estático vai para `lang/pt`.
- **Formulários** (importação, retomas, avaliação de consignação, contacto de viatura): campos, nomes e validação **inalterados** (`name`, rotas, honeypot, antispam, consentimentos); só muda a apresentação. Importação em etapas (identificação → o que procura → pagamento/prazo → confirmação) com a mesma submissão final num único POST e *fallback* sem JavaScript (todos os passos visíveis). Erros e sucesso próximos do campo, texto claro.
- **Viaturas:** lista com filtros simples e grelha limpa (foto, título, 3 dados); detalhe com galeria, ficha resumida e CTA de contacto; uma única view responsiva por página; JSON-LD e cache atuais preservados.
- **Simulador de custos / resultado:** mesmo formulário e resultado, novo estilo; valores formatados em PT-PT via helper.
- **Notícias:** lista e artigo de leitura confortável (coluna estreita, tipografia grande).
- **Estado da legalização e proposta pública:** novo estilo, sem alterar tokens/URLs/segurança.
- **Privacidade, termos, cookies:** só o enquadramento visual; texto jurídico não é reescrito (só movido para `lang/` se for estático e sem alterar o sentido).

## 8. Arquitetura i18n (preparada, desligada)

- **Config:** `config/locales.php` com `default => 'pt'`, `fallback => 'pt'`, `enabled => ['pt']` (futuros: `en, fr, de, es`, cada um com `name`, `native_name`, `regional` para `og:locale`, `intl` para formatos). `config/app.php`: `locale`/`fallback_locale` a `pt` (via `.env` com default `pt`).
- **Ficheiros:** `lang/pt/{site,nav,home,import,legalization,consignment,trade_in,selling,vehicles,news,simulator,forms,faq,footer,seo,legal}.php`; chaves `area.secção.item`, em *snake_case*; interpolação com `:var`; plurais com `trans_choice`. Os ficheiros existentes (`validation`, `legalization`) mantêm-se; mensagens de validação em PT já cobertas por `lang/pt/validation.php`.
- **Middleware `SetLocale`** (grupo `web`): resolve o idioma por prefixo de URL → cookie → `Accept-Language` → default, **apenas entre os `enabled`**; com só `pt` ativo comporta-se como no-op. Não interfere com formulários (POST mantém locale do pedido).
- **Rotas:** o grupo público em `routes/frontend.php` passa a poder registar-se também sob `/{locale}` quando houver mais de um idioma ativo (loop sobre `enabled`, PT sem prefixo → URLs atuais intactas, sem redirecionamentos). Agora só se regista o grupo PT.
- **Helpers:** `localized_route($name, $params, $locale = null)`, `locale_url()` e formatadores `iz_money()`, `iz_number()`, `iz_date()` (`NumberFormatter`/`Carbon` com o locale `intl`), usados nas views novas.
- **SEO:** componente `<x-iz.seo>` que emite `<title>`, description, canonical, `og:locale`, e `hreflang` + `x-default` **só quando houver > 1 idioma ativo**. `lang="..."` do `<html>` vem do locale atual. Mantém os `@yield('title')`/`partials/seo` atuais para páginas ainda não migradas. Sitemap: gerar dinamicamente (rota `sitemap.xml` com URLs absolutas, uma entrada por idioma ativo com `xhtml:link`) — substitui o ficheiro estático desatualizado; **a cópia manual de `public/` implica remover/não copiar o `sitemap.xml` estático no deploy** (nota de deploy).
- **Seletor de idioma:** componente `<x-iz.language-switcher>` já construído e integrado no header, renderizado apenas se `count(enabled) > 1`.
- **Gestão futura no backoffice:** as chaves usam sempre `__()`/`trans()` através de um único *loader* substituível; documentar que um futuro `TranslationLoader` pode ler overrides da BD por cima de `lang/` sem mexer nas views. **Não** implementar agora.
- **Verificação:** teste que percorre as views públicas e falha se encontrar texto visível em PT fora de `__()` nas views migradas (lista de exceções para conteúdo da BD), e teste que todas as chaves usadas existem em `lang/pt`.

## 9. Restrições

- Sem migrations, sem alterações a lógica de negócio, validações, emails, notificações, integrações, nem ao BO. Nunca correr `migrate`/seeders/`tinker` com escrita (a `.env` aponta para MySQL remoto).
- `PublicLayoutAssetsTest` e restantes testes públicos continuam verdes; novos testes em sqlite em memória.
- Rotas e nomes de rotas mantêm-se; URLs de viaturas/notícias idênticos; JSON-LD, `robots`, canonical atuais preservados ou melhorados.
- CSP em modo *report-only* existente: scripts novos externos só de origens já permitidas; preferir JS inline mínimo/ficheiros locais.
- Performance: CSS crítico pequeno, imagens `webp` responsivas com `width/height`, `loading="lazy"` abaixo da dobra, JS com `defer`, sem bibliotecas novas pesadas (sem jQuery nas views novas).
- Deploy: ficheiros novos em `public/` (css/js/img/fontes) têm de ser copiados à mão para a pasta pública do domínio; o `git pull` não os atualiza.
- Commits em PT `tipo(âmbito): resumo`, só quando pedido; uma página por commit quando for pedido para commitar.

## 10. Plano de entrega (ordem)

0. Fundações: tokens/CSS, componentes, layout `iz`, config e middleware i18n, helpers, testes de base.
1. Home → 2. Importação (página + formulário em etapas) → 3. Legalização → 4. Viaturas (lista + detalhe, fusão desktop/mobile) → 5. Consignação, retomas, venda → 6. Simulador → 7. Notícias → 8. Páginas de estado/proposta → 9. Privacidade/termos/cookies → 10. Limpeza do legado (views e partials sem uso, CSS antigo), sitemap dinâmico, verificação final (testes, acessibilidade, Lighthouse manual, navegação por todas as rotas).

## 11. Decisões do builder (após revisão do documento; a confirmar pelo Pedro)

1. **Conteúdo novo das páginas de serviço (FAQ, "o que inclui", passos, hero, compromissos da home):** o builder redige em PT-PT, de forma conservadora, e guarda em `lang/pt` (não na BD, sem migrations). O texto existente em `PageContent` continua a ser mostrado como está. Afirmações de **prazos, custos, âmbito legal ou fiscal** não são inventadas: usa-se só o que já consta do site atual ou formulações genéricas ("explicamos os custos antes de avançar"). Cada página migrada tem um **ponto de revisão do Pedro** antes de ser dada como fechada, com a lista das frases novas.
2. **Menu:** o header novo usa a estrutura definida em `lang/pt/nav.php` e **não depende** das tabelas `Menu`/`MenuItem`, que ficam intocadas (o layout antigo continua a usá-las enquanto existir). Se o Pedro quiser menus geridos no BO, é um passo posterior. Sem ação em produção.
3. **Hero e fotografias:** usam-se as imagens já existentes em `public/img`. Se nenhuma servir como fotografia de hero premium, entrega-se um hero tipográfico limpo e o Pedro fornece a fotografia depois; o plano não bloqueia nisso.
4. **Fusão desktop/mobile de viaturas:** o JSON de `/viaturas-filtradas` (parâmetros e forma da resposta), as chaves de cache e o conteúdo do JSON-LD mantêm-se **compatíveis**; o markup e o JS dos filtros podem ser reescritos. Existe cobertura em `PublicVehicleListingCacheTest`, que tem de continuar verde. Antes de fundir, o builder confirma como `vehicles-list`/`vehicles-detail` incluem as variantes `-desktop`/`-mobile`.
5. **Visibilidade em produção:** `blockInProd` só mostra `coming-soon` quando `maintenance_mode` está definido nas definições; fora disso o site novo fica visível assim que for publicado. O deploy só acontece com autorização do Pedro, depois de merge autorizado.

## 12. O que fica ao critério do builder

Copy final em PT-PT (curta, sem superlativos), escolha de fotografias entre as existentes em `public/img` (e pedir ao Pedro as que faltarem), escolha do conjunto de ícones SVG, dimensões e breakpoints exatos, nomes finais de componentes/chaves, e quais partials antigos são removidos no passo 10.
