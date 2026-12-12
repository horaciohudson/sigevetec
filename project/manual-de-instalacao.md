# SIGEVETEC — Manual de instalação, ambientes e operação segura

**Projeto:** SIGEVETEC\
**Stack:** Laravel 13, PHP 8.5, MySQL, Vue 3, Inertia, TypeScript e Vite+.\
**Escopo:** desenvolvimento local, Docker local, homologação, produção, backup, rollback e diagnóstico.

> Este manual é documentação. Nenhum comando deve ser executado sem confirmar o ambiente, o banco, a release, os backups, as pré-condições e a autorização operacional correspondente.

## 1. Apresentação e escopo

Este manual organiza uma instalação nova por ambiente. Não substitui o `PADRAO-INSTALACAO-DOCKER.md`, procedimentos autorizados de deploy/rollback, registros específicos de instalação ou autorização para alterar banco, containers, arquivos públicos e produção.

Ambientes contemplados:

- **Desenvolvimento local tradicional:** PHP, Composer, Node/npm e banco fora de containers.
- **Desenvolvimento local com Docker:** `compose.yaml`, portas loopback e volumes locais.
- **Homologação:** configuração, credenciais, banco e volumes próprios.
- **Produção:** proxy externo, TLS, persistência, release identificada e operações autorizadas.

Não reutilize `.env`, `APP_KEY`, banco, volumes, certificados, credenciais ou configurações entre ambientes.

## 2. Arquitetura e requisitos

| Componente | Declaração/evidência |
|---|---|
| PHP | `^8.3` no Composer; Dockerfile usa PHP 8.5 FPM |
| Laravel | `^13.17`; lockfile identifica `v13.42.0` |
| Composer | 2.x |
| MySQL | `mysql:8.4` no Compose |
| Node.js | Dockerfile usa Node 24 |
| npm | 11.x foi usado em auditorias anteriores |
| Vue | `^3.5.13` |
| Inertia | Vue `^3.0.0`; Laravel `v3.7.0` no lockfile |
| TypeScript | `^5.2.2` |
| Vite+ | `vite-plus` `1.5.1` |

O Compose define `app`, `nginx` e `mysql`, além de `worker` e `scheduler` opcionais no profile `processing`. O padrão arquitetural Docker detalha rede, volumes, proxy e healthchecks. Não se afirma versão de ambiente remoto sem evidência local.

## 3. Desenvolvimento local tradicional, sem Docker

Esta seção não utiliza comandos Docker.

### 3.1 Preparação

Instale PHP compatível, extensões utilizadas pela aplicação e as dependências do projeto. A classificação abaixo evita tratar toda extensão presente na imagem Docker como obrigatória para qualquer modo de execução:

- **Exigida pelo runtime/dependências:** extensões efetivamente requeridas pelo Composer e pelo framework instalado; confirmar no ambiente antes de concluir a instalação.
- **Utilizada pela aplicação/configuração:** `pdo_mysql` para MySQL, `pdo_sqlite` quando o ambiente local usa SQLite, `mbstring`, `fileinfo`, `gd`, `curl`, `intl`, `openssl`, `zip`, `dom`, `xml` e `json`, conforme os recursos utilizados.
- **Condicional ou não confirmada como obrigatória:** `redis`, quando filas/cache forem configurados para Redis, e outras extensões presentes somente por conveniência da imagem Docker.

O `Dockerfile` instala `bcmath`, `gd`, `intl`, `pcntl`, `pdo_mysql` e `zip`, além das bibliotecas de sistema necessárias. Essa é evidência da imagem Docker, não prova de que todas sejam obrigatórias para a instalação tradicional. Não altere dependências para resolver uma ausência sem uma análise própria.

O processo web deve escrever somente em `storage/`, `bootstrap/cache/` e `storage/app/public/`. Não conceda permissão ampla ao projeto.

### 3.2 Dependências e build

```bash
composer install --no-interaction --prefer-dist --optimize-autoloader
npm ci
npm run build
```

Use `npm install` apenas quando não houver lockfile aplicável ou uma OS autorizar a regeneração. Dependências sem desenvolvimento podem usar `composer install --no-dev`, depois de confirmar o ambiente.

