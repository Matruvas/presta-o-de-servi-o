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

A Fase 4 foi autorizada e implementada. Aguardar avaliação e aprovação explícita antes de iniciar a Fase 5.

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

## Fase 4 — Gestão completa de profissionais

Status: implementação concluída para avaliação; testes integrados com MySQL/MariaDB e HTTP autenticado dependem da configuração do ambiente. A Fase 5 não foi iniciada.

### Funcionalidades entregues
- Perfil profissional: edição de nome, apresentação, telefone/WhatsApp, e-mail de contato com autorização pública explícita, cidade/UF/bairro, regiões atendidas, disponibilidade, especialidades, horários, categorias e foto.
- Serviços: criação, edição, exclusão, ativação/desativação, preço inicial opcional e modalidade de cobrança (`quote`, `fixed`, `hourly`, `daily`, `visit`), com verificação de propriedade no backend.
- Portfólio: upload JPEG/PNG/WebP por conteúdo detectado, limite de 5 MB e dimensões, nomes aleatórios, legendas, ordenação e exclusão protegida por propriedade.
- Painel profissional: indicadores reais de serviços, categorias, fotos e avaliações, além do estado de aprovação/rejeição/suspensão e justificativa disponível.
- Moderação: busca, filtros e paginação de profissionais; tela de detalhes com aprovação, rejeição justificada, suspensão e reativação que restaura o estado anterior; histórico de transições e registro administrativo.
- A publicação pública exige perfil aprovado e disponível, usuário ativo e função `professional`. Contato por e-mail só é exibido quando autorizado.
- CSRF, validação no servidor, PDO preparado, escape de saída e validação de uploads foram preservados ou aplicados nos formulários/ações modificados.

### Arquivos criados
- `app/services/professional_management.php`
- `database/migrations/2026_12_10_professional_management.sql`
- `public_html/admin/profissional.php`
- `public_html/painel/portfolio.php`
- `tests/professional_management_test.php`
- `public_html/uploads/.htaccess` (proteção contra execução/listagem; exceção adicionada ao `.gitignore` para que o arquivo seja versionado)

### Arquivos modificados
- `.gitignore`
- `PROJECT_STATUS.md`
- `app/helpers/icons.php`
- `app/helpers/public_data.php`
- `app/views/partials/panel-nav.php`
- `database/schema.sql`
- `public_html/admin/profissionais.php`
- `public_html/assets/css/app.css`
- `public_html/assets/js/app.js`
- `public_html/categoria.php`
- `public_html/index.php`
- `public_html/painel/index.php`
- `public_html/painel/perfil.php`
- `public_html/painel/servicos.php`
- `public_html/profissionais.php`
- `public_html/profissional.php`

### Banco e aplicação da migração
- O schema de instalação nova foi atualizado. Em banco existente, aplicar `database/migrations/2026_12_10_professional_management.sql` uma única vez, depois da migração de autenticação da Fase 3.
- A migração acrescenta campos de contato/privacidade, especialidades, horários, estado anterior à suspensão e tipo de cobrança; amplia o limite da justificativa e cria histórico administrativo. Não contém `DROP`, `DELETE` ou `TRUNCATE`.
- Fazer backup integral e validar previamente a versão/estrutura atual do schema. A migração contém `ALTER TABLE ... ADD COLUMN` não idempotentes; não reaplicar em banco já migrado. Nenhum SQL foi executado durante esta etapa.

### Testes e verificações
- Aprovado: `php -l` em todos os 41 arquivos PHP.
- Aprovado: `php tests/professional_management_test.php` e `php tests/auth_validation_test.php`.
- Aprovado: `node --check public_html/assets/js/app.js` e `git diff --check`.
- Aprovado: smoke test HTTP com status 200 para homepage, busca/listagem, categoria, login e cadastro de profissional.
- Aprovado: inspeção no navegador da homepage em desktop e viewport CSS de 390 px, sem overflow horizontal; as rotas públicas de busca, categoria, login e cadastro também renderizaram em 390 px. O navegador não registrou erros de console nem exceções JavaScript.
- Aprovado: menu responsivo abriu e atualizou `aria-expanded` para `true`.
- Não executado: operações persistidas de perfil/categorias/serviços/portfólio/moderação, ownership entre contas e migração SQL; requerem MySQL/MariaDB configurado e contas de teste.
- Não executado: inspeção visual autenticada de painel profissional e administração em tablet/celular; as páginas exigem banco e sessão reais. Não declarar estas telas integradas como aprovadas.

