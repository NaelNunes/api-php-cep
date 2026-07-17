FROM php:8.3-cli-alpine

RUN apk add --no-cache curl-dev && docker-php-ext-install curl

WORKDIR /app
COPY . /app

ENV PORT=8080
EXPOSE 8080

CMD php -S 0.0.0.0:${PORT} index.php