### 3.3 Configuração local

```bash
cp .env.example .env
php artisan key:generate
```

No Windows:

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

Use valores próprios do ambiente local. Nunca versione `.env`, `APP_KEY`, senhas ou tokens.

### 3.4 Banco tradicional local

Neste modo, `DB_HOST` e `DB_PORT` apontam diretamente para o banco acessível pelo ambiente local, por exemplo `127.0.0.1:3306`. O valor efetivo depende da instalação local e não deve ser copiado do Docker.

Antes de alterar o banco, confirme que ele é local ou descartável, verifique host/porta, confirme a versão do código e mantenha recuperação disponível.

```bash
php artisan migrate:status
```

Em instalação nova local autorizada, sem tratar `--force` como requisito universal:

```bash
php artisan migrate
```

Esse comando altera o banco e não é uma consulta neutra.

## 4. Desenvolvimento local com Docker

Segue `compose.yaml` e `PADRAO-INSTALACAO-DOCKER.md`.

- `app`: PHP-FPM/Laravel, sem publicar 9000 no host.
- `nginx`: HTTP interno e encaminhamento ao app.
- `mysql`: persistência na rede interna `sigevetec_internal`.
- `worker` e `scheduler`: opcionais no profile `processing`.
- Volumes: `sigevetec_mysql_data` e `sigevetec_storage_public`.
- Serviços principais: `restart: unless-stopped`.

Portas locais confirmadas:

- Nginx: `127.0.0.1:8080` para a porta 80 do container;
- MySQL: `127.0.0.1:3307` para a porta 3306 do container.

Esses mapeamentos não representam exposição pública nem são obrigatórios em produção.

Healthchecks:

- app: `php artisan about --only=Application`;
- Nginx: `/nginx-health`;
- MySQL: `mysqladmin ping` com a senha fornecida pelo ambiente.

Variáveis Docker incluem `APP_ENV=production`, `APP_DEBUG=false`, `DB_CONNECTION=mysql`, `DB_HOST=mysql` e `DB_PORT=3306`; segredos devem vir de `.env.docker` fora do Git.

Comandos abaixo têm impactos diferentes e não foram executados nesta OS:

```bash
docker compose --env-file .env.docker -f compose.yaml config -q
docker compose --env-file .env.docker -f compose.yaml build --no-cache app nginx
docker compose --env-file .env.docker -f compose.yaml up -d
docker compose --env-file .env.docker -f compose.yaml ps
```

`config -q` valida a configuração; `build` constrói imagens; `up` pode criar/alterar containers, redes e volumes; `ps` consulta. Não use `down -v` como rotina.

## 5. Configuração por ambiente

Use placeholders e configuração própria por ambiente:

```dotenv
APP_NAME=Sigevetec
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://127.0.0.1:8080
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sigevetec
DB_USERNAME=usuario_do_banco
DB_PASSWORD=senha_do_banco
SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=public
```

No Compose, o host interno do app é `mysql`; o mapeamento loopback do MySQL é específico do Docker local. SMTP, `TRUSTED_PROXIES`, filesystem, cookies e serviços auxiliares devem ser configurados conforme cada topologia. Não inserir valores reais neste manual.

## 6. Banco, seeders e instalação inicial

Migrations normais exigem ambiente, banco, release, backup e autorização confirmados:

```bash
php artisan migrate:status
php artisan migrate --force
```

O projeto possui seeders de papéis/permissões, serviços, projetos, mensagens e `DatabaseSeeder`. `DatabaseSeeder` pode criar `test@example.com` e dados de exemplo. Separe desenvolvimento, demonstração e dados reais; não execute seeders demonstrativos em clientes reais sem autorização.

Administrador:

```bash
php artisan app:create-admin
```

Use somente após migrations e permissões autorizadas. A senha nunca deve aparecer em logs, shell history, Git ou documentação.

Conteúdo Demo da Home:

```bash
php artisan home:install-demo
```

Use somente em desenvolvimento ou ambiente autorizado; revise o conteúdo antes da publicação.