### Limitações e pendências
- O arquivo `.env` não está configurado com `DB_DATABASE`/`DB_USERNAME`; o probe PDO retornou `Configuracao do banco de dados incompleta`, portanto não houve conexão. Cadastro/edição persistidos, CRUD, ownership com duas contas, migração, moderação transacional e consultas públicas precisam de testes de integração em banco configurado.
- Uploads precisam de teste HTTP autenticado no Apache/PHP da hospedagem; o GD não está instalado, portanto a aplicação valida o conteúdo, mas não reencoda/limpa metadados da imagem.
- SMTP não é usado nesta fase; a validação de e-mail real continua dependente da configuração já documentada na Fase 3.
- As telas novas foram preparadas com os estilos responsivos existentes, mas uma inspeção visual autenticada em desktop/tablet/celular depende de sessão e dados de teste reais. Nenhum dado profissional fictício foi adicionado ao banco.
- Nenhum dado de banco foi alterado. Aguardar aprovação desta fase antes de qualquer trabalho da Fase 5.

## Auditoria final corretiva da Fase 4

Status: correção de integridade aplicada; esta auditoria não inicia a Fase 5.

### Problema encontrado e correção
- Revisão externa confirmou que suspender um perfil rejeitado podia gravar `NULL` em `rejection_reason`; ao reativar, o status `rejected` voltava sem a justificativa original.
- A atualização agora preserva a justificativa atual quando o novo status é `blocked` ou quando um status rejeitado é restaurado. Uma nova rejeição substitui a justificativa por uma nova; aprovação limpa justificativas de rejeição. O motivo de suspensão continua sendo gravado separadamente no campo `reason` do histórico e no log administrativo.
- A operação continua transacional: atualização do profissional, histórico de status e log administrativo são persistidos na mesma transação; falha em qualquer etapa causa rollback.
- Testes automatizados cobrem rejeição de pendente, suspensão/reativação de aprovado, suspensão/reativação de rejeitado e preservação independente dos motivos.

### URLs e implantação em subpasta
- Foi criado `app/helpers/url.php` com `appBasePath()` e `appUrl()`, derivados do caminho de `APP_BASE_URL`; caminhos internos rejeitam destinos externos, CRLF e travessia de diretório.
- Links, ações de formulários, assets, imagens públicas e redirecionamentos foram migrados para o helper. Cookies de sessão usam o caminho da aplicação. Links externos permanecem inalterados.
- `tests/url_test.php` verifica geração na raiz e no caminho simulado `/marketplace`, incluindo assets/imagens e rejeição de URLs externas/travessia. Esta validação exercita a geração de URLs; não substitui um teste de implantação no virtual host/subpasta da hospedagem.

### Extensões PHP e imagens
- Ambiente verificado: PHP 8.4.28; `PDO`, `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`, `session`, `iconv` e `pdo_sqlite` disponíveis.
- `gd` e `imagick` não estão instaladas e não são necessárias pelo código atual. `pdo_sqlite` é necessário somente para os testes automatizados que usam banco em memória.
- Uploads conferem MIME pelo Fileinfo e formato/dimensões por `getimagesize`, limite de 5 MB e 24 MP, aceitam JPEG/PNG/WebP e usam 32 bytes aleatórios no nome. A propriedade é conferida pelo ID do profissional no registro antes de edição/exclusão; paths de arquivo gerenciados são restringidos a diretórios e nomes previstos.
- Não há reencodificação nem remoção de metadados. `public_html/uploads/.htaccess` desabilita listagem/CGI e força entrega estática dos formatos aceitos em Apache, desde que as diretivas `.htaccess` estejam habilitadas. `.htaccess` não protege em Nginx; a configuração do servidor deve negar execução/listagem e servir esses arquivos como conteúdo estático antes de publicar.

