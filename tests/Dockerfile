# An official PHP image with Composer and unzip, which the image lacks.
# Composer needs unzip to install a zip. busybox:musl is static, so it runs in every image.
ARG PHP
FROM php:${PHP}-cli
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY --from=busybox:musl /bin/busybox /usr/local/bin/unzip
COPY install.sh stub.php endpoints.php key-leak.php /test/
CMD ["bash", "/test/install.sh"]
