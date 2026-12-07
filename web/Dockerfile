FROM php:8.3-apache

# Decompressors used by the challenge-2 checker
RUN apt-get update \
 && apt-get install -y --no-install-recommends xz-utils p7zip-full \
 && rm -rf /var/lib/apt/lists/*

# Listen on 8080 so Apache can run as www-data (no root, no capabilities needed);
# hide version banners; no directory listings.
RUN sed -ri 's/^Listen 80$/Listen 8080/' /etc/apache2/ports.conf \
 && sed -ri 's/<VirtualHost \*:80>/<VirtualHost *:8080>/' /etc/apache2/sites-available/000-default.conf \
 && printf '%s\n' 'ServerTokens Prod' 'ServerSignature Off' 'TraceEnable Off' \
      '<Directory /var/www/html>' '  Options -Indexes' '  AllowOverride None' '</Directory>' \
      > /etc/apache2/conf-enabled/zz-testcenter.conf \
 && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && printf '%s\n' 'expose_php = Off' 'max_execution_time = 90' \
      > "$PHP_INI_DIR/conf.d/zz-testcenter.ini"

COPY --chown=root:root --chmod=0644 index.php easy-test.php testcenter.js \
     verify-challenge-easy1.php verify-challenge-easy2.php /var/www/html/

USER www-data
EXPOSE 8080
HEALTHCHECK --interval=30s --timeout=5s --retries=3 \
    CMD php -r 'exit(@file_get_contents("http://127.0.0.1:8080/index.php") === false ? 1 : 0);'
