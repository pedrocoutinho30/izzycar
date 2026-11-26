# SEO — checklist para o Pedro

O que o código já faz (títulos, descrições, canonical, dados estruturados, sitemap, robots, ligações internas) está
coberto por testes. Esta lista é o que **fica de fora do código**: ações tuas, a fazer depois do deploy.
Nada aqui garante posições no Google: os resultados dependem da concorrência, da idade do site e do conteúdo, e
demoram semanas.

## 1. Auditoria local: `php artisan seo:audit`

Percorre todos os URLs do sitemap, pede cada página em processo (sem rede) e verifica título, description,
canonical, `<h1>`, imagens sem `alt`, JSON-LD e imagem de partilha. É **só de leitura**: não escreve na base de dados.

```
php artisan seo:audit                                  # todos os URLs do sitemap, tabela
php artisan seo:audit --json                           # saída para máquina
php artisan seo:audit --url=/importacao --url=/noticias   # só estes caminhos
```

Cuidados:
- Correr em local (com uma base descartável) ou em staging, **nunca contra a base de dados de produção** (um `.env`
  local pode apontar para ela; ver §7 das notas de deploy). **Não correr em produção com o modo de manutenção ligado** (`maintenance_mode` com
  `APP_ENV=production`): todos os URLs devolvem a página "brevemente" (200) e a auditoria seria enganadora.
- Confirmar `DB_HOST`/`DB_DATABASE` antes de correr: o comando só lê, mas não deve tocar na base de produção.
- Código de saída 1 se existir pelo menos uma flag grave.

Flags **graves** (bloqueiam): `ESTADO` (resposta diferente de 200 ou exceção), `TITULO_AUSENTE`,
`DESCRICAO_AUSENTE`, `H1` (não há exatamente um), `JSONLD_INVALIDO`, `CANONICAL_AUSENTE` (só em páginas indexáveis).

Flags de **aviso**: `TITULO_TAMANHO` (menos de 20 ou mais de 60 caracteres), `DESCRICAO_TAMANHO` (menos de 70 ou
mais de 160), `TITULO_DUPLICADO`, `DESCRICAO_DUPLICADA`, `IMG_SEM_ALT` (imagem sem atributo `alt`),
`CANONICAL_NAO_HTTPS`, `CANONICAL_DIFERENTE` (canonical aponta para outro URL; não se aplica a `/viaturas?filtro=…`,
que aponta de propósito para `/viaturas`), `OG_IMAGE_AUSENTE`.

Informação (sem flag): `noindex`, `hreflang`, imagens com `alt=""` (decorativas, estão certas), tipos de JSON-LD.

## 2. Depois do deploy (ações tuas)

1. **Google Search Console**: criar a propriedade para `https://izzycar.pt` (verificação por DNS é a mais estável),
   submeter `https://izzycar.pt/sitemap.xml` e confirmar que o estado fica "Com êxito". Ver o relatório de
   cobertura/páginas e o de experiência da página.
2. **Bing Webmaster Tools**: importar a propriedade a partir do Search Console e submeter o mesmo sitemap.
3. **Google Business Profile**: criar/reclamar a ficha. Nome, morada, telefone e email têm de ser **exatamente**
   os do rodapé do site e do JSON-LD (nome, morada, telefone, email das Definições). Qualquer diferença (abreviaturas,
   indicativo, ordem da morada) enfraquece o sinal. Acrescentar fotografias, horário real e categoria correta.
4. **Avaliações reais**: pedir a clientes satisfeitos, com o link da ficha do Google. Não comprar avaliações nem
   escrever avaliações em nome de clientes. O site não declara `aggregateRating` no JSON-LD e assim deve ficar até
   haver avaliações verificáveis visíveis na página.
5. **Diretórios e ligações de entrada (backlinks)**: só os relevantes e reais (associações do setor automóvel,
   diretórios de empresas portuguesas, parceiros, imprensa local). Evitar listas de diretórios em massa.
6. **Notícias**: manter uma cadência que consigas cumprir (por exemplo, 2 a 4 artigos por mês). Escrever sobre dúvidas
   reais de clientes (ISV, documentos, prazos oficiais citando a fonte). Um artigo por tema, com título claro.
7. **Imagem de partilha**: hoje a reserva é o logótipo quadrado (`img/logo-simples.png`). Recomenda-se criar uma
   imagem **1200×630** (PNG ou JPG) para `public/img/og-default.jpg` e depois configurá-la como reserva no componente
   `resources/views/components/iz/seo.blade.php` (acompanhamento a fazer; o ficheiro não foi criado). Lembrar que
   `public/` se copia à mão para o domínio.

## 3. O que medir e quando

No Search Console, em **Desempenho**: impressões, cliques, CTR e posição média, por página e por pesquisa.
Em **Experiência / Core Web Vitals**: LCP, INP e CLS no telemóvel.

- **Semana 1 a 2**: confirmar indexação (páginas indexadas, sitemap lido, sem erros novos).
- **Semana 4 a 12**: primeiros sinais de tendência (impressões e posição média a subir). Comparar sempre com o
  mesmo período e não reagir a variações de uns dias.
- Mudar títulos e descrições com calma: cada alteração precisa de semanas para se medir.
