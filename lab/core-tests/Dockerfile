ARG WORDPRESS_IMAGE
FROM ${WORDPRESS_IMAGE}

RUN apt-get update \
    && apt-get install -y --no-install-recommends libxslt1-dev \
    && docker-php-ext-install xsl \
    && rm -rf /var/lib/apt/lists/*
