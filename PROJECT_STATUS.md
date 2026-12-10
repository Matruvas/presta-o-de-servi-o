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

Status: implementação e revisão técnica complementar concluídas; testes integrados pendentes de ambiente e aguardando autorização para a Fase 4.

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

### Revisão complementar de segurança

Status: revisão realizada; problemas identificados corrigidos sem executar alterações no banco.

| Verificação | Resultado |
|---|---|
| Elevação de função no cadastro | Não aceita `admin`; a função vem de allowlist de morador/profissional. Nenhuma rota de autoalteração de função foi encontrada. |
| Profissional pendente | Pode acessar o próprio perfil para completar o cadastro; middleware exige status `approved` para dashboard, serviços e avaliações. |
| Rotas administrativas | Todas consultam função atual no banco pelo middleware `requireAuthenticatedRole(['admin'])`. |
| Tokens de recuperação | Novo pedido substitui o hash anterior; redefinição transacional limpa o token e impede reutilização. |
| Expiração e armazenamento | Token aleatório de 32 bytes, validade de uma hora; somente SHA-256 persistido. |
| SQL Injection, XSS e CSRF | Nenhuma falha confirmada na revisão. Consultas de autenticação são parametrizadas; saídas/formulários são escapados e protegidos por CSRF. |
| Limitação de login | Contagem e registro são executados no servidor na tabela `auth_attempts`: 5 por e-mail ou 30 por IP em 15 minutos; recuperação limita 3 por e-mail ou 10 por IP por hora. Login bem-sucedido limpa somente a conta autenticada e preserva contadores de outras contas no mesmo IP. |
| Sessões e cookies | ID regenerado no login, modo estrito, cookies HttpOnly/SameSite, Secure sob HTTPS e expiração por inatividade/duração absoluta. |
| Dados sensíveis | Segredos ficam fora do código; login de conta inexistente agora executa verificação de hash fictício em memória para reduzir diferença de tempo e enumeração. |
| Migração | Sem comandos de remoção ou reescrita de dados. O índice único de telefone roda primeiro para que duplicidades impeçam alterações posteriores. Aplicação deve ser precedida de backup e inspeção dos dados. |
| HTTPS em recuperação | `APP_BASE_URL` é validada para exigir HTTPS em produção e rejeitar credenciais, query/fragment e CRLF. |

#### Testes adicionados/atualizados
- Aprovado: gate de status profissional testado com SQLite em memória para estados pendente, aprovado, bloqueado e inexistente.
- Aprovado: URLs de recuperação exigem HTTPS em produção, aceitam localhost HTTP em desenvolvimento e rejeitam credenciais embutidas.
- Aprovado: limitador de tentativas conta tentativas pelo IP e por conta de forma independente.
- Aprovado: contadores por conta e IP são independentes; autenticação de uma conta não zera tentativas de outras contas no mesmo IP.
- Aprovado: tentativa de registro com `role=admin` é rejeitada pela validação de função.
- Aprovado: PHP lint, testes de autenticação, `node --check` e `git diff --check`.
- Rotas `/painel/servicos.php` e `/painel/avaliacoes.php` passaram a exigir aprovação; as rotas administrativas seguem verificando função no backend.

#### Ainda depende de ambiente real
- MySQL/MariaDB: execução da migração, verificação de duplicidade de e-mail/telefone, cadastro simultâneo, login bom/ruim, persistência de rate limit no driver MySQL, proteção de funções por sessões autenticadas e atomicidade de uso/expiração/reutilização de token.
- SMTP: verificar comportamento de tempo do endpoint de recuperação com servidor real; a mensagem e o código HTTP são genéricos, mas o envio SMTP síncrono a um endereço existente pode ter duração diferente.
- SMTP: conexão, autenticação TLS/SSL, entrega de e-mail e validação de link recebido.
- Infraestrutura: confirmar que o proxy reverso remove e define corretamente `X-Forwarded-Proto`; a configuração usa esse cabeçalho para identificar HTTPS atrás de proxy confiável.
- A migração é específica para bancos antigos sem `uq_users_phone`, `auth_version` e `auth_attempts`. O índice de telefone é aplicado antes das demais mudanças para evitar alterações parciais se houver duplicidades exatas. Não reaplique em banco já migrado; confira o estado atual do schema e resolva duplicidades sem apagar contas.

