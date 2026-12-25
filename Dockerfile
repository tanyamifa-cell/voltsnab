FROM php:8.3-cli

WORKDIR /app

COPY . .

# Собираем свежую демо-базу SQLite (эмулятор 1С + сайт)
RUN mkdir -p storage && php scripts/seed.php

EXPOSE 7860

CMD ["sh", "-c", "php -S 0.0.0.0:${PORT:-7860} -t public public/router.php"]
