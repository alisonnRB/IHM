#!/bin/sh
set -e

# Diretórios de dados persistentes (volume) com dono correto
mkdir -p /var/www/html/storage/livros /var/www/html/storage/uploads/perfil /var/www/html/storage/uploads/capas
chown -R www-data:www-data /var/www/html/storage

# Em desenvolvimento o código é montado por volume: instala dependências se faltarem
if [ ! -f /var/www/html/vendor/autoload.php ]; then
    composer install --no-interaction --no-progress --prefer-dist
fi

for var in KEYCLOAK_API_CLIENT_SECRET DB_HOST DB_NAME DB_USER DB_PASSWORD; do
    eval "valor=\${$var}"
    if [ -z "$valor" ]; then
        echo "ERRO: variável de ambiente obrigatória ausente: $var" >&2
        exit 1
    fi
done

# Esquema do banco versionado em código (database/migrations)
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    php /var/www/html/bin/migrate.php --wait="${DB_WAIT_SECONDS:-90}"
fi

exec "$@"
