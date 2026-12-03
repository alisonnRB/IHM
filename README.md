# IHM — Leia, Escreva, Interaja

Rede social de leitura e escrita: livros com capítulos, feed com enquetes, comentários, curtidas, seguidores e chat em tempo real.

| Serviço      | Tecnologia                                   | Porta local |
|--------------|----------------------------------------------|-------------|
| `frontend`   | React 18 + Vite, servido por nginx (CSP); porta de entrada que encaminha API, chat e login | 3000 |
| `backend`    | PHP 8.2 + Apache (API REST MVC) + Ratchet (WebSocket `/ws`) | 8080 |
| `keycloak`   | Keycloak 26: provedor OpenID Connect          | 8081        |
| `db`         | MySQL 8.4 (dados da aplicação)               | 127.0.0.1:3306 |
| `keycloak-db`| PostgreSQL 17 (dados do Keycloak)            | —           |

## Como rodar

```bash
cp .env.example .env        # preencha as senhas/segredos (openssl rand -hex 32)
docker compose up -d --build
```

- App: http://localhost:3000 (em outro aparelho da rede: `http://<IP-desta-máquina>:3000`, veja [abaixo](#acessar-de-outro-aparelho-celular-na-mesma-rede)). Entre com uma das [contas de demonstração](#dados-de-demonstração) ou crie a sua em **Cadastre-se**.
- Console do Keycloak: http://localhost:8081/admin (usuário `KEYCLOAK_ADMIN_USER`).

O primeiro `up` demora cerca de 1 minuto, enquanto o Keycloak inicializa e importa o realm. As tabelas do MySQL são criadas automaticamente pelas migrations na subida do backend.

Para desenvolvimento com hot reload (Vite e código PHP montado por volume):

```bash
docker compose -f docker-compose.yml -f docker-compose.dev.yml up --build
```

## Autenticação: OpenID Connect

O login usa **OpenID Connect** (camada de identidade sobre OAuth 2.0) e o Keycloak como provedor:

- **SPA (`ihm-web`)**
  - É um cliente público, sem segredo.
  - Usa o fluxo *Authorization Code + PKCE (S256)* com `oidc-client-ts`.
  - Os tokens ficam apenas no `sessionStorage` e são renovados pelo refresh token.
- **API (`ihm-api`)**
  - Atua como *resource server*: valida o access token de cada requisição (`Authorization: Bearer`).
  - Verifica a assinatura RS256 pelas chaves do JWKS, além de `iss`, `aud = ihm-api`, `azp = ihm-web` e a expiração.
  - No primeiro acesso cria o usuário local, ligado ao claim `sub`.
- **Chat:** o WebSocket valida o mesmo access token na abertura da conexão e reconecta antes de ele expirar.
- **Fica a cargo do Keycloak:**
  - cadastro, senha (política mínima de 8 caracteres) e troca de senha (`kc_action=UPDATE_PASSWORD`);
  - proteção contra força bruta: bloqueio temporário após 5 falhas;
  - login com Google (provedor federado);
  - logout único (SSO).
- **Exclusão de conta**
  - Exige login recente: o claim `auth_time` precisa ter no máximo 10 minutos. Caso contrário, o app pede a senha de novo (`max_age=0`).
  - Depois disso, a conta é apagada no Keycloak, por uma conta de serviço via `client_credentials`, e todos os dados locais são removidos.
  - Um access token emitido antes da exclusão não consegue recriar a conta.

### Login com Google

1. No Google Cloud Console, crie um *OAuth client ID* do tipo **Web application** com o redirect URI `http://localhost:3000/realms/ihm/broker/google/endpoint` (o Google não aceita IPs de rede local como redirect, então o login com Google funciona só por `localhost` ou por um domínio).
2. No `.env`, defina `GOOGLE_LOGIN_ENABLED=true`, `GOOGLE_CLIENT_ID` e `GOOGLE_CLIENT_SECRET`.

> O realm (`keycloak/realm-ihm.json`) só é importado quando ainda não existe. O serviço `keycloak-setup` (script `keycloak/setup.sh`) roda a cada `docker compose up` e aplica ao realm existente o tema de login e os endereços de retorno. Outras mudanças depois da primeira subida: use o console do Keycloak, ou recrie o volume com `docker compose down -v` (isso apaga **todos** os dados).

