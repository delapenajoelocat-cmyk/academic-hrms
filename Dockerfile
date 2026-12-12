ARG PHP_BASE_IMAGE=public.ecr.aws/docker/library/php:8.2-apache-bookworm
FROM ${PHP_BASE_IMAGE}
RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev libzip-dev libcurl4-openssl-dev && docker-php-ext-install pdo_pgsql zip curl && a2enmod rewrite headers expires && rm -rf /var/lib/apt/lists/*
RUN printf 'upload_max_filesize=6M\npost_max_size=8M\n' > /usr/local/etc/php/conf.d/uploads.ini
WORKDIR /var/www/html
COPY . /var/www/html/
RUN mkdir -p /var/www/html/uploads && chown -R www-data:www-data /var/www/html && find /var/www/html -type d -exec chmod 755 {} \; && find /var/www/html -type f -exec chmod 644 {} \; && chmod 755 /var/www/html/docker-entrypoint.sh
EXPOSE 80
ENTRYPOINT ["/bin/sh", "/var/www/html/docker-entrypoint.sh"]
HEALTHCHECK --interval=30s --timeout=5s --retries=3 CMD php -r '$s=@file_get_contents("http://127.0.0.1/"); exit($s===false?1:0);'