### Banco de dados e migrações
- `database/schema.sql` é o schema consolidado para banco novo; não é procedimento de upgrade para banco existente.
- Para banco existente anterior à Fase 3: backup, verificação de duplicidade do telefone, migração `2026_12_10_auth_security.sql` uma única vez e depois `2026_12_10_professional_management.sql` uma única vez.
- Para banco que já recebeu a migração de autenticação: aplicar somente a migração da Fase 4, se ainda pendente. Se já aplicada, não reaplicar. Ambas contêm alterações de schema não idempotentes (`ADD COLUMN`); não executar sem comparar o estado do banco.
- As migrações não contêm `DROP`, `DELETE` ou `TRUNCATE`. Nenhuma migração foi executada durante esta auditoria e nenhum dado de produção foi alterado.
- Os detalhes de hospedagem, extensões, URL-base, Apache/Nginx e procedimento de migração foram registrados em `README.md`.

### Segurança revisada
- O achado confirmado foi a perda da justificativa, corrigida conforme descrito. A revisão também verificou os pontos solicitados de CSRF, consultas PDO preparadas, escape de saída, autorização administrativa, propriedade de registros e arquivos, exposição pública de contatos e proteção dos uploads; nenhum outro problema comprovado foi identificado neste escopo.
- A defesa de uploads via `.htaccess` é específica para Apache e não deve ser apresentada como proteção para Nginx. A ausência de GD/Imagick significa que conteúdo não é reencodado.

### Arquivos criados nesta auditoria
- `README.md`
- `app/helpers/url.php`
- `tests/url_test.php`

### Arquivos modificados nesta auditoria
- `PROJECT_STATUS.md`
- `app/bootstrap.php`
- `app/helpers/public_data.php`
- `app/helpers/security.php`
- `app/middleware/auth.php`
- `app/services/professional_management.php`
- `app/views/partials/admin-nav.php`
- `app/views/partials/footer.php`
- `app/views/partials/head.php`
- `app/views/partials/header.php`
- `app/views/partials/panel-nav.php`
- `app/views/partials/professional-card.php`
- `public_html/admin/index.php`
- `public_html/admin/profissionais.php`
- `public_html/admin/profissional.php`
- `public_html/cadastro.php`
- `public_html/categoria.php`
- `public_html/index.php`
- `public_html/login.php`
- `public_html/painel/index.php`
- `public_html/painel/perfil.php`
- `public_html/painel/servicos.php`
- `public_html/profissionais.php`
- `public_html/profissional.php`
- `public_html/recuperar-senha.php`
- `public_html/redefinir-senha.php`
- `tests/professional_management_test.php`

### Testes desta auditoria
- Aprovados: `php -l` em todos os 43 arquivos PHP; `php tests/auth_validation_test.php`, `php tests/professional_management_test.php` e `php tests/url_test.php`; `node --check public_html/assets/js/app.js`; `git diff --check`.
- Testes de imagem incluem conteúdo MIME real, payload de script, metadados manipulados, limite de tamanho e dimensão máxima; os testes de moderação cobrem as transições e preservação de justificativas descritas acima.
- Aprovado: teste de geração de rotas na raiz e em subpasta simulada por `APP_BASE_URL`.
- Aprovado: smoke test HTTP na raiz para homepage, busca, categoria, login e cadastro (HTTP 200); CSS e JavaScript também retornaram HTTP 200. No navegador, viewport de 390 px sem overflow horizontal, menu responsivo abriu e não houve erros de console/JavaScript.
- Aprovado: verificação local das extensões listadas acima; GD/Imagick ausentes e não requeridas.
- Pendentes: transações reais e migrações em MySQL/MariaDB; operações autenticadas de perfil/moderação/upload; confirmação de regras `.htaccess` no Apache da hospedagem ou política equivalente no Nginx; teste real de implantação sob subpasta.
- Nenhum teste foi considerado aprovado sem execução. Aguardar autorização antes de iniciar a Fase 5.
