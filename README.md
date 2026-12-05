<div align="center">

# 📚 IHM — Leia, Escreva, Interaja

**Rede social para quem escreve e lê histórias: publique livros capítulo a capítulo, interaja com leitores no feed e converse em tempo real.**

![React](https://img.shields.io/badge/React_18-20232A?style=flat-square&logo=react&logoColor=61DAFB)
![Vite](https://img.shields.io/badge/Vite-646CFF?style=flat-square&logo=vite&logoColor=white)
![PHP](https://img.shields.io/badge/PHP_8.2-777BB4?style=flat-square&logo=php&logoColor=white)
![WebSocket](https://img.shields.io/badge/WebSocket_(Ratchet)-010101?style=flat-square&logo=socketdotio&logoColor=white)
![Keycloak](https://img.shields.io/badge/Keycloak_26-4D4D4D?style=flat-square&logo=keycloak&logoColor=white)
![OpenID](https://img.shields.io/badge/OpenID_Connect_+_PKCE-F78C40?style=flat-square&logo=openid&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL_8.4-4479A1?style=flat-square&logo=mysql&logoColor=white)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL_17-4169E1?style=flat-square&logo=postgresql&logoColor=white)
![Docker](https://img.shields.io/badge/Docker_Compose-2496ED?style=flat-square&logo=docker&logoColor=white)

</div>

---

## 🎯 Propósito

Muitos escritores iniciantes publicam suas histórias em capítulos, mas espalham o trabalho entre blogs, documentos compartilhados e redes sociais que não foram feitas para leitura longa. O **IHM** junta tudo num só lugar: o autor escreve num editor de texto rico, publica capítulo a capítulo e acompanha a reação dos leitores; o leitor descobre livros por gênero, favorita, comenta, segue autores e conversa com eles.

O projeto cobre o ciclo completo de uma aplicação real: interface, API, tempo real, autenticação federada, banco de dados versionado e infraestrutura reproduzível com um único comando.

## 💡 Destaques técnicos

- **Autenticação moderna com OpenID Connect**: login via **Keycloak** com *Authorization Code + PKCE (S256)*; a API atua como *resource server* e valida cada token (assinatura RS256 via JWKS, `iss`, `aud`, `azp` e expiração). Inclui **login com Google**, logout único (SSO) e exclusão de conta que exige login recente (`auth_time`).
- **Back-end PHP sem framework, com arquitetura própria**: front controller, roteador, **contêiner de injeção de dependências por autowiring**, camadas Controller → Service → Repository e todo o SQL com *prepared statements*.
- **Chat em tempo real** com WebSocket (Ratchet), que reutiliza os mesmos Services da API, valida o token na conexão e reconecta antes de ele expirar.
- **Migrations versionadas em código** com `up()`/`down()`, status e rollback, aplicadas automaticamente na subida do container.
- **Seeder de demonstração** que popula a rede com 12 usuários, 13 livros, enquetes, comentários, curtidas e conversas, para o app já abrir "vivo".
- **Segurança**: CSP no nginx, sanitização do conteúdo dos capítulos com DOMPurify, verificação de origem no WebSocket, uploads guardados fora do docroot e bloqueio contra força bruta no Keycloak.
- **Gateway único**: o nginx do front-end entrega o app e encaminha API, uploads, WebSocket e login, então o app funciona no celular da mesma rede sem configurar nada.
- **Interface em três idiomas** (português, inglês e espanhol), tema claro/escuro e **scroll infinito** nas listas.
- **Ambiente completo com Docker Compose**: cinco serviços (front-end, back-end, Keycloak, MySQL e PostgreSQL) sobem com um comando, com sobreposição para desenvolvimento com hot reload.

## Sumário

- [Funcionalidades](#funcionalidades)
- [Arquitetura](#arquitetura)
- [Como rodar](#como-rodar)
- [Credenciais de teste](#credenciais-de-teste)
- [Acessar de outro aparelho](#acessar-de-outro-aparelho-celular-na-mesma-rede)
- [Estrutura do projeto](#estrutura-do-projeto)
- [Frontend](#frontend)
- [Backend](#backend-mvc--services)
- [Autenticação](#autenticação-openid-connect)
- [Banco de dados e migrations](#banco-de-dados-e-migrations)
- [Dados de demonstração](#dados-de-demonstração)
- [Rotas da API](#rotas-da-api)
- [Variáveis de ambiente](#variáveis-de-ambiente)
- [Problemas comuns](#problemas-comuns)
- [Produção](#produção)
- [Contribuição](#contribuição)
- [Autor](#autor)

## Funcionalidades

- **Livros:** criar com capa, gêneros e classificação indicativa; escrever capítulos em editor de texto rico; publicar capítulo a capítulo; ler, favoritar, curtir, comentar e denunciar.
- **Feed:** publicações com referência a livros e enquetes; abas "Para você" e "Seguindo".
- **Pessoas:** busca, perfil com foto e gêneros favoritos, seguir.
- **Chat:** mensagens em tempo real entre pessoas que se seguem mutuamente.
- **Notificações:** seguidores, curtidas, comentários e novidades dos favoritos, com "seguir de volta".
- **Ajustes:** tema claro ou escuro, idioma (português, inglês, espanhol), sons, senha, sair e excluir conta.

## Arquitetura

| Serviço      | Tecnologia                                   | Porta local |
|--------------|----------------------------------------------|-------------|
| `frontend`   | React 18 + Vite, servido por nginx (CSP); porta de entrada que encaminha API, chat e login | 3000 |
| `backend`    | PHP 8.2 + Apache (API REST MVC) + Ratchet (WebSocket `/ws`) | 8080 |
| `keycloak`   | Keycloak 26: provedor OpenID Connect          | 8081        |
| `db`         | MySQL 8.4 (dados da aplicação)               | 127.0.0.1:3306 |
| `keycloak-db`| PostgreSQL 17 (dados do Keycloak)            | —           |

Há ainda o `keycloak-setup`, um serviço que roda uma vez a cada subida, ajusta o realm e termina.

```
navegador ──► frontend (nginx :3000)
                ├── /               app React
                ├── /api, /uploads ─► backend (Apache) ──► db (MySQL)
                ├── /ws            ─► backend (chat WebSocket)
                └── /realms        ─► keycloak ──► keycloak-db (PostgreSQL)
```

## Como rodar

**Requisitos:** Docker com o plugin Compose (o modo de desenvolvimento usa `!reset`, que exige Compose 2.24 ou mais novo) e as portas 3000, 8080, 8081 e 3306 livres.

```bash
git clone https://github.com/alisonnRB/IHM.git
cd IHM
cp .env.example .env        # os valores de exemplo funcionam em desenvolvimento local
docker compose up -d --build
```

Abra http://localhost:3000 e entre com uma das [contas de teste](#credenciais-de-teste). O primeiro `up` demora mais, porque as imagens são construídas, o Keycloak importa o realm e os dados de demonstração são criados em segundo plano.

Para acompanhar a subida:

```bash
docker compose ps
docker compose logs -f backend      # os dados de demonstração terminam com "[seed] Pronto!"
```

| Comando | O que faz |
|---|---|
| `docker compose up -d --build` | Sobe ou atualiza tudo (use depois de um `git pull`) |
| `docker compose stop` | Para os containers e mantém os dados |
| `docker compose down` | Remove os containers e mantém os dados |
| `docker compose down -v` | Remove também os volumes: **apaga todos os dados** |

### Desenvolvimento com hot reload

```bash
docker compose -f docker-compose.yml -f docker-compose.dev.yml up --build
```

O frontend passa a ser servido pelo Vite e o código PHP é montado por volume.

Para rodar só o Vite fora do Docker (Node 22), com os outros serviços no ar:

```bash
docker compose up -d backend keycloak-setup
cd frontend-IHM
npm ci
npm run dev                 # http://localhost:3000
```

O Vite encaminha `/api`, `/uploads` e `/ws` para `localhost:8080` e `/realms` para `localhost:8081` (mude com `API_PROXY_TARGET` e `KEYCLOAK_PROXY_TARGET`). Se o container `frontend` estiver rodando, pare-o antes (`docker compose stop frontend`), pois ele usa a mesma porta.

## Credenciais de teste

> Valem **somente para desenvolvimento local**. São os valores de exemplo versionados no repositório. Se você alterou o `.env`, valem os seus. Nunca use esses valores em produção.

### Usuários do aplicativo

Criados quando `SEED_DEMO_DATA=true`. Todas as contas usam a senha **`ihmdemo123`**. Entre com o usuário (ou com o e-mail `usuario@demo.ihm`):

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

Para testar o chat, entre com `marina` em uma janela e `camila` em uma janela anônima: as duas se seguem.

### Serviços

| Onde | Endereço | Usuário | Senha |
|---|---|---|---|
| Console do Keycloak | http://localhost:8081/admin | `admin` | `admin-dev` |
| MySQL | `127.0.0.1:3306`, banco `ihm` | `ihm` | `ihm-senha-dev` |
| MySQL (root) | `127.0.0.1:3306` | `root` | `ihm-root-dev` |

## Acessar de outro aparelho (celular na mesma rede)

O servidor do frontend é a porta de entrada única: ele entrega o app e encaminha `/api`, `/uploads`, `/ws` (chat) e `/realms` (login do Keycloak) para os serviços internos. Por isso basta abrir `http://<IP-desta-máquina>:3000` no celular (descubra o IP com `hostname -I` no Linux ou `ipconfig` no Windows) — não há URL para configurar. Se não abrir, libere a porta 3000 no firewall (ex.: `sudo ufw allow 3000/tcp`).

Fora de HTTPS o navegador do celular não oferece `crypto.subtle`; o app inclui uma implementação de SHA-256 só para o PKCE do login (`src/auth/cryptoFallback.js`). HTTP é aceitável apenas na rede local: o realm exige HTTPS para acessos de IPs públicos.

## Estrutura do projeto

```
IHM/
├── backend-IHM/            API REST + chat (PHP 8.2)
├── frontend-IHM/           SPA React (Vite)
├── keycloak/
│   ├── realm-ihm.json      realm, clientes e políticas de senha
│   ├── setup.sh            ajustes aplicados a cada subida
│   └── themes/ihm/         tela de login e cadastro
├── docker-compose.yml      ambiente completo
├── docker-compose.dev.yml  sobreposição para desenvolvimento
└── .env.example            modelo do .env
```

## Frontend

React 18, React Router, `oidc-client-ts`, Jodit (editor), DOMPurify e lucide-react.

```
frontend-IHM/
├── src/
│   ├── App.jsx            rotas principais e temas
│   ├── config.js          URLs da API, do chat e do login
│   ├── auth/              fluxo OpenID Connect
│   ├── backend/
│   │   ├── http.js        cliente HTTP (envia o token)
│   │   ├── session.js     preferências locais
│   │   └── controler/     um arquivo api_*.js por chamada à API
│   ├── paginas/           telas inteiras (home, login, callback, ler, escrever, edição, novo livro, publicação)
│   ├── components/
│   │   ├── render/        telas internas de /IHM (perfil, busca, livros, chat, feed, ajustes)
│   │   └── ...            avatar, cardLivro, notificacao, bookForm, listaPosts etc.
│   ├── hooks/             usePaginacao (scroll infinito)
│   ├── utils/             sanitização, sons, socket do chat, iniciais, medalhas
│   └── styles/theme.css   tokens de cor e estilos globais
├── docker/                configuração do nginx (proxy e CSP)
└── vite.config.js         proxy de desenvolvimento
```

| Rota | Tela |
|---|---|
| `/` | Página inicial pública |
| `/login`, `/callback` | Entrada e retorno do provedor de identidade |
| `/IHM/perfil` | Perfil, meus livros, favoritos e gêneros |
| `/IHM/Busca`, `/IHM/Busca/user` | Pessoas e perfil de outra pessoa |
| `/IHM/Livros` | Busca de livros |
| `/IHM/Chat`, `/IHM/Feed`, `/IHM/Config` | Chat, feed e ajustes |
| `/Ler/?id=` | Leitura de um livro |
| `/novo-livro`, `/novaPubli` | Criação de livro e de publicação |

Convenções:

- Textos de interface ficam em um `.json` ao lado do componente, com as chaves `pt`, `en` e `es`.
- O CSS é global: use nomes de classe específicos do componente.
- `theme.css` define `span { display: flex }` e zera margens; declare `display` quando precisar de outro.
- Listas longas usam `usePaginacao`.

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

## Banco de dados e migrations

O esquema do banco não vem mais de um arquivo `.sql`. Cada alteração é um arquivo em `backend-IHM/database/migrations/` que retorna uma `Migration` com os métodos `up()` e `down()`. Elas rodam automaticamente no boot do container; para desativar, use `RUN_MIGRATIONS=false`.

```bash
docker compose exec backend php bin/migrate.php status
docker compose exec backend php bin/migrate.php             # aplica as pendentes
docker compose exec backend php bin/migrate.php rollback --step=1
```

Para criar uma migration, adicione um arquivo novo com prefixo de data maior que o último (ex.: `2025_02_10_000001_add_coluna_x.php`). Nunca edite uma migration que já foi aplicada.

## Dados de demonstração

Com `SEED_DEMO_DATA=true` (padrão do `.env.example`), a primeira subida popula a rede com dados **fictícios**:

- 12 leitores e escritores, com foto e gêneros favoritos;
- 13 livros com capa, sinopse e capítulos (um deles é um rascunho privado);
- publicações com enquetes e votos, comentários com respostas, curtidas, favoritos, seguidores e conversas no chat;
- datas espalhadas pelos últimos dias, para o feed parecer vivo.

O seeder só roda se ainda não houver contas `@demo.ihm`. Para rodar manualmente:

```bash
docker compose exec -u www-data backend php bin/seed.php
```

Os dados ficam em `backend-IHM/database/seeders/demo-data.php` e as imagens em `database/seeders/assets/`. Em produção, use `SEED_DEMO_DATA=false`.

As contas e senhas estão em [Credenciais de teste](#credenciais-de-teste).

## Rotas da API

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

Copie [.env.example](.env.example) para `.env`. O `.env` não é versionado.

| Variável | Para que serve | Valor de exemplo |
|---|---|---|
| `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `DB_ROOT_PASSWORD` | MySQL | ver [Serviços](#serviços) |
| `KEYCLOAK_ADMIN_USER`, `KEYCLOAK_ADMIN_PASSWORD` | Administrador do Keycloak | `admin` / `admin-dev` |
| `KEYCLOAK_DB_PASSWORD` | PostgreSQL do Keycloak | definido no modelo |
| `KEYCLOAK_API_CLIENT_SECRET` | Segredo do cliente `ihm-api` | definido no modelo |
| `GOOGLE_LOGIN_ENABLED`, `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` | Login com Google | desligado |
| `WEB_PUBLIC_URL` | Endereço público do app | `http://localhost:3000` |
| `CORS_ALLOWED_ORIGINS` | Origens extras que chamam a API | `http://localhost:3000` |
| `SEED_DEMO_DATA` | Cria os dados de demonstração | `true` |
| `APP_TIMEZONE`, `APP_DEBUG` | Fuso e erros detalhados | `America/Sao_Paulo` / `false` |
| `WEB_PUBLISHED_PORT`, `API_PUBLISHED_PORT`, `KEYCLOAK_PUBLISHED_PORT`, `DB_PUBLISHED_PORT` | Trocar portas publicadas (opcional) | 3000 / 8080 / 8081 / 3306 |

Se trocar as senhas depois da primeira subida, os volumes mantêm as antigas. Troque dentro do serviço ou recrie os volumes com `docker compose down -v`.

## Problemas comuns

| Sintoma | O que fazer |
|---|---|
| `defina ... no .env` ao subir | Falta o `.env`: `cp .env.example .env` |
| Porta já em uso | Defina a variável `*_PUBLISHED_PORT` no `.env` (ao mudar a do app, ajuste `WEB_PUBLIC_URL`) |
| Contas de teste não entram | Confira `SEED_DEMO_DATA=true` e os logs do backend; para rodar de novo, veja [Dados de demonstração](#dados-de-demonstração) |
| Login indisponível logo após subir | O Keycloak ainda está iniciando: `docker compose ps` |
| Conta bloqueada | 5 senhas erradas causam bloqueio temporário; aguarde ou desbloqueie no console do Keycloak |
| Celular não abre o app | Mesma rede Wi-Fi e porta 3000 liberada no firewall |
| Código novo não aparece | `docker compose up -d --build` e recarregue a página |

## Verificações antes de enviar mudanças

O repositório ainda não tem testes automatizados. No mínimo:

```bash
cd frontend-IHM && npm run build                          # o frontend compila
docker compose up -d --build                              # tudo sobe
docker compose exec backend php bin/migrate.php status    # migrations aplicadas
```

Depois confira manualmente: login, criar livro, publicar no feed e trocar mensagens.

## Branch `deploy` (demonstração online)

A demonstração pública roda nesta branch, em hospedagem gratuita:

- **Frontend:** Vercel (`frontend-IHM/vercel.json` encaminha `/api` e `/uploads` para a API).
- **API + chat:** Render (`render.yaml`, Docker). O chat conecta direto em `wss://ihm-api.onrender.com/ws`.
- **Banco:** TiDB Cloud (compatível com MySQL, TLS via `DB_SSL_CA`).

Diferenças em relação à `main`:

- **Login.** O Keycloak (que precisa de ~1 GB de RAM) dá lugar a um login por e-mail e senha na própria API. As rotas são `POST /api/auth/login` e `POST /api/auth/register`. Os tokens são JWT HS256 assinados com `AUTH_SECRET`, e as senhas ficam com hash bcrypt, com limite de tentativas. Excluir a conta pede a senha atual.
- **Reset da demonstração.** Com `DEMO_RESET_ON_BOOT=true`, cada inicialização recria o banco e os dados de demonstração. O disco do plano gratuito é temporário, então isso mantém banco e arquivos coerentes.
- **Conta de demonstração:** `marina@demo.ihm` / `ihmdemo123`. A tela de login também tem o botão **Entrar com a conta de demonstração**.

A `main` continua com OpenID Connect (Keycloak) e `docker compose`.
## Produção

- Sirva tudo por **HTTPS**, com um proxy TLS na frente do serviço `frontend` (ele já encaminha API, chat e login e envia `X-Forwarded-*` ao Keycloak);
  - `WEB_PUBLIC_URL=https://seu.dominio`;
  - para fixar o domínio: `KC_HOSTNAME=https://seu.dominio` no Keycloak e `OIDC_TRUSTED_ISSUERS=https://seu.dominio/realms/ihm` no backend.
- Para recuperar senha e verificar e-mail, configure SMTP no realm e ative `KEYCLOAK_RESET_PASSWORD_ENABLED` / `KEYCLOAK_VERIFY_EMAIL`.

## Contribuição

1. Crie uma branch a partir da `main`: `git checkout -b minha-feature`.
2. Faça as mudanças e as verificações acima.
3. Faça commit sem incluir `.env` ou outros segredos.
4. Envie a branch e abra um pull request.

## Autor

Desenvolvido por **Álison De Rozado Batista**.

[![LinkedIn](https://img.shields.io/badge/LinkedIn-0A66C2?style=flat-square&logo=linkedin&logoColor=white)](https://www.linkedin.com/in/alisonrbatista/)
[![Portfólio](https://img.shields.io/badge/Portf%C3%B3lio-111111?style=flat-square&logo=vercel&logoColor=white)](https://new-portifolio-iota.vercel.app)
[![GitHub](https://img.shields.io/badge/GitHub-181717?style=flat-square&logo=github&logoColor=white)](https://github.com/alisonnRB)
