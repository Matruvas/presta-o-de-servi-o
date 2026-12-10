# Prévia visual — Prestadores Locais

Site estático em HTML, CSS e JavaScript Vanilla, preparado para publicação independente na Vercel. A pasta não depende do PHP, MySQL, Node.js em runtime ou de arquivos fora dela.

## Importante

Esta prévia serve somente para avaliação visual. Os nomes, perfis, avaliações, métricas e registros apresentados são fictícios. Busca, formulários, filtros e ações administrativas operam apenas no navegador e não persistem dados, autenticam usuários, enviam e-mails nem contatam profissionais.

## Publicar na Vercel

1. Importe o repositório na Vercel.
2. Em **Root Directory**, selecione `preview-vercel`.
3. Configure **Framework Preset** como `Other`.
4. Não é necessário Build Command nem Output Directory; a Vercel publica diretamente o `index.html`.
5. Publique. Todas as páginas usam parâmetros de consulta do próprio `index.html`, por exemplo `/?p=professionals`; não é necessária configuração de rewrite.

Para testar localmente sem runtime de aplicação, abra `index.html` no navegador. Se preferir um servidor de arquivos estáticos, use qualquer servidor local já disponível; não há dependências para instalar.

## Rotas de demonstração

Homepage: `/?p=home`  
Profissionais e busca: `/?p=professionals`  
Categorias: `/?p=categories`  
Categoria: `/?p=category&slug=eletricistas`  
Perfil: `/?p=profile&id=p1`  
Login / cadastro / recuperação: `/?p=login`, `/?p=register`, `/?p=register-pro`, `/?p=recover`  
Painel profissional: `/?p=pro-dashboard` (também `pro-profile`, `pro-services`, `pro-categories`, `pro-reviews`)  
Painel administrativo: `/?p=admin-dashboard` (também `admin-professionals`, `admin-users`, `admin-categories`, `admin-reviews`, `admin-settings`)

## Identidade e estrutura

`assets/css/app.css` é uma cópia de referência do CSS original. `assets/css/preview.css` acrescenta apenas ajustes para a experiência demonstrativa, mantendo cores, tipografia, cartões, botões e breakpoints do projeto. `assets/js/app.js` implementa templates reutilizáveis, navegação, filtros de demonstração, validação visual, modal e notificações.

Não foram encontrados recursos de imagem originais em `public_html/assets` ou `public_html/uploads`. Os cartões e perfis usam ilustrações vetoriais incorporadas no JavaScript, identificadas como demonstração; não há links externos de imagens.
