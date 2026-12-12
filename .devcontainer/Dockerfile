FROM mcr.microsoft.com/devcontainers/php:1-8.3-bookworm

# GD (para re-dibujar imágenes a WebP) y Node (para los hooks del sistema de agentes)
# El repo de Yarn de la imagen base tiene la llave vencida y rompe apt-get; no se usa
RUN rm -f /etc/apt/sources.list.d/yarn.list \
    && apt-get update \
    && apt-get install -y --no-install-recommends libpng-dev libjpeg62-turbo-dev libwebp-dev libfreetype6-dev nodejs \
    && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
    && docker-php-ext-install -j"$(nproc)" gd \
    && rm -rf /var/lib/apt/lists/*