### 6.1 Migrations por ambiente

#### Desenvolvimento local

1. Confirme que o banco é local ou descartável.
2. Confirme a versão do código e o estado das migrations.
3. Execute `php artisan migrate:status` como consulta.
4. Execute `php artisan migrate` somente após confirmar o destino.

#### Docker local

1. Confirme que a aplicação usa `DB_HOST=mysql` e `DB_PORT=3306` dentro da rede Docker.
2. Confirme que o banco pertence ao ambiente local Docker.
3. Consulte o estado antes de aplicar migrations.
4. A alteração de schema continua sendo uma operação autorizada, mesmo dentro de container.

#### Homologação e produção

1. Identifique a release por commit/tag.
2. Confirme o banco e o ambiente-alvo.
3. Confirme backup válido e verificável do banco e dos arquivos persistentes quando aplicável.
4. Obtenha autorização operacional específica.
5. Trate migration como alteração de schema e potencialmente de dados.
6. Registre o resultado e a compatibilidade entre release e schema.

Em homologação ou produção, `php artisan migrate --force` pode ser exigido pelo modo não interativo, mas não é uma etapa automática universal. Sua utilização depende das pré-condições acima.

### 6.2 Operações destrutivas — somente ambiente descartável ou recuperação autorizada

Os comandos abaixo não pertencem à instalação normal, publicação ou diagnóstico rotineiro:

```bash
php artisan migrate:fresh
php artisan migrate:refresh
php artisan db:wipe
```

Podem destruir ou substituir estruturas e dados. Só considerar em ambiente descartável ou recuperação autorizada, com confirmação de não-produção, backup válido e verificável, release/banco confirmados, autorização explícita, impacto registrado e plano de recuperação. Nunca usar como solução padrão para migrations.

### `composer setup`

Conforme `composer.json`, `composer setup` pode instalar dependências, criar `.env`, gerar chave, executar `php artisan migrate --force`, instalar frontend e gerar build. Não é comando neutro ou universal; não o use cegamente em produção, homologação ou banco existente. Esta OS não altera `composer.json` nem executa o script.

## 7. Storage, painel e conteúdo

O disk público usa `storage/app/public` e `/storage`.

### 7.1 Instalação tradicional

No modo tradicional, verifique primeiro se `public/storage` já existe e aponta para `storage/app/public`. Execute `storage:link` somente se o link estiver ausente ou precisar ser recriado em um ambiente autorizado:

```bash
php artisan storage:link
```

Confirme `public/storage`, leitura pelo processo web, upload autorizado e remoção efetiva de arquivos. Não execute o comando redundantemente.

### 7.2 Docker

No Docker atual, o `Dockerfile` cria o link simbólico durante a construção da imagem e o Compose persiste `storage/app/public` no volume `sigevetec_storage_public`. Portanto, não recomende executar `storage:link` novamente sem verificar a existência e o estado do link. A observação histórica de `public/storage` ausente ocorreu em auditoria local anterior e não é condição permanente.

Configure, com conteúdo revisado: identidade empresarial, logo, favicon, cores, contatos, redes sociais, SEO, seções `home`, `about` e `contact`, serviços, produtos, módulos e projetos. Não crie registros fictícios em clientes reais.

## 8. SMTP e notificações

Configure SMTP somente no ambiente autorizado, com credenciais próprias. O fluxo envolve `DynamicMailService`, `ContactMessageService` e a área administrativa de e-mail.

Validações conceituais: conexão, teste autorizado, verificação de e-mail, formulário público, recebimento no painel, resposta administrativa e atualização do status. Esta OS não envia e-mails nem testa SMTP.

## 9. Homologação

Homologação deve ter configuração, credenciais, banco, volumes, release, proxy/TLS e validações próprios. Não compartilhe banco, volumes, `.env`, `APP_KEY`, certificados ou credenciais com produção. Não invente domínios ou endereços.

## 10. Produção e publicação

Produção exige commit/tag identificada, imagens por release/digest, ambiente seguro, proxy externo, TLS, persistência, migrations autorizadas, healthchecks e validação funcional de home, login, painel, uploads, assets, SMTP e logs.

