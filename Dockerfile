FROM dunglas/frankenphp:1-php8.3

RUN install-php-extensions pdo_mysql mysqli

WORKDIR /app

COPY . .

ENV SERVER_NAME=:8080

EXPOSE 8080

CMD ["frankenphp", "php-server", "--listen", ":8080", "--root", "/app"]
