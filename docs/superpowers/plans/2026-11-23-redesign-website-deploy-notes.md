# Redesign do site público — notas de deploy

- Sitemap: não copiar o `public/sitemap.xml` estático. A rota dinâmica `frontend.sitemap` só responde se o ficheiro for removido da pasta pública do domínio (o ficheiro estático tem precedência no servidor).