`PADRAO-INSTALACAO-DOCKER.md` é a referência arquitetural Docker. Esta seção não autoriza deploy nem fornece publicação automática.

## 11. Backup, restauração e rollback

### 11.1 Backup do banco

O backup do banco deve ser separado do backup de arquivos. Antes de migrations ou mudanças de release, confirme o banco, a release, o schema e o local protegido de armazenamento. Valide existência, tamanho, término sem erro, integridade e possibilidade de leitura do backup.

Exemplo conceitual, sem senha no histórico e somente mediante autorização:

```bash
mysqldump --single-transaction --routines --triggers \
  -h HOST -P PORT -u USER -p DATABASE > backup-YYYYMMDD-HHMM.sql
```

### 11.2 Backup dos arquivos persistentes

Preserve `storage/app/public`, incluindo uploads e demais arquivos persistentes confirmados pelo ambiente. Registre a release, data, tamanho e localização protegida do backup. Não invente caminhos, nomes de volume ou ferramentas; no Docker, confirme o volume efetivamente usado antes de qualquer cópia autorizada.

### 11.3 Backup completo para recuperação

Uma recuperação completa pode exigir a combinação de:

- backup do banco;
- backup dos arquivos persistentes;
- identificação da release/commit/tag;
- configuração segura do ambiente, armazenada separadamente;
- compatibilidade entre aplicação e schema.

Não registrar segredos junto dos backups e não afirmar que existe backup válido ou testado sem evidência.

### 11.4 Restauração conceitual

Restauração não é operação rotineira. Exige autorização, confirmação do destino, seleção explícita do backup, verificação de integridade, preservação do estado atual quando possível e validação posterior de schema, aplicação, uploads, login, assets e logs.

Rollback de código não reverte migrations automaticamente. A compatibilidade da release restaurada com o schema deve ser analisada antes da operação.

## 12. Manutenção e diagnóstico

Consultas devem ser separadas de operações modificadoras. Migrations alteram banco; seeders inserem dados; `storage:link` altera arquivos; caches alteram runtime; `docker compose build` constrói imagens; `up` altera recursos; mudanças de permissão e reinícios afetam o ambiente.

Não executar comandos deste manual nesta OS.

## 13. Segurança

- proteja `.env`, `.env.docker`, `APP_KEY`, SMTP e credenciais administrativas;
- mantenha segredos fora de Git, imagens, logs e documentação;
- use privilégios mínimos;
- não publique PHP-FPM nem banco;
- separe bancos, volumes e configurações;
- use releases/digests, não `latest` em produção;
- proteja backups;
- calcule `TRUSTED_PROXIES` conforme a topologia real.

## 14. Checklists

### Local tradicional

- [ ] PHP/extensões, Composer e Node/npm compatíveis.
- [ ] `.env` e banco locais confirmados.
- [ ] Migrations autorizadas.
- [ ] Build validado quando necessário.

### Docker local

- [ ] `.env.docker` fora do Git.
- [ ] Compose conferido.
- [ ] Portas loopback e volumes confirmados.
- [ ] Healthchecks, assets e storage verificados.

### Homologação

- [ ] Banco, volumes e credenciais próprios.
- [ ] Release identificada.
- [ ] Proxy/TLS definidos.
- [ ] Backup, recuperação e validação registrados.

### Produção

- [ ] Commit/tag e imagens/digest aprovados.
- [ ] Ambiente seguro e `APP_DEBUG=false`.
- [ ] Proxy/TLS, backup e migrations autorizados.
- [ ] Healthchecks, login, uploads, assets, SMTP e logs revisados.
- [ ] Rollback disponível e schema compatível.

Checklists são verificações; não autorizam execução automaticamente.

## 15. Pendências para outras OS

Ficam fora deste manual: alterar `composer setup`, criar instalador, automatizar checklist, alterar migrations/seeders, provisionar VPS, automatizar backups/monitoramento, migrar storage ou revisar novamente o padrão Docker. A atualização autorizada do `PADRAO-INSTALACAO-DOCKER.md` foi realizada na OS-068; novas alterações nele exigem OS própria.