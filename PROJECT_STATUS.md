# Status do projeto

## Visão geral

Plataforma de prestadores de serviços locais em PHP puro, seguindo arquitetura modular e preparada para hospedagem convencional com MySQL/MariaDB.

## Fase 1 — Estrutura inicial

Status: concluída e aprovada.

### Entregas
- Estrutura de diretórios pública e privada criada.
- Configuração centralizada da aplicação.
- Loader de variáveis de ambiente.
- Conexão PDO com MySQL preparada.
- Bootstrap com segurança básica de cabeçalhos e sessão.
- Schema completo em `database/schema.sql`.
- Categorias iniciais e configurações padrão documentadas no banco.
- Proteção do diretório privado no Apache.
- Arquivo `.env.example` criado.

### Verificações
- Todos os arquivos PHP existentes passaram pelo `php -l`.
- Configuração da aplicação carregada por CLI.
- Todas as tabelas previstas foram identificadas no schema.
- Não foi possível executar o schema localmente porque não havia servidor ou cliente MySQL/MariaDB disponível no ambiente.

## Fase 2 — Identidade visual

Status: concluída e aprovada.

### Entregas
- Design system com paleta azul confiável, tipografia moderna, espaçamentos consistentes e componentes reutilizáveis.
- Cabeçalho responsivo com navegação móvel.
- Homepage com hero, busca, categorias, profissionais em destaque, profissionais melhor avaliados, explicação do funcionamento, faixa de confiança, chamada para profissionais e rodapé.
- Estados vazios reais para o período anterior ao cadastro de profissionais.
- Integração preparada com banco de dados sem dados fictícios apresentados como profissionais reais.
- Componentes PHP reutilizáveis para `head`, `header`, `footer` e cartão de profissional.
- Ícones SVG reutilizáveis sem dependência de bibliotecas externas.
- Pesquisa direcionada para a página de profissionais.
- Estados públicos mínimos para pesquisa, categoria e perfil profissional.
- CSS responsivo para computador, tablet e celular.
- JavaScript para navegação móvel e comportamento acessível.

### Arquivos principais
- `public_html/index.php`
- `public_html/profissionais.php`
- `public_html/categoria.php`
- `public_html/profissional.php`
- `public_html/assets/css/app.css`
- `public_html/assets/js/app.js`
- `app/views/partials/head.php`
- `app/views/partials/header.php`
- `app/views/partials/footer.php`
- `app/views/partials/professional-card.php`
- `app/helpers/icons.php`

### Verificações realizadas
- Visualização em navegador desktop: concluída em largura ampla.
- Visualização em navegador móvel: concluída em 390 px.
- Console do navegador: sem erros JavaScript registrados.
- Ausência de overflow horizontal: confirmada em 390 px.
- Navegação móvel: botão abre e fecha o menu com estado ARIA atualizado.
- O schema não foi executado porque não havia servidor MySQL/MariaDB disponível.

## Fase 3 — Cadastro, autenticação e sessões

Status: implementação concluída; testes integrados pendentes de ambiente e aguardando aprovação.

### Entregas
- Cadastro de morador e profissional com validação frontend/backend, e-mail normalizado, telefone brasileiro normalizado e senha `password_hash()`.
- Unicidade de e-mail e telefone validada no serviço e protegida no banco por índices únicos; contas profissionais criam perfil privado pendente de aprovação.
- Login com `password_verify()`, mensagens genéricas para credenciais inválidas, rehash oportunista e limitação persistida de tentativas por e-mail/IP.
- Sessões com ID regenerado no login, cookies HttpOnly/SameSite e Secure em HTTPS, validade por inatividade e duração absoluta.
- Middleware consultando estado e função atuais no banco em todas as rotas `/painel/` e `/admin/`; recuperação de senha incrementa `auth_version` para invalidar sessões existentes.
- Logout exclusivamente via POST com CSRF e destruição da sessão.
- Recuperação de senha com token aleatório de uso único, validade de uma hora e somente hash salvo no banco; resposta não revela se o e-mail existe.
- Envio SMTP autenticado por TLS/SSL configurado via variáveis de ambiente.
- Formulários responsivos integrados à identidade visual anterior, com validação do navegador, mensagens acessíveis e estado de envio.
- Migração aditiva em `database/migrations/2026_12_10_auth_security.sql`; não apaga registros. Antes de aplicar em banco existente, conferir telefones duplicados conforme consulta comentada na migração.
- Testes automatizados independentes do banco em `tests/auth_validation_test.php`.

