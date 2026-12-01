#!/bin/bash
set -e
cd /var/www/html

# O Render gera APP_KEY como base64 puro (256 bits); o Laravel espera o prefixo.
if [[ -n "$APP_KEY" && "$APP_KEY" != base64:* ]]; then
    export APP_KEY="base64:${APP_KEY}"
fi

# URL pública: usa a do Render quando APP_URL não foi definida.
export APP_URL="${APP_URL:-$RENDER_EXTERNAL_URL}"
export GOOGLE_REDIRECT_URI="${GOOGLE_REDIRECT_URI:-${APP_URL}/auth/google/callback}"

# Porta exigida pelo Render.
sed -i "s/listen [0-9]*;/listen ${PORT:-10000};/" /etc/nginx/http.d/default.conf

# Migrations pela conexão direta (Neon: o pooler em modo transação não
# guarda estado de sessão). No Render o DB_URL do app também é a conexão
# direta: com o pooler, os comandos preparados que ele guarda quebram com
# "cached plan must not change result type" depois de cada ALTER TABLE.
DB_URL="${DB_MIGRATION_URL:-$DB_URL}" php artisan migrate --force
php artisan optimize

# Liga as atividades já cadastradas às dos colegas (sugestões e comentários).
php artisan communities:link-activities || true

chown -R www-data:www-data storage bootstrap/cache

# Fila, agendador e FPM rodam como www-data: com HOME=/root o libpq tenta ler
# /root/.postgresql (certificado de cliente) e falha com "Permission denied"
# nas conexões SSL do Neon.
export HOME=/var/www

exec /usr/bin/supervisord -c /etc/supervisord.conf