### Revisão complementar (10/12/2026)

- Alterações corretivas somente no código e documentação; nenhum comando SQL foi executado e nenhum dado foi alterado.
- Revisão estática encontrou e corrigiu o acesso de profissionais pendentes ao dashboard e uma limpeza de rate-limit por IP que poderia afetar outras contas.
- Migração revisada: sem `DELETE`, `DROP`, `TRUNCATE` ou atualização de registros. O preflight de telefone deve incluir duplicidades após normalização de telefones legados formatados de maneiras diferentes.
- Resultado da revisão: nenhuma falha restante confirmada nos itens de SQL injection, XSS, CSRF, alteração de função via cadastro, armazenamento/uso de token ou proteção backend de rotas administrativas; os testes de MySQL e SMTP reais permanecem pendentes conforme acima.

## Próxima etapa

Aguardar autorização explícita para iniciar a Fase 4. Não iniciar a Fase 4 até autorização.

Aguardar aprovação da Fase 2. A Fase 3 só será iniciada após aprovação explícita.

## Revisão corretiva das funcionalidades existentes

Status: revisão e correções estruturais concluídas; não inicia a Fase 4.

### Páginas completadas
- Página de categorias consultando a categoria ativa, profissionais aprovados/ativos vinculados, foto, nome, descrição resumida, localização, especialidades e paginação.
- Perfil público consultando apenas profissionais aprovados, ativos e não bloqueados; exibe apresentação, categorias, regiões, serviços/preços, portfólio, avaliações aprovadas e WhatsApp público.
- Busca de profissionais com filtros preparados por nome, descrição, categorias, serviços, cidade, bairro, categoria e ordenação; inclui contagem, paginação e limpeza de filtros.
- Cartões profissionais reutilizáveis com foto real, descrição, localização, avaliação e botão público de WhatsApp.
- Painel profissional conectado ao banco: dashboard real, edição de perfil e categorias, disponibilidade, cadastro/ativação/exclusão de serviços e visualização de avaliações.
- Painel administrativo protegido com dashboard real e operações iniciais de profissionais, usuários, categorias, avaliações e configurações.

### Correções da revisão
- A página pública não mostra dados fictícios quando o banco está indisponível.
- Consultas reais usam parâmetros PDO; a busca separou parâmetros repetidos para compatibilidade com `PDO::ATTR_EMULATE_PREPARES=false`.
- Perfis bloqueados, reprovados ou indisponíveis não aparecem em listagens públicas.
- WhatsApp é gerado somente com números normalizados no formato brasileiro completo.
- Todas as operações POST dos novos painéis verificam CSRF e ownership por `professional_id`.
- Arquivos/rotas existentes foram preservados; não foram iniciadas novas fases ou módulos além das funcionalidades já previstas.

### Verificações realizadas
- Todos os arquivos PHP passaram pelo `php -l`.
- JavaScript passou pelo `node --check`.
- `git diff --check` passou.
- Smoke test HTTP: homepage, busca, categoria e perfil retornaram 200; painel profissional e administrativo redirecionaram sem sessão.
- Busca testada em navegador a 390 px: sem overflow horizontal, filtros visíveis e estados vazios exibidos.
- Console do navegador sem erros JavaScript.
- Nenhum placeholder textual “Hello, World” ou “TODO/FIXME” permaneceu nas páginas PHP revisadas.

### Pendências que dependem de ambiente real
- Validar integração da busca e paginação diretamente no MySQL/MariaDB com dados reais.
- Validar upload/foto quando houver caminho de imagem autorizado.
- Validar cadastro, edição e relação de categorias no banco.
- Validar painel profissional com usuários aprovados e pendentes reais.
- Validar operações administrativas e atualização de indicadores em MySQL.
- Validar execução do schema/migração e dados de produção com backup.
- Validar entrega de e-mail SMTP e links reais de recuperação.
