#!/bin/sh
set -e

PORT="${PORT:-80}"

# Bind Apache to Railway's assigned $PORT
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Ensure upload directories exist (supports empty Railway Volume mounts)
mkdir -p /var/www/html/assets/uploads/bukti_pembayaran \
         /var/www/html/assets/uploads/drafts \
         /var/www/html/assets/uploads/prewedding \
         /var/www/html/assets/uploads/profil \
         /var/www/html/assets/img

# Copy initial seed upload files without overwriting existing volume data
if [ -d /opt/nimantra-uploads ]; then
    cp -rn /opt/nimantra-uploads/. /var/www/html/assets/uploads/ 2>/dev/null || true
fi

chown -R www-data:www-data /var/www/html/assets/uploads /var/www/html/assets/img

exec docker-php-entrypoint apache2-foreground
