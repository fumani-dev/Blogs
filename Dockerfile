FROM node:24-bookworm-slim AS css
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY src/style.css src/style.css
COPY public/ public/
COPY *.php ./
COPY err/code_*.php err/
RUN npm run build

FROM php:8.4-apache-bookworm
RUN docker-php-ext-install pdo_mysql
RUN install -d -o www-data -g www-data /var/www/blog/uploads/blog-covers

COPY --from=css /app/dist/assets/style.css /var/www/html/assets/style.css
COPY public/ /var/www/html/
COPY index.php blog.php login.php signup.php manage.php logout.php /var/www/html/
COPY server/common.php server/database.php /var/www/html/server/
COPY err/code_*.php /var/www/html/err/
COPY docker/blog.conf /etc/apache2/conf-enabled/blog.conf
