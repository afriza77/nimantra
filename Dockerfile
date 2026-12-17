# Stage 1: Install frontend libraries (gsap, lenis, motion) from package-lock.json
FROM node:20-alpine AS frontend_deps
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --omit=dev

# Stage 2: PHP 8.2 + Apache runtime
FROM php:8.2-apache

# Install required system & PHP extensions (PDO MySQL & mbstring)
RUN apt-get update \
    && apt-get install -y --no-install-recommends libonig-dev \
    && docker-php-ext-install pdo_mysql mbstring \
    && rm -rf /var/lib/apt/lists/*

# Enable Apache modules used by .htaccess and enforce single MPM (mpm_prefork)
RUN a2dismod mpm_event mpm_worker || true \
    && a2enmod mpm_prefork headers expires deflate rewrite

# Configure PHP upload limits & timezone
RUN { \
      echo "upload_max_filesize = 20M"; \
      echo "post_max_size = 25M"; \
      echo "memory_limit = 256M"; \
      echo "date.timezone = Asia/Jakarta"; \
    } > /usr/local/etc/php/conf.d/nimantra.ini

# Suppress Apache ServerName warning and allow .htaccess overrides
RUN echo "ServerName localhost" >> /etc/apache2/apache2.conf \
    && sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

WORKDIR /var/www/html

# Copy project source and installed node_modules
COPY . /var/www/html/
COPY --from=frontend_deps /app/node_modules /var/www/html/node_modules

# Keep a seed copy of initial uploads in case a Railway Volume is mounted over assets/uploads
RUN mkdir -p /opt/nimantra-uploads \
    && cp -a /var/www/html/assets/uploads/. /opt/nimantra-uploads/

# Setup entrypoint to bind Railway dynamic $PORT and prepare writable folders
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh \
    && chmod +x /usr/local/bin/docker-entrypoint.sh

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
