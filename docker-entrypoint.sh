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
         /var/www/html/assets/img \
         /var/www/html/assets/audio

# Copy initial seed upload files without overwriting existing volume data
if [ -d /opt/nimantra-uploads ]; then
    cp -rn /opt/nimantra-uploads/. /var/www/html/assets/uploads/ 2>/dev/null || true
fi

chown -R www-data:www-data /var/www/html/assets/uploads /var/www/html/assets/img /var/www/html/assets/audio

# Ensure only mpm_prefork is loaded
rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*
a2enmod mpm_prefork >/dev/null 2>&1 || true

exec docker-php-entrypoint apache2-foreground
