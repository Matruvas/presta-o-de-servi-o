# Prestadores Locais

Aplicação de marketplace em PHP puro, HTML, CSS, JavaScript Vanilla e MySQL/MariaDB. O diretório `public_html/` é o document root; `app/`, `database/` e `storage/` devem permanecer fora da área pública.

## Requisitos de hospedagem

- PHP 8.1 ou superior.
- MySQL/MariaDB com InnoDB e suporte a transações.
- Extensões PHP obrigatórias:
  - `PDO` e `pdo_mysql` para acesso ao banco.
  - `mbstring` para validação e manipulação de texto UTF-8.
  - `fileinfo` para detectar o MIME real dos uploads.
  - `openssl` para conexões SMTP TLS/SSL.
  - `session` para autenticação e CSRF.
  - `iconv` para gerar slugs a partir de nomes acentuados.
- Para executar os testes automatizados que usam banco em memória, também habilite `pdo_sqlite`.

GD e Imagick **não são requisitos**: o código atual não usa essas extensões nem reencoda imagens. As imagens aceitas são JPEG, PNG e WebP; o servidor valida MIME detectado, assinatura/formato, tamanho e dimensões, e gera nomes aleatórios. Isso não remove metadados nem substitui reencodificação.

Uploads são servidos com regras de proteção em `public_html/uploads/.htaccess`. Essas regras se aplicam a Apache; confirme que `AllowOverride` permite as diretivas usadas. **Nginx ignora `.htaccess`**: nesse servidor, o administrador precisa configurar diretamente a negação de execução/listagem e a entrega estática segura para `uploads/`. Não publique uploads em Nginx sem essa configuração.

## Configuração

1. Copie `.env.example` para `.env` e preencha as credenciais do banco, `APP_KEY`, URL pública e, se necessário, SMTP.
2. Gere a chave da aplicação com `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"`.
3. Configure `APP_BASE_URL` com a origem e o caminho público exatos:
   - Raiz: `https://exemplo.com`
   - Subpasta: `https://exemplo.com/marketplace`
4. Configure o document root do domínio para `public_html/`. Em uma instalação em subpasta, o conteúdo público precisa ser servido sob o caminho informado em `APP_BASE_URL`.
5. Garanta permissão de escrita do PHP somente nos diretórios de upload e logs que a aplicação utiliza. Mantenha `.env` fora do webroot.

URLs internas, redirecionamentos, assets, imagens e caminho do cookie de sessão usam o helper central `appUrl()`/`appBasePath()`, derivado de `APP_BASE_URL`. Links externos permanecem inalterados.

## Instalação e migrações

### Banco novo

Crie o banco e execute `database/schema.sql` uma única vez. O script atual contém `CREATE DATABASE/USE prestadores`; se `DB_DATABASE` tiver outro nome, alinhe essas duas instruções com a configuração antes de executar. Não use o schema inicial como atualização de um banco já existente.

### Banco existente

Faça backup e identifique exatamente quais migrações já foram aplicadas. Execute apenas as pendentes, em ordem:

1. Para banco anterior à Fase 3: confira duplicidades de telefone, inclusive valores legados que se tornam iguais após normalização, e aplique `database/migrations/2026_12_10_auth_security.sql` uma única vez. A criação do índice único pode parar a migração se houver duplicidades; investigue e resolva os registros preservando os dados.
2. Para banco sem os campos/tabela de gestão da Fase 4, aplique `database/migrations/2026_12_10_professional_management.sql` uma única vez.
3. Se a migração de uma fase já foi aplicada, não a execute novamente. Os `ALTER TABLE ... ADD COLUMN` não são idempotentes.

As duas migrações são aditivas e não contêm exclusão de registros ou tabelas. Faça backup antes de cada aplicação e valide o schema e a compatibilidade na versão específica do MySQL/MariaDB. Nenhuma migração de produção deve ser executada a partir deste repositório sem aprovação operacional.

## Testes locais

Com PHP e extensões de teste instaladas:

```powershell
Get-ChildItem app,public_html,tests -Recurse -Filter *.php -File | ForEach-Object {
    php -l $_.FullName
    if ($LASTEXITCODE -ne 0) { throw "PHP lint failed: $($_.FullName)" }
}
php tests\auth_validation_test.php
php tests\professional_management_test.php
php tests\url_test.php
node --check public_html\assets\js\app.js
git diff --check
```

Os testes que dependem de banco real, SMTP, uploads via HTTP autenticado e configuração do servidor web precisam ser executados em ambiente de integração/homologação.