### Arquivos criados nesta fase
- `app/helpers/security.php`
- `app/middleware/auth.php`
- `app/services/auth_service.php`
- `app/services/auth_validation.php`
- `app/services/mail_service.php`
- `app/services/rate_limiter.php`
- `database/migrations/2026_12_10_auth_security.sql`
- `public_html/recuperar-senha.php`
- `public_html/redefinir-senha.php`
- `tests/auth_validation_test.php`

### Arquivos modificados nesta fase
- `.env.example`
- `PROJECT_STATUS.md`
- `app/bootstrap.php`
- `app/config/app.php`
- `app/config/database.php`
- `app/views/partials/footer.php`
- `app/views/partials/header.php`
- `database/schema.sql`
- `public_html/admin/avaliacoes.php`
- `public_html/admin/categorias.php`
- `public_html/admin/configuracoes.php`
- `public_html/admin/index.php`
- `public_html/admin/profissionais.php`
- `public_html/admin/usuarios.php`
- `public_html/assets/css/app.css`
- `public_html/assets/js/app.js`
- `public_html/cadastro.php`
- `public_html/index.php`
- `public_html/login.php`
- `public_html/logout.php`
- `public_html/painel/avaliacoes.php`
- `public_html/painel/index.php`
- `public_html/painel/perfil.php`
- `public_html/painel/servicos.php`

### Testes realizados
- `php -l` em todos os arquivos PHP: aprovado.
- `php tests/auth_validation_test.php`: aprovado (validação de registro, e-mail/telefone, senha, CSRF, rotação e expiração de sessão, logout).
- POST de cadastro com campos inválidos e CSRF válido: erros de nome, e-mail, telefone, função e senha renderizados pelo backend sem iniciar conexão de banco.
- POST de login com CSRF inválido: bloqueado antes de consultar o banco.
- `node --check public_html/assets/js/app.js`: aprovado.
- Navegador: cadastro, login, recuperação e redefinição renderizam com HTTP 200; console sem erros.
- Navegador móvel a 390 px: sem overflow horizontal; mismatch de confirmação de senha é bloqueado pelo navegador.
- Acesso anônimo às quatro rotas de painel e seis rotas administrativas: todas redirecionam para login (HTTP 303).
- Logout POST com token CSRF válido: encerra sessão e redireciona à homepage.
- Cookie HTTP observado com `HttpOnly` e `SameSite=Lax`; `Secure` é aplicado quando HTTPS está ativo.

### Limitações e testes pendentes
- Não há arquivo `.env`, servidor/cliente MySQL ou credenciais de banco configurados neste ambiente. Os fluxos reais de cadastro, duplicidade concorrente, login correto/incorreto, bloqueio persistido, controle de permissões de contas autenticadas e uso/expiração/reutilização de token não puderam ser executados contra MySQL.
- SMTP não está configurado; envio e entrega de e-mail não foram testados. Configure `APP_BASE_URL`, `APP_KEY` e `SMTP_*` no `.env` antes de habilitar o fluxo em produção. Gere `APP_KEY` com `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"`.
- Para banco existente, faça backup, verifique duplicidades de telefone e aplique a migração uma única vez. Para banco novo, use `database/schema.sql`.
- O driver PDO MySQL existe no PHP local, mas não havia servidor MySQL/MariaDB acessível.

## Próxima etapa

Aguardar aprovação explícita da Fase 3. Não iniciar a Fase 4 até aprovação.

Aguardar aprovação da Fase 2. A Fase 3 só será iniciada após aprovação explícita.