### Acessar de outro aparelho (celular na mesma rede)

O servidor do frontend é a porta de entrada única: ele entrega o app e encaminha `/api`, `/uploads`, `/ws` (chat) e `/realms` (login do Keycloak) para os serviços internos. Por isso basta abrir `http://<IP-desta-máquina>:3000` no celular (descubra o IP com `hostname -I` no Linux ou `ipconfig` no Windows) — não há URL para configurar. Se não abrir, libere a porta 3000 no firewall (ex.: `sudo ufw allow 3000/tcp`).

Fora de HTTPS o navegador do celular não oferece `crypto.subtle`; o app inclui uma implementação de SHA-256 só para o PKCE do login (`src/auth/cryptoFallback.js`). HTTP é aceitável apenas na rede local: o realm exige HTTPS para acessos de IPs públicos.

### Produção

- Sirva tudo por **HTTPS**, com um proxy TLS na frente do serviço `frontend` (ele já encaminha API, chat e login e envia `X-Forwarded-*` ao Keycloak);
  - `WEB_PUBLIC_URL=https://seu.dominio`;
  - para fixar o domínio: `KC_HOSTNAME=https://seu.dominio` no Keycloak e `OIDC_TRUSTED_ISSUERS=https://seu.dominio/realms/ihm` no backend.
- Para recuperar senha e verificar e-mail, configure SMTP no realm e ative `KEYCLOAK_RESET_PASSWORD_ENABLED` / `KEYCLOAK_VERIFY_EMAIL`.

## Backend (MVC + Services)

```
backend-IHM/
├── public/index.php          front controller (único arquivo PHP exposto)
├── routes/api.php            tabela de rotas REST
├── src/
│   ├── Core/                 Application, Router, Container (DI por autowiring), Request,
│   │                         JsonResponse (view), Controller, Repository, Database, HttpException
│   ├── Controllers/          recebem a Request, chamam Services e devolvem JsonResponse
│   ├── Services/             regras de negócio (Book, Chapter, Post, Poll, Chat, Account, Identity…)
│   ├── Repositories/         todo o SQL (PDO, prepared statements)
│   ├── Auth/                 OidcTokenVerifier (JWKS), KeycloakAdmin, OidcConfig
│   ├── Database/             Migration, Migrator e DemoSeeder
│   ├── Chat/ChatServer.php   WebSocket (usa os mesmos Services)
│   └── Storage/              imagens enviadas e capítulos em disco (fora do docroot)
├── database/migrations/      esquema versionado em código
├── database/seeders/         dados de demonstração (demo-data.php + imagens)
└── bin/                      migrate.php, seed.php, chat-server.php
```

- Todas as respostas seguem o formato `{ "ok": bool, "informacoes": ... }`.
- Os códigos HTTP indicam o tipo de erro:
  - `401` sem token ou token inválido;
  - `403` sem permissão;
  - `404` não encontrado;
  - `409` conflito, por exemplo um voto repetido;
  - `422` erro de validação, com a mensagem exibida no formulário;
  - `429` excesso de tentativas.

### Migrations

O esquema do banco não vem mais de um arquivo `.sql`. Cada alteração é um arquivo em `backend-IHM/database/migrations/` que retorna uma `Migration` com os métodos `up()` e `down()`. Elas rodam automaticamente no boot do container; para desativar, use `RUN_MIGRATIONS=false`.

```bash
docker compose exec backend php bin/migrate.php status
docker compose exec backend php bin/migrate.php             # aplica as pendentes
docker compose exec backend php bin/migrate.php rollback --step=1
```

Para criar uma migration, adicione um arquivo novo com prefixo de data maior que o último (ex.: `2025_02_10_000001_add_coluna_x.php`). Nunca edite uma migration que já foi aplicada.

### Dados de demonstração

Com `SEED_DEMO_DATA=true` (padrão do `.env.example`), a primeira subida popula a rede com dados **fictícios**:

