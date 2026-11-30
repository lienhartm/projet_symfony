FROM php:8.5-apache

# --------------------------------------------------
# 1. Installation des dépendances système
# --------------------------------------------------

RUN apt-get update && apt-get install -y \
    git \
    unzip \
    zip \
    libicu-dev \
    libzip-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    && rm -rf /var/lib/apt/lists/*

# --------------------------------------------------
# 2. Configuration des extensions PHP
# --------------------------------------------------

RUN docker-php-ext-configure gd \
    --with-freetype \
    --with-jpeg

# --------------------------------------------------
# 3. Compilation des extensions PHP
# --------------------------------------------------

RUN docker-php-ext-install -j1 pdo_mysql

RUN docker-php-ext-install -j1 intl

RUN docker-php-ext-install -j1 zip

RUN docker-php-ext-install -j1 gd

# --------------------------------------------------
# 4. Configuration Apache
# --------------------------------------------------

RUN a2enmod rewrite headers

# Réduction des informations exposées par Apache
RUN printf 'ServerTokens Prod\nServerSignature Off\n' \
    > /etc/apache2/conf-available/zz-security-hardening.conf \
    && a2enconf zz-security-hardening

COPY apache/servername.conf \
    /etc/apache2/conf-available/servername.conf

RUN a2enconf servername

COPY apache/000-default.conf \
    /etc/apache2/sites-available/000-default.conf

# --------------------------------------------------
# 5. Configuration PHP
# --------------------------------------------------

COPY php.ini /usr/local/etc/php/conf.d/custom.ini

# Désactivation de l'exposition de la version PHP
RUN printf 'expose_php = Off\n' \
    > /usr/local/etc/php/conf.d/99-production-security.ini

# --------------------------------------------------
# 6. Installation Composer
# --------------------------------------------------

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# --------------------------------------------------
# 7. Répertoire de travail
# --------------------------------------------------

WORKDIR /var/www/html

EXPOSE 80
