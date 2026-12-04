FROM php:8.3-apache

# Installation des dépendances et outils (msmtp pour les emails, dnsutils, curl, git, libzip, libpng...)
RUN apt-get update && apt-get install -y --no-install-recommends \
    msmtp \
    msmtp-mta \
    dnsutils \
    libzip-dev \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libicu-dev \
    zip \
    unzip \
    ssl-cert \
    && rm -rf /var/lib/apt/lists/*

# Configuration et installation des extensions PHP requises par Framecourt
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
    mysqli \
    pdo \
    pdo_mysql \
    zip \
    gd \
    intl \
    bcmath

# Activation des modules Apache nécessaires (rewrite pour .htaccess, ssl, headers)
RUN a2enmod rewrite ssl headers

# Configuration du VirtualHost pour framecourt.dev.local (HTTP et HTTPS avec certificat Snakeoil généré par ssl-cert)
COPY apache/vhost.conf /etc/apache2/sites-available/000-default.conf

# Configuration msmtp pour le routage des mails vers le conteneur mailpit (SMTP port 1025)
COPY msmtprc /etc/msmtprc
RUN chmod 644 /etc/msmtprc
RUN echo 'sendmail_path = "/usr/bin/msmtp -t"' > /usr/local/etc/php/conf.d/mail.ini

# Configuration PHP pour Framecourt (taille upload, mémoire, logs d'erreurs)
RUN echo "memory_limit = 512M\n\
upload_max_filesize = 128M\n\
post_max_size = 128M\n\
max_execution_time = 300\n\
date.timezone = Europe/Paris\n\
display_errors = On\n\
display_startup_errors = On\n\
error_reporting = E_ALL" > /usr/local/etc/php/conf.d/framecourt.ini

WORKDIR /var/www/html

# Extensions PHP ajoutées par FrameCourt CLI
RUN apt-get update && apt-get install -y libpq-dev \
    && docker-php-ext-install pdo_pgsql pgsql \
    && rm -rf /var/lib/apt/lists/*