- 12 leitores e escritores, com foto e gêneros favoritos;
- 13 livros com capa, sinopse e capítulos (um deles é um rascunho privado);
- publicações com enquetes e votos, comentários com respostas, curtidas, favoritos, seguidores e conversas no chat;
- datas espalhadas pelos últimos dias, para o feed parecer vivo.

Todas as contas usam a senha **`ihmdemo123`**. Entre com o usuário (ou com o e-mail `usuario@demo.ihm`):

| Usuário | Nome | Perfil |
|---|---|---|
| `marina` | Marina Duarte | autora de fantasia, a conta com mais atividade |
| `camila` | Camila Rocha | leitora que segue quase todo mundo |
| `rafael` | Rafael Teixeira | poesia |
| `lucas` | Lucas Almeida | suspense e mistério |
| `beatriz` | Beatriz Nogueira | romance e drama |
| `joao` | João Pedro Lima | ficção científica |
| `thiago` | Thiago Martins | terror |
| `ana` | Ana Clara Souza | crônicas |
| `gabriel` | Gabriel Costa | infantojuvenil |
| `helena` | Helena Prado | ensaios |
| `isabela` | Isabela Freitas | leitora de poesia |
| `pedro` | Pedro Henrique Alves | humor |

O seeder só roda se ainda não houver contas `@demo.ihm`. Para rodar manualmente:

```bash
docker compose exec -u www-data backend php bin/seed.php
```

Os dados ficam em `backend-IHM/database/seeders/demo-data.php` e as imagens em `database/seeders/assets/`. Em produção, use `SEED_DEMO_DATA=false`.

### Rotas da API

Todas as rotas exigem `Authorization: Bearer <access token>`, exceto as marcadas como públicas.

| Método | Rota | Descrição |
|---|---|---|
| GET | `/api/health`, `/api/genres` | Públicas |
| POST | `/api/books/search` | Busca de livros (pública) |
| GET | `/api/session` | Valida a sessão |
| GET | `/api/users/{id\|me}` | Perfil |
| POST | `/api/users/me/profile` | Nome e foto (multipart) |
| PUT | `/api/users/me/genres` | Gêneros favoritos |
| DELETE | `/api/users/me` | Exclui a conta (exige login recente) |
| GET | `/api/users/search` | Busca de pessoas |
| GET | `/api/users/{id\|me}/books`, `/posts` | Livros e publicações de um usuário |
| GET/POST | `/api/users/{id}/follow` | Consultar ou alternar seguir |
| GET | `/api/users/me/favorites`, `/api/friends` | Favoritos e amigos |
| POST | `/api/books` | Cria livro (multipart) |
| GET/POST/DELETE | `/api/books/{id}` | Ler, atualizar (multipart) e excluir |
| POST | `/api/books/{id}/view`, `/report` | Visualização e denúncia |
| GET/POST | `/api/books/{id}/favorite` | Consultar ou alternar favorito |
| GET/PUT/DELETE | `/api/books/{id}/chapters/{cap}` | Capítulo (cap 0 = sinopse) |
| POST | `/api/books/{id}/chapters/{cap}/publish` | Publicar ou despublicar |
| GET/POST | `/api/likes`, `/api/comments` | Curtidas e comentários |
| POST | `/api/posts` | Publicar |
| DELETE | `/api/posts/{id}` | Excluir publicação |
| GET | `/api/feed/following`, `/api/feed/all` | Feeds |
| GET/POST | `/api/polls/{id}/vote` | Consultar voto ou votar |
| GET | `/api/polls/{id}/results` | Resultado da enquete |
| GET | `/api/chats/unread`, `/api/chats/{id}/unread`, `/api/chats/{id}/messages` | Chat |
| GET | `/api/notifications` | Notificações |
| POST | `/api/notifications/seen` | Marcar como vistas |

WebSocket: `ws://localhost:3000/ws?token=<access token>&for=<id do amigo>`. O cliente envia `{ "message", "for" }` e recebe `{ "message", "for", "by", "code" }`. Só amigos (que se seguem mutuamente) podem conversar.

## Variáveis de ambiente

Veja [.env.example](.env.example). Nenhum segredo fica no código. O arquivo `.env` não é versionado.
