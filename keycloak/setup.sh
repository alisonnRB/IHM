#!/bin/bash
# Ajustes idempotentes no realm "ihm", aplicados a cada "docker compose up".
#
# O realm-ihm.json só é importado na PRIMEIRA inicialização. Este passo garante que
# instalações já existentes também recebam as configurações atuais:
#   - tema visual de login/cadastro do IHM;
#   - endereços de retorno relativos ("/*"), para o login funcionar por qualquer endereço
#     do servidor do frontend (localhost, IP da rede, nome do host).
set -euo pipefail

KC=/opt/keycloak/bin/kcadm.sh
SERVER="${KEYCLOAK_INTERNAL_URL:-http://keycloak:8080}"

for tentativa in $(seq 1 60); do
    if "$KC" config credentials --server "$SERVER" --realm master \
        --user "$KC_BOOTSTRAP_ADMIN_USERNAME" --password "$KC_BOOTSTRAP_ADMIN_PASSWORD" >/dev/null 2>&1; then
        break
    fi
    [ "$tentativa" = 60 ] && { echo "[keycloak-setup] Keycloak indisponível" >&2; exit 1; }
    sleep 3
done

# O realm pode ainda estar sendo importado na primeira subida
for tentativa in $(seq 1 40); do
    "$KC" get realms/ihm --fields realm >/dev/null 2>&1 && break
    [ "$tentativa" = 40 ] && { echo "[keycloak-setup] realm ihm não encontrado" >&2; exit 1; }
    sleep 3
done

"$KC" update realms/ihm -s loginTheme=ihm

CLIENT_ID=$("$KC" get clients -r ihm -q clientId=ihm-web --fields id --format csv --noquotes)
if [ -n "$CLIENT_ID" ]; then
    WEB="${WEB_PUBLIC_URL:-http://localhost:3000}"
    "$KC" update "clients/$CLIENT_ID" -r ihm \
        -s "redirectUris=[\"/*\",\"${WEB%/}/callback\"]" \
        -s 'webOrigins=["+"]' \
        -s 'attributes."post.logout.redirect.uris"=+'
fi

echo "[keycloak-setup] realm ihm atualizado (tema e endereços de retorno)"
