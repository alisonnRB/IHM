# IHM — backend

API REST em PHP 8.2 (MVC + Services) e servidor de chat WebSocket (Ratchet), executados juntos no container por meio do Supervisor.

A documentação completa — como rodar, autenticação OpenID Connect, migrations e rotas — está no [README da raiz](../README.md).

```bash
docker compose exec backend php bin/migrate.php status   # migrations
```
