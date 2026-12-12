# Padrão de Instalação Docker — SIGEVETEC

**Status:** padrão reutilizável; documentação somente
**Data de referência:** 5 de dezembro de 2026

## 1. Princípios

- A origem da aplicação é um commit ou tag identificado.
- Imagens são imutáveis e identificadas por tag de release e, quando possível, digest.
- Arquivos `.env` reais ficam fora do Git, das imagens e dos documentos.
- O código não deve ser mantido em volume persistente que cubra `/var/www/html`.
- Somente uploads e dados de banco são persistentes.
- O proxy central é o único componente exposto publicamente nas portas 80/443.
- PHP-FPM não é publicado no host.
- O banco não é exposto publicamente.
- Migrations, seeders, criação de administrador e envio de e-mail são etapas explícitas.
- Cada instalação possui registro próprio; não reutilizar IPs, redes, certificados ou volumes de outra instalação.
- Os mapeamentos de portas e a integração com o proxy externo são específicos de cada instalação.
- Healthchecks indicam a condição do serviço conforme o teste configurado; não substituem testes funcionais.

## 2. Arquitetura padrão

```text
Internet
  |
  v
Nginx/Proxy central + TLS :80/:443
  | integração de rede definida pela instalação
  v
Nginx da aplicação :80
  | rede interna
  +--> PHP-FPM/Laravel :9000
  +--> MySQL :3306
  +--> volume de uploads
```

### Serviços do Compose

- `app`: executa PHP-FPM e processa a aplicação Laravel. O serviço não publica a porta 9000 no host.
- `nginx`: serve os arquivos públicos, responde HTTP internamente e encaminha requisições PHP ao `app`.
- `mysql`: fornece a persistência do banco na rede interna.
- `worker`: processa filas quando habilitado.
- `scheduler`: executa tarefas agendadas quando habilitado.

`worker` e `scheduler` são opcionais e pertencem ao profile `processing`; não devem ser considerados ativos em todas as instalações.

Outros componentes opcionais:

- Certbot: conforme a estratégia de certificados do servidor.

### Proxy externo e TLS

O Nginx da aplicação não é, por si só, o terminador público de TLS. Em uma instalação com proxy externo, o proxy controla a exposição pública nas portas 80/443 e pode terminar HTTPS/TLS antes de encaminhar a requisição ao Nginx interno.

A rede, o upstream, os endereços, os certificados e o mecanismo de renovação dependem da topologia da instalação e não são definidos por este padrão. O `TRUSTED_PROXIES` deve corresponder à topologia efetivamente implantada.

## 3. Configuração Laravel

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://dominio-real
APP_KEY=<valor fornecido por mecanismo seguro>
TRUSTED_PROXIES=<IP-ou-sub-rede-do-proxy-desta-instalacao>
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
SESSION_SECURE_COOKIE=true
FILESYSTEM_DISK=public
```

`TRUSTED_PROXIES` deve ser calculado pela topologia real. Nunca copiar IP de instalação anterior.

## 4. Portas e exposição

Na configuração local atualmente confirmada no `compose.yaml`:

- Nginx: `127.0.0.1:8080` para a porta 80 do container;
- MySQL: `127.0.0.1:3307` para a porta 3306 do container.

Esses mapeamentos vinculados ao loopback não significam exposição pública. Em produção, as portas e a exposição dependem da configuração do proxy externo e da topologia da instalação. Não tratar os valores locais como obrigatórios para todas as instalações.

## 5. Ambiente local e produção

### Ambiente local

- Docker Desktop ou ambiente Docker equivalente;
- portas vinculadas ao loopback;
- validação local sem exposição pública;
- configurações e volumes locais separados de qualquer instalação de produção.

### Ambiente de produção

- aplicação atrás de proxy externo;
- exposição pública controlada pela topologia da instalação;
- terminação e renovação TLS conforme o mecanismo definido para essa instalação;
- volumes persistentes somente para dados do banco e arquivos públicos;
- segredos fornecidos por configuração segura;
- `worker` e `scheduler` habilitados somente quando necessários.

Este documento não define valores de `.env`, credenciais, certificados, endereços privados ou comandos específicos de uma VPS.

## 6. Healthchecks

Na configuração atualmente confirmada no `compose.yaml`:

- aplicação (`app`): `php artisan about --only=Application`;
- Nginx (`nginx`): endpoint interno `/nginx-health`;
- MySQL (`mysql`): teste `mysqladmin ping` usando a senha fornecida pelo ambiente.

Os healthchecks são indicadores operacionais do serviço conforme seus testes configurados. Eles não substituem validações funcionais de login, uploads, filas, SMTP, assets ou fluxos de negócio.

## 7. Validação local

```powershell
docker compose --env-file .env.docker -f compose.yaml config -q
docker compose --env-file .env.docker -f compose.yaml build --no-cache app nginx
docker compose --env-file .env.docker -f compose.yaml up -d
docker compose --env-file .env.docker -f compose.yaml ps
```

`config -q` valida a configuração resolvida. `build` constrói imagens. `up` pode criar ou alterar containers, redes, volumes e outros recursos locais; por isso, os comandos exigem autorização operacional mesmo em validação local.

Critérios:

- `app`, `nginx` e `mysql` saudáveis;
- home HTTP 200;
- `/nginx-health` HTTP 200;
- CSS e JavaScript retornam HTTP 200;
- MySQL resolve pelo nome do serviço;
- SMTP somente é testado se configurado e autorizado;
- nenhum segredo aparece na saída.

## 8. Persistência e segurança

Persistir somente o volume do MySQL, `storage/app/public` e backups externos.

Não persistir como volume de código `/var/www/html`, `vendor`, `public/build` ou `bootstrap/cache` entre releases.

- Não usar `latest` como referência de produção.
- Não versionar `.env` real.
- Não incluir `APP_KEY`, senhas ou tokens na imagem.
- Validar `known_hosts` antes de SSH automatizado.
- Usar usuário de deploy com privilégios mínimos.
- Não publicar portas internas publicamente.

Este padrão não é um procedimento de deploy. Migrations, seeders, criação de administrador, envio de e-mail, atualização de imagens, alteração de certificados e mudanças de proxy exigem procedimento e autorização próprios.
